<?php

namespace App\Services;

use App\Models\AiChatLog;
use App\Models\AiKnowledgeBase;
use App\Models\Doctor;
use App\Models\HospitalSetting;
use App\Models\Patient;
use App\Models\Specialist;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Leona AI, urutan menjawab:
 * 1. kata darurat -> arahkan ke IGD (tidak pernah diserahkan ke model AI)
 * 2. pengguna memilih dokter -> ringkasan slot terdekat
 * 3. model AI bila ANTHROPIC_API_KEY diisi, dengan basis jawaban sebagai bahan
 * 4. keluhan/spesialis dan basis jawaban berdasarkan kata kunci
 * 5. tidak ketemu -> dicatat is_answered = false untuk ditindaklanjuti admin
 */
class LeonaAiService
{
    public function __construct(private BookingService $booking) {}

    public function reply(string $question, string $sessionId, ?Patient $patient, ?int $doctorId = null): array
    {
        $reply = $this->answer($question, $sessionId, $doctorId)
            + ['doctors' => [], 'booking' => null, 'knowledge_base_id' => null, 'answered' => true];

        AiChatLog::create([
            'session_id' => $sessionId,
            'patient_id' => $patient?->id,
            'knowledge_base_id' => $reply['knowledge_base_id'],
            'question' => $question,
            'answer' => $reply['text'],
            'is_answered' => $reply['answered'],
        ]);

        return ['text' => $reply['text'], 'doctors' => $reply['doctors'], 'booking' => $reply['booking']];
    }

    private function answer(string $question, string $sessionId, ?int $doctorId): array
    {
        $text = mb_strtolower($question);

        if ($this->containsAny($text, config('leona.emergency_words'))) {
            return ['text' => HospitalSetting::fillText("Kondisi darurat perlu ditangani segera. Langsung ke IGD RS Leona (buka 24 jam) atau hubungi {igd_phone}. Anda juga bisa menelepon 119.\n\nJangan menunggu balasan chat ini.")];
        }

        if ($doctorId && $doctor = Doctor::active()->with('schedules', 'leaves', 'specialist')->find($doctorId)) {
            return $this->bookingSummary($doctor);
        }

        $specialist = $this->findSpecialist($text);
        $doctors = $specialist ? $this->doctorCards($specialist) : [];

        if ($ai = $this->askModel($question, $sessionId)) {
            return ['text' => $ai, 'doctors' => $doctors];
        }

        if ($specialist) {
            return $doctors
                ? ['text' => "Untuk keluhan ini, Anda bisa berkonsultasi ke poli {$specialist->name}. Berikut dokter yang tersedia. Bila keluhan memburuk, segera ke IGD.", 'doctors' => $doctors]
                : ['text' => "Untuk keluhan ini, Anda bisa berkonsultasi ke poli {$specialist->name}, tetapi saat ini belum ada dokter yang bertugas. Hubungi ".setting('call_center').' untuk bantuan.'];
        }

        if ($kb = $this->findKnowledge($text)) {
            return ['text' => HospitalSetting::fillText($kb->answer), 'knowledge_base_id' => $kb->id];
        }

        return ['text' => 'Saya belum punya jawaban untuk itu. Pertanyaan Anda sudah dicatat untuk admin. Untuk bantuan langsung, hubungi '.setting('call_center').'.', 'answered' => false];
    }

    private function bookingSummary(Doctor $doctor): array
    {
        $next = $this->booking->nextSlot($doctor);
        if (! $next) {
            return ['text' => "{$doctor->name} belum punya slot kosong dalam 4 minggu ke depan. Coba pilih dokter lain."];
        }

        return [
            'text' => 'Ini slot kosong terdekat. Lanjutkan untuk mengisi data dan penjamin.',
            'booking' => [
                'poli' => $doctor->specialist->name,
                'doctor' => $doctor->name,
                'schedule' => $next['full_label'].', '.$next['slot']['label'].' '.config('leona.timezone_label'),
                'confirm_url' => route('janji', ['doctor' => $doctor->id, 'date' => $next['date'], 'time' => $next['slot']['time']]),
                'change_url' => route('janji', ['doctor' => $doctor->id]),
            ],
        ];
    }

    private function findSpecialist(string $text): ?Specialist
    {
        foreach (config('leona.symptoms') as $name => $words) {
            if ($this->containsAny($text, $words)) {
                return Specialist::where('name', $name)->first();
            }
        }

        return Specialist::all()->first(fn ($s) => $this->containsAny($text, [mb_strtolower($s->name)]));
    }

    private function doctorCards(Specialist $specialist): array
    {
        return $specialist->doctors()->active()->with('schedules')->take(6)->get()
            ->map(fn (Doctor $d) => ['id' => $d->id, 'name' => $d->name, 'schedule' => $d->scheduleSummary()])->all();
    }

    /** Jawaban dengan kata kunci cocok terbanyak. */
    private function findKnowledge(string $text): ?AiKnowledgeBase
    {
        return AiKnowledgeBase::where('is_active', true)->get()
            ->map(fn ($kb) => [$kb, $this->countMatches($text, array_map('trim', explode(',', mb_strtolower($kb->keywords))))])
            ->filter(fn ($pair) => $pair[1] > 0)
            ->sortByDesc(fn ($pair) => $pair[1])
            ->first()[0] ?? null;
    }

    private function containsAny(string $text, array $words): bool
    {
        return $this->countMatches($text, $words) > 0;
    }

    private function countMatches(string $text, array $words): int
    {
        return collect($words)->filter(fn ($w) => $w !== '' && preg_match('/\b'.preg_quote($w, '/').'(nya|ku)?\b/u', $text))->count();
    }

    /** Memanggil Claude. Mengembalikan null bila kunci API tidak diisi atau panggilan gagal. */
    private function askModel(string $question, string $sessionId): ?string
    {
        if (blank(config('leona.ai_key'))) {
            return null;
        }

        $messages = $this->history($sessionId)
            ->flatMap(fn ($log) => [['role' => 'user', 'content' => $log->question], ['role' => 'assistant', 'content' => $log->answer]])
            ->push(['role' => 'user', 'content' => $question])->all();

        try {
            $response = Http::timeout(20)
                ->withHeaders(['x-api-key' => config('leona.ai_key'), 'anthropic-version' => '2023-06-01'])
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => config('leona.ai_model'),
                    'max_tokens' => 400,
                    'system' => $this->systemPrompt(),
                    'messages' => $messages,
                ])->throw();

            return collect($response->json('content'))->firstWhere('type', 'text')['text'] ?? null;
        } catch (Throwable $e) {
            Log::warning('Leona AI memakai basis jawaban karena API gagal: '.$e->getMessage());

            return null;
        }
    }

    private function history(string $sessionId): Collection
    {
        return AiChatLog::where('session_id', $sessionId)->latest('id')->take(4)->get()->reverse()->values();
    }

    private function systemPrompt(): string
    {
        $knowledge = AiKnowledgeBase::where('is_active', true)->get()
            ->map(fn ($kb) => "- {$kb->question}: ".HospitalSetting::fillText($kb->answer))->implode("\n");
        $doctors = Doctor::active()->with('schedules', 'specialist')->get()
            ->map(fn ($d) => "- {$d->name} (poli {$d->specialist->name}): {$d->scheduleSummary()}")->implode("\n");

        return "Kamu adalah Leona, asisten virtual RS Leona. Jawab dalam bahasa Indonesia, sopan, maksimal 4 kalimat, tanpa format markdown.\n"
            ."Jangan memberi diagnosis, dosis, atau saran obat; arahkan ke dokter yang sesuai. Untuk gejala darurat, arahkan ke IGD atau 119.\n"
            ."Pakai hanya informasi di bawah ini. Bila tidak ada, katakan belum tahu dan arahkan ke call center ".setting('call_center').".\n\n"
            ."Informasi:\n{$knowledge}\n\nDokter:\n{$doctors}";
    }
}
