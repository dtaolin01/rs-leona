# 10. Laporan dan dashboard

## Gunanya apa

- **Dashboard** menjawab: apa yang harus dikerjakan hari ini?
- **Laporan** menjawab: bagaimana hasilnya dalam satu periode?

## File yang terlibat

- `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`
- `app/Http/Controllers/Admin/ReportController.php`, `resources/views/admin/report.blade.php`

## Dashboard

Bagian atas berisi angka hari ini, bagian **Perlu ditindaklanjuti** berisi reservasi menunggu, order menunggu, order belum dibayar, dan pertanyaan Leona yang belum terjawab. Setiap angka bisa diklik menuju daftar yang sudah terfilter.

Grafik batangnya tidak memakai pustaka tambahan. Tinggi batang dihitung di Blade:

```
tinggi = jumlah hari itu ÷ jumlah terbanyak × 120 piksel
```

## Kode penting

**Menghitung laporan.**

`app/Http/Controllers/Admin/ReportController.php`

```php
public function index(Request $request)
{
    [$from, $to] = $this->period($request);
    $reservations = $this->reservations($from, $to)->get();
    $orders = $this->orders($from, $to)->get();
    $paid = $reservations->pluck('payment')->concat($orders->pluck('payment'))->filter(fn ($p) => $p?->status === 'lunas');

    return view('admin.report', [
        'from' => $from,
        'to' => $to,
        'reservationStatus' => $reservations->countBy('status'),
        'orderStatus' => $orders->countBy('status'),
        'perPoli' => $reservations->where('status', '!=', 'dibatalkan')->countBy(fn ($r) => $r->schedule->doctor->specialist->name)->sortDesc(),
        'perService' => $orders->where('status', '!=', 'dibatalkan')->groupBy('service.name')->map(fn ($g) => ['count' => $g->sum('quantity'), 'total' => $g->sum('total_price')])->sortByDesc('total'),
        'perMethod' => $paid->groupBy('method')->map(fn ($g) => $g->sum('amount')),
        'income' => $paid->sum('amount'),
        'guarantors' => $reservations->where('status', '!=', 'dibatalkan')->countBy('guarantor'),
    ]);
}
```

- `countBy('status')` menghasilkan jumlah per status, misalnya `menunggu: 4, selesai: 2`.
- `groupBy('method')->map(... sum('amount'))` menjumlahkan uang per cara bayar.
- **Pendapatan hanya menghitung yang lunas.**
- Periode memakai **tanggal kunjungan atau layanan**, bukan tanggal uang diterima.

**Ekspor CSV.**

`app/Http/Controllers/Admin/ReportController.php`

```php
public function export(Request $request, string $type)
{
    [$from, $to] = $this->period($request);
    if ($type === 'reservasi') {
        $header = ['Antrean', 'Tanggal', 'Jam', 'Pasien', 'Dokter', 'Poli', 'Penjamin', 'Status', 'Tagihan', 'Status bayar'];
        $rows = $this->reservations($from, $to)->get()->map(fn ($r) => [
            $r->queue_number, $r->reservation_date->toDateString(), substr($r->reservation_time, 0, 5), $r->visitorName(), $r->schedule->doctor->name,
            $r->schedule->doctor->specialist->name, Reservation::GUARANTORS[$r->guarantor], Reservation::STATUSES[$r->status],
            $r->payment ? (int) $r->payment->amount : '', $r->payment ? Payment::STATUSES[$r->payment->status] : '',
        ]);
    } else {
        $header = ['Kode', 'Tanggal', 'Pasien', 'Layanan', 'Jumlah', 'Total', 'Status', 'Status bayar', 'Cara bayar'];
        $rows = $this->orders($from, $to)->get()->map(fn ($o) => [
            $o->order_code, $o->scheduled_date->toDateString(), $o->patient->full_name, $o->service->name, $o->quantity, (int) $o->total_price,
            Order::STATUSES[$o->status], $o->payment ? Payment::STATUSES[$o->payment->status] : '', $o->payment?->method ? Payment::METHODS[$o->payment->method] : '',
        ]);
    }

    return response()->streamDownload(function () use ($header, $rows) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\u{FEFF}"); // supaya Excel membaca huruf dengan benar
        foreach ([$header, ...$rows] as $row) {
            // Teks yang diawali tanda rumus diberi kutip agar tidak dijalankan Excel.
            fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t]/', $v) ? "'{$v}" : $v, $row), ',', '"', '');
        }
        fclose($out);
    }, "laporan-{$type}-{$from->toDateString()}-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=utf-8']);
}
```

- `streamDownload` mengirim file langsung tanpa menyimpannya di server.
- `\u{FEFF}` (BOM) membuat Excel membaca huruf khusus dengan benar.
- Teks yang diawali `=`, `+`, `-`, atau `@` diberi tanda kutip. Tanpa itu, nama pasien seperti `=1+1` akan dijalankan Excel sebagai rumus. Serangan ini disebut *CSV injection*.

## Coba sendiri

1. Tandai satu order lunas, lalu lihat angka **Pembayaran lunas** berubah.
2. Unduh CSV reservasi dan buka di Excel atau Google Sheets.
3. Tekan **Cetak** dan perhatikan menu serta tombol hilang. Aturannya ada di bagian `@media print` pada `public/css/app.css`.

## Pertanyaan yang mungkin muncul

**Kenapa tidak dihitung dengan SQL saja?**
Untuk data sebesar ini, collection Laravel lebih mudah dibaca. Bila datanya puluhan ribu baris, `GROUP BY` di SQL lebih hemat memori.

---

[← Sebelumnya](09-panel-admin.md) | [Daftar isi](README.md) | [Berikutnya →](11-tampilan.md)
