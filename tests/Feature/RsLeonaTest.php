<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AiChatLog;
use App\Models\Article;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Reservation;
use App\Models\RoomClass;
use App\Models\Service;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Menguji aturan di bagian 6 dan 7 proposal. */
class RsLeonaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function slot(Doctor $doctor): array
    {
        $next = app(BookingService::class)->nextSlot($doctor->load('schedules', 'leaves'));

        return ['doctor_id' => $doctor->id, 'date' => $next['date'], 'time' => $next['slot']['time'], 'guarantor' => 'umum'];
    }

    private function newPatient(int $n): Patient
    {
        return Patient::create(['full_name' => "Pasien Uji $n", 'nik' => str_pad((string) $n, 16, '9', STR_PAD_LEFT), 'phone' => '0899'.str_pad((string) $n, 8, '0', STR_PAD_LEFT), 'address' => 'Jl. Uji'])->fresh();
    }

    public function test_daftar_lalu_masuk_dengan_otp(): void
    {
        $data = ['full_name' => 'Budi Uji', 'phone' => '+62 899-1111-2222', 'address' => 'Jl. Uji 1', 'nik' => '1234567890123456', 'terms' => '1'];
        $this->post('/daftar', $data)->assertRedirect('/otp');
        $patient = Patient::where('phone', '089911112222')->firstOrFail();
        $wrong = $patient->otp_code === '000000' ? '111111' : '000000';

        $this->post('/otp', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertGuest('patient');
        $this->post('/otp', ['code' => $patient->otp_code])->assertRedirect('/janji');
        $this->assertAuthenticatedAs($patient, 'patient');
        $this->assertFalse($patient->notifications()->where('message', 'like', "%{$patient->otp_code}%")->exists());
    }

    public function test_nik_dan_nomor_hp_tidak_boleh_dobel(): void
    {
        $this->post('/daftar', ['full_name' => 'Budi Uji', 'phone' => '6280000000001', 'address' => 'Jl. Uji 1', 'nik' => '0000000000000011', 'terms' => '1'])
            ->assertSessionHasErrors(['phone', 'nik']);
    }

    public function test_otp_dikunci_setelah_lima_kali_salah(): void
    {
        $patient = Patient::first();
        $this->post('/masuk', ['phone' => $patient->phone]);
        $code = $patient->fresh()->otp_code;
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/otp', ['code' => $wrong]);
        }
        $this->post('/otp', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('patient');
    }

    public function test_pasien_nonaktif_tidak_bisa_masuk_atau_reservasi(): void
    {
        $patient = Patient::first();
        $this->actingAs($patient, 'patient')->get('/janji')->assertOk();
        $patient->update(['is_active' => false]);
        $this->get('/janji')->assertRedirect('/masuk');
        $this->post('/masuk', ['phone' => $patient->phone])->assertSessionHasErrors('phone');
        $this->assertNull($patient->fresh()->otp_code);
    }

    public function test_slot_yang_sama_tidak_bisa_dipesan_dua_kali(): void
    {
        $data = $this->slot(Doctor::find(8));
        $this->actingAs($this->newPatient(1), 'patient')->post('/janji', $data)->assertSessionHasNoErrors();
        $this->actingAs($this->newPatient(2), 'patient')->post('/janji', $data)->assertSessionHasErrors('time');
    }

    public function test_reservasi_tidak_melebihi_kuota(): void
    {
        $doctor = Doctor::find(8);
        $doctor->schedules()->update(['quota' => 1]);
        $data = $this->slot($doctor);
        $this->actingAs($this->newPatient(1), 'patient')->post('/janji', $data)->assertSessionHasNoErrors();
        $slots = app(BookingService::class)->slots($doctor->fresh(['schedules', 'leaves']), $data['date']);
        $this->assertFalse($slots->contains('available', true));
    }

    public function test_tanggal_cuti_dokter_tidak_bisa_dipilih(): void
    {
        $doctor = Doctor::find(8);
        $data = $this->slot($doctor);
        $doctor->leaves()->create(['start_date' => $data['date'], 'end_date' => $data['date']]);
        $this->assertNotContains($data['date'], app(BookingService::class)->dates($doctor->fresh(['schedules', 'leaves']))->pluck('date'));
        $this->actingAs($this->newPatient(1), 'patient')->post('/janji', $data)->assertSessionHasErrors('time');
    }

    public function test_bpjs_wajib_nomor_kartu_13_digit(): void
    {
        $data = ['guarantor' => 'bpjs'] + $this->slot(Doctor::find(8));
        $this->actingAs($this->newPatient(1), 'patient')->post('/janji', $data)->assertSessionHasErrors('policy_number');
        $this->post('/janji', $data + ['policy_number' => '0001234567890'])->assertSessionHasNoErrors();
        $this->assertSame('bpjs', Reservation::latest('id')->first()->insurancePartner->type);
    }

    public function test_tidak_bisa_memakai_anggota_keluarga_atau_melihat_data_pasien_lain(): void
    {
        $this->actingAs($this->newPatient(1), 'patient');
        $this->post('/janji', ['family_member_id' => 1] + $this->slot(Doctor::find(8)))->assertSessionHasErrors('family_member_id');
        $this->get('/akun/reservasi/1')->assertNotFound();
        $this->get('/akun/order/1')->assertNotFound();
        $this->post('/akun/reservasi/1/batal')->assertNotFound();
        $this->delete('/akun/testimoni/1')->assertNotFound();
    }

    public function test_reservasi_selesai_tidak_bisa_dibatalkan(): void
    {
        $reservation = Reservation::first();
        $this->actingAs($reservation->patient, 'patient')->post("/akun/reservasi/{$reservation->id}/batal");
        $this->assertSame('dibatalkan', $reservation->fresh()->status);

        $reservation->update(['status' => 'selesai']);
        $this->post("/akun/reservasi/{$reservation->id}/batal");
        $this->assertSame('selesai', $reservation->fresh()->status);
    }

    public function test_order_dan_status_pembayaran(): void
    {
        $service = Service::where('name', 'MCU Dasar')->first();
        $patient = $this->newPatient(1);
        $this->actingAs($patient, 'patient')->post("/layanan/{$service->id}/order", ['scheduled_date' => today()->addDay()->toDateString(), 'quantity' => 2])->assertSessionHasNoErrors();
        $order = $patient->orders()->first();
        $this->assertEquals(900000, $order->total_price);
        $this->assertSame('belum_bayar', $order->payment->status);

        $admin = Admin::first();
        $this->actingAs($admin, 'admin')->post("/admin/order/{$order->id}/pembayaran", ['amount' => 900000, 'status' => 'lunas'])->assertSessionHasErrors('method');
        $this->post("/admin/order/{$order->id}/pembayaran", ['amount' => 900000, 'status' => 'lunas', 'method' => 'tunai'])->assertSessionHasNoErrors();
        $this->assertSame($admin->id, $order->payment->fresh()->admin_id);
        $this->assertDatabaseHas('notifications', ['order_id' => $order->id, 'type' => 'status_bayar']);
        $this->assertDatabaseHas('activity_logs', ['table_name' => 'payments', 'action' => 'status']);
    }

    public function test_layanan_tanpa_harga_tidak_bisa_diorder(): void
    {
        $this->actingAs(Patient::first(), 'patient')->get('/layanan/'.Service::where('name', 'IGD 24 Jam')->value('id').'/order')->assertNotFound();
    }

    public function test_panel_admin_terkunci_untuk_pasien_dan_tamu(): void
    {
        foreach (['/admin', '/admin/pasien', '/admin/reservasi', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertRedirect('/admin/masuk');
            $this->actingAs(Patient::first(), 'patient')->get($url)->assertRedirect('/admin/masuk');
        }
    }

    public function test_admin_kelola_data_dan_validasinya(): void
    {
        $this->actingAs(Admin::first(), 'admin');
        $room = RoomClass::first();
        $this->put("/admin/kamar/{$room->id}", ['name' => 'VIP', 'price_per_night' => 1, 'facilities' => 'AC', 'total_beds' => 5, 'available_beds' => 6])->assertSessionHasErrors('available_beds');

        // Dokter yang punya reservasi tidak boleh hilang
        $doctor = Reservation::first()->schedule->doctor;
        $this->delete("/admin/dokter/{$doctor->id}")->assertSessionHas('error');
        $this->assertModelExists($doctor);

        $this->post('/admin/artikel', ['title' => 'Draf Uji', 'category' => 'tips', 'content' => 'Isi', 'is_published' => '0'])->assertSessionHasNoErrors();
        $this->get('/artikel/'.Article::where('title', 'Draf Uji')->value('slug'))->assertNotFound();
    }

    public function test_leona_menjawab_dan_mencatat_chat(): void
    {
        $this->postJson('/leona/chat', ['message' => 'Apakah bisa pakai BPJS?'])->assertJsonPath('text', fn ($t) => str_contains($t, 'rujukan'));
        $this->postJson('/leona/chat', ['message' => 'ayah saya pingsan'])->assertJsonPath('text', fn ($t) => str_contains($t, 'IGD') && str_contains($t, '119'));
        $this->postJson('/leona/chat', ['message' => 'anak saya demam'])->assertJsonCount(4, 'doctors');
        $this->postJson('/leona/chat', ['message' => 'Pilih', 'doctor_id' => 1])->assertJsonPath('booking.poli', 'Anak');
        $this->postJson('/leona/chat', ['message' => 'xyzzy'])->assertOk();
        $this->assertSame(5, AiChatLog::count());
        $this->assertSame(1, AiChatLog::where('is_answered', false)->count());
    }

    public function test_leona_memakai_model_ai_bila_kunci_diisi_dan_mundur_bila_gagal(): void
    {
        config(['leona.ai_key' => 'kunci-uji']);
        Http::fakeSequence()->push(['content' => [['type' => 'text', 'text' => 'Jawaban model']]])->push([], 500);
        $this->postJson('/leona/chat', ['message' => 'jam besuk?'])->assertJsonPath('text', 'Jawaban model');
        $this->postJson('/leona/chat', ['message' => 'jam besuk?'])->assertJsonPath('text', fn ($t) => str_contains($t, 'Jam besuk'));
        $this->postJson('/leona/chat', ['message' => 'ibu saya sesak napas'])->assertOk();
        Http::assertSentCount(2); // kata darurat tidak pernah dikirim ke model
    }

    public function test_pengingat_h1_hanya_dikirim_sekali(): void
    {
        $reservation = Reservation::first();
        $reservation->update(['reservation_date' => today()->addDay(), 'status' => 'dikonfirmasi']);
        $this->artisan('leona:pengingat');
        $this->artisan('leona:pengingat');
        $this->assertSame(1, $reservation->notifications()->where('type', 'pengingat_h1')->count());
    }

    public function test_ubah_jadwal_memindahkan_slot_dan_membuat_antrean_baru(): void
    {
        $doctor = Doctor::find(8);
        $a = $this->newPatient(1);
        $this->actingAs($a, 'patient')->post('/janji', $old = $this->slot($doctor))->assertSessionHasNoErrors();
        $reservation = $a->reservations()->first();
        $booking = app(BookingService::class);
        $date = $booking->dates($doctor->fresh(['schedules', 'leaves']))->where('available', true)->last()['date'];
        $time = $booking->slots($doctor->fresh(['schedules', 'leaves']), $date)->firstWhere('available', true)['time'];

        $this->actingAs($this->newPatient(2), 'patient')->post("/akun/reservasi/{$reservation->id}/jadwal", compact('date', 'time'))->assertNotFound();
        $this->actingAs($a, 'patient')->post("/akun/reservasi/{$reservation->id}/jadwal", compact('date', 'time'))->assertSessionHasNoErrors();
        $this->assertSame($date, $reservation->fresh()->reservation_date->toDateString());

        // Slot lama terbuka lagi, slot baru tertutup
        $slots = fn ($d) => $booking->slots($doctor->fresh(['schedules', 'leaves']), $d);
        $this->assertTrue($slots($old['date'])->firstWhere('time', $old['time'])['available']);
        $this->assertFalse($slots($date)->firstWhere('time', $time)['available']);
    }

    public function test_jadwal_sesuai_data_rs(): void
    {
        $this->assertSame(31, Doctor::count());
        $this->assertSame(138, \App\Models\DoctorSchedule::count());
        $this->assertSame(21, Doctor::whereNotNull('photo')->get()->filter(fn ($d) => is_file(public_path($d->photo)))->count());
        $this->get('/jadwal')->assertOk()->assertSee('07.30–09.00')->assertSee('Poli THT');
        foreach (Doctor::all() as $doctor) {
            $this->get("/dokter/{$doctor->id}")->assertOk();
        }
    }

    public function test_laporan_dan_csv(): void
    {
        $this->get('/admin/laporan')->assertRedirect('/admin/masuk');
        $this->actingAs(Admin::first(), 'admin')->get('/admin/laporan')->assertOk();
        Patient::first()->update(['full_name' => '=1+1']);
        Patient::first()->orders()->first()->update(['scheduled_date' => today()]);
        $csv = $this->get('/admin/laporan/order.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('MCU Dasar', $csv);
    }

    public function test_kelola_akun_admin(): void
    {
        $admin = Admin::first();
        $this->actingAs($admin, 'admin')->post('/admin/akun-admin', ['name' => 'Ben', 'email' => 'ben@uji.test', 'password' => 'rahasia-123'])->assertSessionHasNoErrors();
        $ben = Admin::where('email', 'ben@uji.test')->first();
        $hash = $ben->password;
        $this->put("/admin/akun-admin/{$ben->id}", ['name' => 'Ben L', 'email' => 'ben@uji.test', 'password' => ''])->assertSessionHasNoErrors();
        $this->assertSame($hash, $ben->fresh()->password);
        $this->delete("/admin/akun-admin/{$admin->id}")->assertSessionHas('error');
        $this->assertModelExists($admin);

        auth('admin')->logout();
        $this->post('/admin/masuk', ['email' => 'ben@uji.test', 'password' => 'rahasia-123'])->assertRedirect('/admin');
    }

    public function test_bahasa_inggris_dan_tanda_prototype(): void
    {
        $this->get('/')->assertSee('Jangan masukkan NIK')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/bahasa/en');
        $this->get('/')->assertSee('Healthcare that is close')->assertSee('Do not enter a real NIK');
        $this->get('/bahasa/xx')->assertNotFound();
    }
}
