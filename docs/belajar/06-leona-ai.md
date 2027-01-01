# 6. Leona AI

## Gunanya apa

Chat di pojok kanan bawah yang menjawab pertanyaan umum, menyarankan poli dari keluhan, dan membantu sampai ke slot kosong dokter. Bisa dipakai tanpa masuk.

## Jujur soal "AI"-nya

Leona punya **dua mode**:

| Mode | Kapan aktif | Cara menjawab |
| --- | --- | --- |
| Kata kunci | `ANTHROPIC_API_KEY` kosong (bawaan) | Mencocokkan kata dengan basis jawaban |
| Model AI | `ANTHROPIC_API_KEY` diisi | Claude menyusun kalimat dari basis jawaban |

Saat presentasi, sebutkan mode yang sedang aktif. Mode kata kunci adalah chatbot berbasis aturan, belum model bahasa.

## File yang terlibat

| File | Tugasnya |
| --- | --- |
| `app/Services/LeonaAiService.php` | Otak Leona |
| `app/Http/Controllers/LeonaChatController.php` | Menerima pesan dari browser |
| `config/leona.php` | Kata darurat dan pasangan keluhan dengan poli |
| `public/js/leona.js` | Jendela chat |
| `resources/views/partials/leona.blade.php` | Tampilannya |

## Urutan Leona menjawab

```mermaid
flowchart TD
  A[Pesan masuk] --> B{Ada kata darurat?}
  B -- Ya --> C[Arahkan ke IGD dan 119]
  B -- Tidak --> D{Memilih dokter?}
  D -- Ya --> E[Tampilkan slot terdekat]
  D -- Tidak --> F{API key diisi<br>dan berhasil?}
  F -- Ya --> G[Jawaban model AI]
  F -- Tidak --> H{Keluhan cocok<br>dengan poli?}
  H -- Ya --> I[Tampilkan dokter poli itu]
  H -- Tidak --> J{Ada di basis jawaban?}
  J -- Ya --> K[Jawaban admin]
  J -- Tidak --> L[Catat: belum terjawab]
```

**Darurat selalu diperiksa paling awal** dan tidak pernah diserahkan ke model AI, karena jawabannya harus pasti dan cepat.

## Kode penting

**Keputusan utama.**

`app/Services/LeonaAiService.php`

```php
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
```

**Mencocokkan kata.**

`app/Services/LeonaAiService.php`

```php
private function countMatches(string $text, array $words): int
{
    return collect($words)->filter(fn ($w) => $w !== '' && preg_match('/\b'.preg_quote($w, '/').'(nya|ku)?\b/u', $text))->count();
}
```

`\b` berarti batas kata. Tanpa itu, kata kunci `mata` akan ikut cocok dengan `matahari`. Bagian `(nya|ku)?` membuat `gigiku` dan `giginya` tetap dikenali.

**Memilih jawaban terbaik**: yang kata kuncinya paling banyak cocok.

`app/Services/LeonaAiService.php`

```php
private function findKnowledge(string $text): ?AiKnowledgeBase
{
    return AiKnowledgeBase::where('is_active', true)->get()
        ->map(fn ($kb) => [$kb, $this->countMatches($text, array_map('trim', explode(',', mb_strtolower($kb->keywords))))])
        ->filter(fn ($pair) => $pair[1] > 0)
        ->sortByDesc(fn ($pair) => $pair[1])
        ->first()[0] ?? null;
}
```

**Pasangan keluhan dan poli** (hanya bagian awalnya).

`config/leona.php`

```php
'symptoms' => [
    // Yang lebih khusus ditaruh lebih dulu.
    'Bedah Anak' => ['bedah anak', 'operasi anak'],
    'Bedah Mulut' => ['bedah mulut', 'gigi bungsu', 'geraham bungsu'],
    'Bedah Toraks & Kardiovaskular' => ['toraks', 'btkv', 'bedah jantung', 'varises'],
    'Rehabilitasi Medik' => ['rehabilitasi', 'rehab medik', 'fisioterapi', 'terapi gerak'],
    'THT' => ['tht', 'telinga', 'hidung', 'tenggorokan', 'sinus', 'amandel'],
    'Anak' => ['anak', 'bayi', 'balita', 'imunisasi', 'pediatri'],
    'Kandungan' => ['hamil', 'kehamilan', 'kandungan', 'kebidanan', 'haid', 'menstruasi', 'usg', 'persalinan', 'melahirkan'],
```

Urutannya berpengaruh: yang cocok pertama yang dipakai. Karena itu "bedah anak" ditaruh sebelum "anak".

**Instruksi untuk model AI.**

`app/Services/LeonaAiService.php`

```php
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
```

Model hanya boleh memakai informasi yang diberikan dan dilarang memberi diagnosis atau dosis obat. Cara memberi bahan jawaban seperti ini disebut *grounding*, gunanya mengurangi jawaban karangan.

## Belajar dari pertanyaan yang gagal

Setiap chat masuk ke `ai_chat_logs`. Pertanyaan yang tidak terjawab ditandai `is_answered = false` dan muncul di dashboard admin. Admin lalu menambah jawabannya di **Basis Jawaban AI**. Leona tidak belajar sendiri; manusialah yang menambah pengetahuannya.

Jawaban bisa memakai penanda seperti `{igd_phone}`. Saat nomor IGD diubah di Pengaturan RS, semua jawaban ikut berubah.

## Coba sendiri

1. Tanya: "gigi saya sakit", "ayah saya kejang", "jam besuk?", lalu sesuatu yang aneh. Cocokkan dengan diagram di atas.
2. Buka **Riwayat Chat AI** di admin dan cari pertanyaan yang belum terjawab. Tambahkan jawabannya, lalu tanyakan lagi.
3. Tambahkan kata `pegal` ke Ortopedi di `config/leona.php`, lalu tanya "badan saya pegal".

## Pertanyaan yang mungkin muncul

**Apakah Leona bisa mendiagnosis penyakit?**
Tidak, dan memang sengaja. Ia hanya mengarahkan ke poli yang sesuai dan ke IGD bila ada tanda darurat.

**Bagaimana bila API-nya mati atau saldonya habis?**
`askModel()` menangkap kesalahannya, mencatatnya di log, lalu Leona kembali memakai kata kunci. Pengguna tetap mendapat jawaban.

**Apakah chat pasien dikirim ke luar?**
Hanya bila API key diisi. Pertanyaan dan 4 percakapan terakhir dikirim ke Anthropic. Nama dan data akun pasien tidak ikut dikirim, tetapi apa yang diketik pasien tentu ikut.

**Apa kelemahan mode kata kunci?**
Salah ketik dan kalimat yang tidak memuat kata terdaftar tidak dikenali. Kata yang punya dua makna juga bisa salah arah.

---

[← Sebelumnya](05-order-pembayaran.md) | [Daftar isi](README.md) | [Berikutnya →](07-akun-pasien.md)
