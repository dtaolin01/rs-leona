# 7. Akun pasien

## Gunanya apa

Setelah masuk, pasien punya enam menu: Reservasi, Order, Testimoni, Anggota keluarga, Notifikasi, dan Profil. Halaman ini membahas empat yang terakhir.

## File yang terlibat

| Menu | Controller | Tampilan |
| --- | --- | --- |
| Anggota keluarga | `app/Http/Controllers/Patient/FamilyController.php` | `resources/views/patient/family` |
| Testimoni | `app/Http/Controllers/Patient/TestimonialController.php` | `resources/views/patient/testimonials` |
| Notifikasi dan profil | `app/Http/Controllers/Patient/ProfileController.php` | `resources/views/patient/profile.blade.php` |

Semua menu memakai kerangka `resources/views/layouts/account.blade.php`.

## Pola terpenting: data milik sendiri

`app/Http/Controllers/Patient/FamilyController.php`

```php
public function update(Request $request, int $id)
{
    $request->user('patient')->familyMembers()->findOrFail($id)->update($this->validated($request, $id));

    return redirect()->route('akun.keluarga.index')->with('success', 'Data anggota keluarga disimpan.');
}
```

Perhatikan `$request->user('patient')->familyMembers()->findOrFail($id)`. Pencarian dimulai **dari pasien yang sedang masuk**, jadi ID milik orang lain tidak akan ditemukan dan hasilnya 404.

Bandingkan dengan cara yang salah:

```php
FamilyMember::findOrFail($id); // siapa pun bisa mengubah data siapa pun
```

Celah ini dikenal sebagai **IDOR** (*Insecure Direct Object Reference*). Pola yang benar dipakai di semua controller pasien.

## CRUD dengan Route::resource

`routes/web.php`

```php
Route::resource('testimoni', Patient\TestimonialController::class)->except('show')->parameters(['testimoni' => 'id'])->whereNumber('id');
Route::resource('keluarga', Patient\FamilyController::class)->except('show')->parameters(['keluarga' => 'id'])->whereNumber('id');
```

Satu baris membuat enam alamat sekaligus:

| Metode | Alamat | Fungsi |
| --- | --- | --- |
| GET | `/akun/testimoni` | `index` (daftar) |
| GET | `/akun/testimoni/create` | `create` (form baru) |
| POST | `/akun/testimoni` | `store` (simpan) |
| GET | `/akun/testimoni/{id}/edit` | `edit` (form ubah) |
| PUT | `/akun/testimoni/{id}` | `update` (simpan perubahan) |
| DELETE | `/akun/testimoni/{id}` | `destroy` (hapus) |

Form HTML hanya mengenal GET dan POST, jadi Blade memakai `@method('put')` atau `@method('delete')` sebagai penanda.

## Anggota keluarga

Satu akun bisa membuat janji untuk anak atau orang tua. Anggota yang sudah punya riwayat janji tidak bisa dihapus:

`app/Http/Controllers/Patient/FamilyController.php`

```php
public function destroy(Request $request, int $id)
{
    $member = $request->user('patient')->familyMembers()->findOrFail($id);
    if ($member->reservations()->exists()) {
        return back()->with('error', "{$member->full_name} punya riwayat janji temu, jadi tidak bisa dihapus.");
    }
    $member->delete();

    return redirect()->route('akun.keluarga.index')->with('success', 'Anggota keluarga dihapus.');
}
```

## Notifikasi

`app/Services/NotificationService.php`

```php
public function send(Patient $patient, string $type, string $message, ?Reservation $reservation = null, ?Order $order = null, ?string $logged = null): Notification
{
    $viaWhatsApp = $this->whatsApp->isConfigured();
    $sent = $viaWhatsApp ? $this->whatsApp->send($patient->phone, $message) : true;

    return Notification::create([
        'patient_id' => $patient->id,
        'reservation_id' => $reservation?->id,
        'order_id' => $order?->id,
        'channel' => $viaWhatsApp ? 'whatsapp' : 'web',
        'type' => $type,
        'message' => $logged ?? $message,
        'status' => $sent ? 'terkirim' : 'gagal',
        'sent_at' => now(),
    ]);
}
```

Semua pemberitahuan lewat satu fungsi ini, sehingga selalu tercatat di tabel `notifications`. Bila WhatsApp belum tersambung, salurannya dicatat sebagai `web`, bukan pura-pura terkirim lewat WhatsApp.

## Coba sendiri

1. Tambah anggota keluarga, lalu buat janji temu atas namanya.
2. Coba hapus anggota itu dan baca pesannya.
3. Buat janji, batalkan, lalu lihat dua notifikasi yang muncul.

## Pertanyaan yang mungkin muncul

**Apakah testimoni diperiksa dulu sebelum tampil?**
Belum. Testimoni langsung tampil, dan admin bisa menghapusnya. Persetujuan admin bisa menjadi pengembangan berikutnya.

**Kenapa hanya nama depan yang tampil di testimoni?**
Untuk menjaga privasi pasien.

---

[← Sebelumnya](06-leona-ai.md) | [Daftar isi](README.md) | [Berikutnya →](08-halaman-publik.md)
