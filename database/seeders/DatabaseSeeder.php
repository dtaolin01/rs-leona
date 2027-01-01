<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AiKnowledgeBase;
use App\Models\Article;
use App\Models\Doctor;
use App\Models\HospitalSetting;
use App\Models\InsurancePartner;
use App\Models\Patient;
use App\Models\RoomClass;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\Testimonial;
use App\Services\BookingService;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data ASLI: nama, alamat, telepon, jenis layanan, dan jumlah tempat tidur per kelas
 * (profil RS Umum Leona Kupang di sirs.kemkes.go.id, dilihat 31 Desember 2026).
 * Data CONTOH: nama dan jadwal dokter, harga, tempat tidur kosong, jam besuk, rekanan, pasien, testimoni.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('leona.admin_password') ?: (app()->isProduction() ? Str::password(14, symbols: false) : 'leona123');
        $admin = Admin::create(['name' => 'Admin Leona', 'email' => config('leona.admin_email'), 'password' => $password]);
        $this->command?->info("Login admin: {$admin->email} / {$password}"); // catat, tidak ditampilkan lagi

        $this->settings();
        $this->doctors();
        $this->services();
        $this->rooms($admin);
        $this->partners();
        $this->knowledge();
        $this->articles($admin);
        $this->patients();
    }

    private function settings(): void
    {
        foreach ([
            'hospital_name' => 'RS Leona Kupang',
            'tagline' => 'Cari dokter, buat janji temu, pesan layanan, atau tanya asisten AI kami kapan saja.',
            'address' => 'Jl. Soverdi No. 20, Oebufu, Kec. Oebobo, Kota Kupang, Nusa Tenggara Timur 85228',
            'igd_phone' => '0811-3818-622',
            'call_center' => '(0380) 840212',
            'whatsapp' => '0811-3818-622',
            'email' => 'rsuleona@gmail.com',
            'visiting_noon' => '11.00–13.00',
            'visiting_evening' => '17.00–19.00',
            'visiting_rules' => 'Maksimal 2 pengunjung per pasien. Anak di bawah 12 tahun sebaiknya menunggu di lobi.',
            'maps_query' => 'RS Leona, Jl. Soverdi No. 20, Oebufu, Kupang',
            'hero_photo' => '',
        ] as $key => $value) {
            HospitalSetting::create(compact('key', 'value'));
        }
    }

    private function doctors(): void
    {
        $specialists = [
            // nama, gelar, ikon, penjelasan, [[dokter, L/P, [[hari], mulai, selesai]]]
            ['Anak', 'Sp.A', 'baby', 'Kesehatan bayi, anak, dan remaja: tumbuh kembang, imunisasi, demam, batuk, dan alergi.', [
                ['dr. Ayu Lestari, Sp.A', 'P', [['senin', 'rabu'], '08:00', '12:00']],
                ['dr. Bima Pratama, Sp.A', 'L', [['selasa', 'kamis', 'sabtu'], '16:00', '20:00']],
            ]],
            ['Penyakit Dalam', 'Sp.PD', 'stethoscope', 'Penyakit organ dalam pada orang dewasa, seperti diabetes, hipertensi, dan gangguan lambung.', [
                ['dr. Citra Wulandari, Sp.PD', 'P', [['selasa', 'kamis'], '09:00', '13:00']],
                ['dr. Dimas Saputra, Sp.PD', 'L', [['senin', 'jumat'], '15:00', '19:00']],
            ]],
            ['Jantung', 'Sp.JP', 'heart-pulse', 'Pemeriksaan jantung dan pembuluh darah, termasuk EKG dan pemantauan tekanan darah.', [
                ['dr. Eko Nugroho, Sp.JP', 'L', [['senin', 'jumat'], '16:00', '20:00']],
            ]],
            ['Kandungan', 'Sp.OG', 'venus', 'Kehamilan, persalinan, KB, dan kesehatan reproduksi perempuan.', [
                ['dr. Fitri Handayani, Sp.OG', 'P', [['rabu', 'sabtu'], '10:00', '14:00']],
                ['dr. Gita Permata, Sp.OG', 'P', [['senin', 'kamis'], '16:00', '20:00']],
            ]],
            ['Bedah', 'Sp.B', 'bandage', 'Konsultasi dan tindakan bedah umum, seperti hernia, usus buntu, dan benjolan.', [
                ['dr. Hendra Wijaya, Sp.B', 'L', [['selasa', 'jumat'], '10:00', '13:00']],
            ]],
            ['Saraf', 'Sp.N', 'brain', 'Gangguan saraf: sakit kepala berulang, vertigo, kesemutan, dan pemulihan setelah stroke.', [
                ['dr. Indah Maharani, Sp.N', 'P', [['rabu', 'jumat'], '13:00', '16:00']],
            ]],
            ['Ortopedi', 'Sp.OT', 'bone', 'Tulang, sendi, dan otot: patah tulang, nyeri lutut, dan cedera olahraga.', [
                ['dr. Joko Santoso, Sp.OT', 'L', [['senin', 'kamis'], '09:00', '12:00']],
            ]],
            ['Gigi', 'drg.', 'smile', 'Perawatan gigi dan mulut: tambal, cabut, pembersihan karang, dan perawatan gigi anak.', [
                ['drg. Karina Dewi', 'P', [['selasa', 'rabu', 'sabtu'], '09:00', '14:00']],
            ]],
            ['Mata', 'Sp.M', 'eye', 'Pemeriksaan penglihatan, katarak, dan keluhan mata lainnya.', [
                ['dr. Lukman Hakim, Sp.M', 'L', [['kamis', 'sabtu'], '08:00', '11:00']],
            ]],
            ['Kulit', 'Sp.KK', 'hand', 'Kesehatan kulit dan kelamin: jerawat, eksim, infeksi, dan alergi kulit.', [
                ['dr. Maya Anggraini, Sp.KK', 'P', [['senin', 'rabu', 'jumat'], '13:00', '17:00']],
            ]],
            ['Paru', 'Sp.P', 'wind', 'Kesehatan paru dan pernapasan: asma, TBC, bronkitis, dan batuk lama.', [
                ['dr. Nanda Prasetyo, Sp.P', 'L', [['selasa', 'kamis'], '14:00', '17:00']],
            ]],
            ['Urologi', 'Sp.U', 'droplets', 'Saluran kemih dan ginjal: batu saluran kemih, prostat, dan infeksi saluran kemih.', [
                ['dr. Oscar Wibowo, Sp.U', 'L', [['rabu', 'jumat'], '09:00', '12:00']],
            ]],
        ];

        $sip = 1;
        foreach ($specialists as [$name, $title, $icon, $description, $doctors]) {
            $specialist = Specialist::create(['name' => $name, 'title_code' => $title, 'icon' => $icon, 'description' => $description]);
            foreach ($doctors as [$doctorName, $gender, [$days, $start, $end]]) {
                $doctor = $specialist->doctors()->create([
                    'name' => $doctorName,
                    'gender' => $gender,
                    'sip_number' => sprintf('SIP-CONTOH-%03d', $sip++),
                    'bio' => "Melayani konsultasi di poli {$name}. Profil ini adalah data contoh; ganti dengan profil dokter yang sebenarnya di panel admin.",
                ]);
                foreach ($days as $day) {
                    $doctor->schedules()->create(['day' => $day, 'start_time' => $start, 'end_time' => $end, 'slot_minutes' => 30, 'quota' => 8]);
                }
            }
        }

        Doctor::where('name', 'like', '%Lukman%')->first()->leaves()->create([
            'start_date' => today()->addDays(7), 'end_date' => today()->addDays(10), 'reason' => 'Seminar',
        ]);
    }

    private function services(): void
    {
        // Foto ilustrasi dari Unsplash, lihat public/img/foto/SUMBER.md
        $photos = ['Anak' => 'bayi', 'Kandungan' => 'bayi', 'Bedah' => 'bedah', 'Saraf' => 'saraf', 'Gigi' => 'gigi', 'Ortopedi' => 'radiologi', 'Penyakit Dalam' => 'dokter', 'Jantung' => 'stetoskop'];
        foreach (Specialist::all() as $s) {
            $s->services()->create(['name' => "Poli {$s->name}", 'category' => 'poliklinik', 'image' => 'img/foto/'.($photos[$s->name] ?? 'konsultasi').'.jpg', 'description' => $s->description]);
        }
        foreach ([
            ['Laboratorium', 'penunjang', 150000, 'Pemeriksaan darah, urine, dan lainnya. Pesan jadwal pengambilan sampel di sini. Hasil diambil di loket laboratorium dan dibahas bersama dokter Anda.', 'laboratorium'],
            ['Radiologi', 'penunjang', 250000, 'Rontgen dan USG dengan surat pengantar dokter. Hasil dan bacaan dokter radiologi diambil di loket radiologi.', 'radiologi'],
            ['Telekonsultasi', 'penunjang', null, 'Konsultasi jarak jauh untuk kontrol atau membahas hasil pemeriksaan. Hubungi call center untuk mengatur waktunya dengan dokter.', 'telekonsultasi'],
            ['Hemodialisa', 'penunjang', null, 'Cuci darah untuk pasien gagal ginjal sesuai rujukan dan jadwal dokter. Hubungi call center untuk mengatur jadwal.', 'infus'],
            ['Rehabilitasi Medik', 'penunjang', null, 'Latihan dan terapi untuk memulihkan gerak setelah cedera, operasi, atau stroke.', 'pendampingan'],
            ['MCU Dasar', 'mcu', 450000, 'Pemeriksaan fisik, darah lengkap, urine lengkap, gula darah puasa, dan konsultasi dokter umum.', 'sampel-darah'],
            ['MCU Keluarga', 'mcu', 850000, 'Isi paket MCU Dasar ditambah profil lemak, fungsi hati, fungsi ginjal, dan rontgen dada.', 'konsultasi'],
            ['MCU Jantung', 'mcu', 1250000, 'Pemeriksaan fisik, EKG, profil lemak, gula darah, dan konsultasi dokter spesialis jantung.', 'stetoskop'],
            ['IGD 24 Jam', 'igd', null, 'Layanan gawat darurat yang buka setiap hari, 24 jam. Pasien ditangani menurut tingkat kegawatan, bukan urutan datang.', 'ruang-operasi'],
            ['Ambulans', 'igd', null, 'Penjemputan pasien gawat darurat dan rujukan antar rumah sakit. Hubungi nomor IGD.', null],
            ['Rawat Inap', 'rawat_inap', null, 'Perawatan menginap dengan pilihan kelas VVIP sampai Kelas III. Ketersediaan tempat tidur bisa dilihat di halaman Kamar.', 'bangsal'],
        ] as [$name, $category, $price, $description, $photo]) {
            Service::create(compact('name', 'category', 'price', 'description') + ['image' => $photo ? "img/foto/{$photo}.jpg" : null]);
        }
    }

    private function rooms(Admin $admin): void
    {
        foreach ([
            ['VVIP / Super VIP', 1200000, 'Kamar sendiri, AC, TV, kulkas, sofa penunggu, kamar mandi dalam', 3, 1],
            ['Kelas I', 700000, '2 tempat tidur, AC, TV, kursi penunggu, kamar mandi dalam', 36, 11],
            ['Kelas II', 450000, '3 tempat tidur, AC, kursi penunggu, kamar mandi dalam', 70, 23],
            ['Kelas III', 250000, '6 tempat tidur, kipas angin, kursi penunggu, kamar mandi bersama', 32, 0],
        ] as [$name, $price, $facilities, $total, $free]) {
            RoomClass::create(['name' => $name, 'price_per_night' => $price, 'facilities' => $facilities, 'total_beds' => $total, 'available_beds' => $free, 'updated_by' => $admin->id]);
        }
    }

    private function partners(): void
    {
        foreach ([['BPJS Kesehatan', 'bpjs'], ['Asuransi Contoh Sehat', 'asuransi_swasta'], ['Asuransi Contoh Sejahtera', 'asuransi_swasta'], ['PT Contoh Perusahaan', 'perusahaan']] as [$name, $type]) {
            InsurancePartner::create(compact('name', 'type'));
        }
    }

    private function knowledge(): void
    {
        foreach ([
            ['bpjs', 'bpjs, rujukan, faskes, jkn, kis', 'Bisa pakai BPJS?', 'Bisa. Untuk rawat jalan, pilih penjamin BPJS saat membuat janji temu, lalu bawa kartu BPJS, KTP, dan surat rujukan dari faskes 1.'],
            ['bpjs', 'asuransi, polis, rekanan', 'Asuransi apa saja yang diterima?', 'Daftar rekanan asuransi ada di halaman Kontak & Info Pasien. Siapkan nomor polis saat membuat janji temu.'],
            ['umum', 'besuk, jenguk, menjenguk, kunjungan', 'Kapan jam besuk?', 'Jam besuk siang {visiting_noon} dan sore {visiting_evening}. {visiting_rules}'],
            ['reservasi', 'janji, janji temu, reservasi, booking, daftar dokter, buat janji, antrean, antrian', 'Bagaimana cara buat janji temu?', 'Tekan Buat Janji, pilih poli dan dokter, pilih tanggal dan jam, isi penjamin, lalu konfirmasi. Nomor antrean langsung keluar setelah itu. Anda perlu masuk dulu dengan nomor HP.'],
            ['reservasi', 'batal, membatalkan, cancel, batalkan', 'Bagaimana cara membatalkan janji?', 'Buka Akun, lalu Reservasi saya, pilih janji temu, dan tekan Batalkan. Bisa dilakukan selama statusnya belum selesai.'],
            ['jadwal', 'jadwal, praktik, jam praktik, jadwal dokter', 'Di mana melihat jadwal dokter?', 'Jadwal semua dokter ada di halaman Dokter. Sebutkan poli atau keluhan Anda di sini, nanti saya tampilkan dokternya.'],
            ['layanan', 'mcu, medical check up, check up, checkup, cek kesehatan', 'Ada paket medical check-up?', 'Ada beberapa paket MCU, mulai dari paket dasar sampai jantung. Lihat isi dan harganya di halaman Layanan, lalu tekan Order.'],
            ['layanan', 'lab, laboratorium, hasil lab, cek darah, radiologi, rontgen', 'Bagaimana dengan hasil lab?', 'Pemeriksaan lab dan radiologi bisa dipesan di halaman Layanan. Hasilnya diambil di loket dan dibahas bersama dokter.'],
            ['layanan', 'kamar, rawat inap, vip, tempat tidur, opname', 'Apakah ada kamar kosong?', 'Tarif, fasilitas, dan jumlah tempat tidur kosong tiap kelas ada di halaman Kamar Rawat Inap.'],
            ['umum', 'bayar, pembayaran, kasir, transfer, biaya', 'Bagaimana cara membayar?', 'Pembayaran dilakukan di kasir rumah sakit, bukan di website. Setelah lunas, statusnya muncul di akun Anda.'],
            ['umum', 'alamat, lokasi, di mana, dimana, peta, arah', 'Di mana alamat RS Leona?', 'Alamat kami: {address}. Petanya ada di halaman Kontak.'],
            ['umum', 'telepon, nomor, kontak, whatsapp, call center, hubungi', 'Nomor yang bisa dihubungi?', 'Call center: {call_center}. WhatsApp: {whatsapp}. IGD 24 jam: {igd_phone}.'],
            ['umum', 'halo, hai, hi, pagi, siang, sore, malam, assalamualaikum', 'Halo', 'Halo, saya Leona. Saya bisa membantu mencari dokter, membuat janji temu, serta menjawab soal BPJS, jam besuk, dan layanan RS.'],
            ['umum', 'terima kasih, makasih, thanks', 'Terima kasih', 'Sama-sama. Semoga lekas sehat.'],
        ] as [$category, $keywords, $question, $answer]) {
            AiKnowledgeBase::create(compact('category', 'keywords', 'question', 'answer'));
        }
    }

    private function articles(Admin $admin): void
    {
        foreach ([
            ['tips', 'Kapan demam pada anak perlu dibawa ke dokter?', "Demam adalah tanda tubuh sedang melawan infeksi, dan sering membaik dalam beberapa hari. Yang paling penting adalah memperhatikan kondisi anak, bukan hanya angka di termometer.\n\nBawa anak ke dokter bila demam berlangsung lebih dari 3 hari, anak sulit minum, atau tampak jauh lebih lemas dari biasanya. Bayi di bawah 3 bulan dengan suhu 38°C atau lebih perlu segera diperiksa.\n\nLangsung ke IGD bila anak kejang, sesak napas, sulit dibangunkan, atau muncul bintik merah yang tidak hilang saat ditekan.\n\nSambil menunggu, berikan minum sedikit demi sedikit tetapi sering, dan pakaikan baju yang tipis."],
            ['promo', 'Paket MCU Keluarga: periksa bersama di satu hari', "Paket MCU Keluarga berisi pemeriksaan darah lengkap, profil lemak, fungsi hati, fungsi ginjal, dan rontgen dada.\n\nPesan lewat halaman Layanan, pilih jumlah orang dan tanggalnya. Pembayaran dilakukan di kasir pada hari pemeriksaan.\n\nPuasa 8 sampai 10 jam sebelum pengambilan darah. Air putih tetap boleh diminum."],
            ['berita', 'Janji temu sekarang bisa dibuat dari rumah', "Pasien RS Leona sekarang bisa memilih dokter, tanggal, dan jam kunjungan lewat website. Nomor antrean langsung keluar setelah konfirmasi.\n\nSatu akun juga bisa dipakai untuk anggota keluarga. Tambahkan datanya sekali di menu Anggota keluarga, lalu pilih namanya saat membuat janji.\n\nDatanglah 30 menit sebelum jadwal untuk registrasi ulang."],
            ['tips', 'Lima hal yang perlu disiapkan sebelum bertemu dokter', "Waktu konsultasi terasa lebih berguna bila Anda datang dengan persiapan kecil.\n\nCatat kapan keluhan mulai dan apa yang membuatnya lebih baik atau lebih buruk. Tulis nama obat dan suplemen yang sedang diminum. Bawa hasil pemeriksaan sebelumnya.\n\nSiapkan juga daftar alergi dan dua atau tiga pertanyaan yang paling ingin Anda tanyakan. Sebelum pulang, ulangi kembali anjuran dokter dengan kata-kata Anda sendiri untuk memastikan tidak ada yang keliru."],
            ['tips', 'Memantau tekanan darah di rumah dengan benar', "Duduk tenang selama 5 menit sebelum mengukur. Punggung bersandar, kaki menapak lantai, dan lengan setinggi jantung.\n\nHindari kopi, rokok, dan olahraga setidaknya 30 menit sebelumnya. Ukur dua kali dengan jeda satu menit, lalu catat keduanya.\n\nBawa catatan itu saat kontrol. Jangan mengubah atau menghentikan obat tanpa berbicara dengan dokter Anda."],
        ] as $i => [$category, $title, $content]) {
            $photo = ['pendampingan', 'sampel-darah', 'telekonsultasi', 'konsultasi', 'stetoskop'][$i];
            Article::create([
                'admin_id' => $admin->id, 'title' => $title, 'slug' => Str::slug($title), 'category' => $category,
                'cover_image' => "img/foto/{$photo}.jpg", 'content' => $content, 'is_published' => true, 'published_at' => now()->subDays($i * 4 + 1),
            ]);
        }
    }

    private function patients(): void
    {
        $patients = collect([
            ['Pasien Contoh Satu', '0000000000000001', '080000000001'],
            ['Pasien Contoh Dua', '0000000000000002', '080000000002'],
            ['Pasien Contoh Tiga', '0000000000000003', '080000000003'],
        ])->map(fn ($p) => Patient::create(['full_name' => $p[0], 'nik' => $p[1], 'phone' => $p[2], 'address' => 'Jl. Contoh No. 10'])->fresh());

        $child = $patients[0]->familyMembers()->create([
            'full_name' => 'Anak Contoh Satu', 'nik' => '0000000000000011', 'relationship' => 'anak', 'birth_date' => today()->subYears(6), 'gender' => 'P',
        ]);

        // Janji temu dibuat lewat BookingService supaya slot, kuota, dan nomor antreannya mengikuti aturan yang sama.
        $booking = app(BookingService::class);
        foreach (Doctor::with('schedules', 'leaves')->take(6)->get() as $i => $doctor) {
            $slot = $booking->nextSlot($doctor);
            $reservation = $booking->book($patients[$i % 3], [
                'doctor_id' => $doctor->id, 'date' => $slot['date'], 'time' => $slot['slot']['time'],
                'family_member_id' => $i === 0 ? $child->id : null,
                'guarantor' => $i === 0 ? 'bpjs' : 'umum',
                'insurance_partner_id' => 1, 'policy_number' => '0000000000001',
                'complaint' => $i === 0 ? 'Demam dan batuk' : null,
            ]);
            if ($i % 2) {
                $reservation->update(['status' => 'dikonfirmasi']);
            }
        }

        $orders = app(OrderService::class);
        $orders->create($patients[0], Service::where('name', 'MCU Dasar')->first(), ['scheduled_date' => today()->addDays(3), 'quantity' => 1]);
        $orders->create($patients[1], Service::where('name', 'Laboratorium')->first(), ['scheduled_date' => today(), 'quantity' => 1]);

        foreach ([
            [0, 5, 1, 'Testimoni contoh: pendaftaran lewat website cepat, dan dokternya sabar menjelaskan kondisi anak saya.'],
            [1, 5, null, 'Testimoni contoh: nomor antrean langsung keluar, jadi tidak perlu datang pagi-pagi.'],
            [2, 4, 5, 'Testimoni contoh: ruang tunggu nyaman. Waktu tunggu sedikit lebih lama dari jadwal.'],
        ] as $i => [$p, $rating, $doctorId, $content]) {
            Testimonial::create(['patient_id' => $patients[$p]->id, 'doctor_id' => $doctorId, 'rating' => $rating, 'content' => $content, 'created_at' => now()->subDays($i)]);
        }
    }
}
