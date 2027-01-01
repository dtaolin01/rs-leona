# 5. Order dan pembayaran

## Gunanya apa

Pasien memesan pemeriksaan (laboratorium, radiologi, paket MCU) tanpa memilih dokter. **Pembayaran dilakukan di kasir**, dan website hanya mencatat statusnya, sesuai proposal.

## Bedanya dengan janji temu

| | Janji temu | Order |
| --- | --- | --- |
| Untuk | Bertemu dokter | Pemeriksaan atau paket |
| Memilih | Dokter, tanggal, jam | Tanggal dan jumlah orang |
| Nomor | Antrean `A-003` | Kode `ORD-270104-AB12` |
| Harga | Diisi admin setelah diperiksa | Dihitung otomatis |

## File yang terlibat

| File | Tugasnya |
| --- | --- |
| `app/Http/Controllers/Patient/OrderController.php` | Membuat, melihat, membatalkan order |
| `app/Services/OrderService.php` | Menyimpan order dan catatan pembayarannya |
| `app/Http/Controllers/Admin/OrderController.php` | Mengubah status order |
| `app/Http/Controllers/Admin/PaymentController.php` | Mencatat pembayaran |

## Alurnya

```mermaid
flowchart LR
  A[Pasien order] --> B[Order: menunggu<br>Bayar: belum bayar]
  B --> C[Admin memproses]
  C --> D[Pasien bayar di kasir]
  D --> E[Admin catat: lunas]
  E --> F[Order: selesai]
```

Status order dan status pembayaran **terpisah**. Order bisa selesai diproses walaupun pembayarannya menyusul, dan sebaliknya.

## Kode penting

**Layanan mana yang bisa diorder.**

`app/Models/Service.php`

```php
public function canBeOrdered(): bool
{
    return $this->is_active && $this->price !== null && in_array($this->category, ['penunjang', 'mcu']);
}
```

IGD dan poli tidak punya harga yang dipublikasi, jadi tidak bisa diorder.

**Membuat order.**

`app/Services/OrderService.php`

```php
public function create(Patient $patient, Service $service, array $data): Order
{
    return Order::resolveConnection()->transaction(function () use ($patient, $service, $data) {
        do {
            $code = 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (Order::where('order_code', $code)->exists());

        $order = Order::create([
            'order_code' => $code,
            'patient_id' => $patient->id,
            'service_id' => $service->id,
            'scheduled_date' => $data['scheduled_date'],
            'quantity' => $data['quantity'],
            'total_price' => $service->price * $data['quantity'],
            'notes' => $data['notes'] ?? null,
            'status' => 'menunggu',
        ]);
        $order->payment()->create(['amount' => $order->total_price, 'status' => 'belum_bayar']);

        return $order;
    });
}
```

- Harga dihitung di server dari `$service->price`. Bila harga dikirim dari browser, pengguna bisa mengubahnya.
- `total_price` **disimpan**, bukan dihitung ulang nanti. Bila harga layanan naik bulan depan, order lama tidak ikut berubah.
- Order dan pembayaran dibuat dalam satu transaksi, jadi tidak ada order tanpa catatan pembayaran.

**Mencatat pembayaran.**

`app/Http/Controllers/Admin/PaymentController.php`

```php
private function save(Request $request, Model $owner)
{
    $data = $request->validate([
        'amount' => ['required', 'numeric', 'between:0,9999999999'],
        'method' => ['nullable', 'required_if:status,lunas', 'in:'.implode(',', array_keys(Payment::METHODS))],
        'status' => ['required', 'in:'.implode(',', array_keys(Payment::STATUSES))],
    ], ['method.required_if' => 'Pilih cara bayar untuk pembayaran yang sudah lunas.']);

    $payment = $owner->payment()->firstOrNew();
    $wasPaid = $payment->status === 'lunas';
    $payment->fill($data + ['admin_id' => auth('admin')->id()]);
    $payment->paid_at = $data['status'] === 'lunas' ? ($payment->paid_at ?? now()) : null;
    $payment->save();

    $name = $owner instanceof Order ? "order {$owner->order_code}" : "janji temu {$owner->queue_number}";
    if ($data['status'] === 'lunas' && ! $wasPaid) {
        $this->notifications->send(
            $owner->patient, 'status_bayar', "Pembayaran {$name} sebesar ".rupiah($payment->amount).' sudah lunas. Terima kasih.',
            reservation: $owner instanceof Reservation ? $owner : null,
            order: $owner instanceof Order ? $owner : null,
        );
    }
    ActivityLog::record('status', $payment, "Pembayaran {$name}: ".Payment::STATUSES[$payment->status]);

    return back()->with('success', 'Pembayaran disimpan.');
}
```

- `required_if:status,lunas`: cara bayar wajib dipilih saat menandai lunas.
- `firstOrNew()`: memakai catatan yang sudah ada, atau membuat baru untuk reservasi.
- `admin_id` mencatat siapa yang mengubah.
- Notifikasi hanya dikirim saat status **baru saja** menjadi lunas, bukan setiap kali form disimpan.

## Coba sendiri

1. Order paket MCU untuk 2 orang, lalu cek totalnya.
2. Sebagai admin, tandai lunas tanpa memilih cara bayar. Baca pesan yang muncul.
3. Ubah harga paket itu di menu **Layanan**, lalu lihat order lama. Totalnya tetap.

## Pertanyaan yang mungkin muncul

**Kenapa tidak ada pembayaran online?**
Sesuai ruang lingkup proposal. Payment gateway butuh kerja sama resmi dan penanganan dana. Tabel `payments` sudah siap bila nanti ditambahkan.

**Apa yang terjadi pada pembayaran bila order dibatalkan?**
Yang belum dibayar ikut menjadi dibatalkan. Yang sudah lunas tidak diubah otomatis, karena pengembalian uang harus ditangani kasir.

---

[← Sebelumnya](04-janji-temu.md) | [Daftar isi](README.md) | [Berikutnya →](06-leona-ai.md)
