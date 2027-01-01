@extends('layouts.app')
@section('title', 'Ketentuan & privasi')
@section('content')
<div class="wrap page">
@include('partials.flash')
<div class="prose">
  <h1 style="margin-bottom:20px">Ketentuan & kebijakan privasi</h1>
  <p>Situs ini adalah proyek kuliah. Untuk mencoba, gunakan data contoh, bukan NIK atau nomor kartu yang asli.</p>
  <h2 id="ketentuan" style="margin:32px 0 12px;font-size:1.3rem">Ketentuan penggunaan</h2>
  <p>Isi data sesuai KTP dan datang 30 menit sebelum jadwal. Janji temu dan order bisa dibatalkan selama statusnya belum selesai.</p>
  <p>Pembayaran dilakukan di kasir rumah sakit. Website hanya mencatat statusnya.</p>
  <p>Jawaban Leona AI adalah informasi umum, bukan diagnosis. Untuk keadaan darurat, datang ke IGD atau hubungi 119.</p>
  <h2 id="privasi" style="margin:32px 0 12px;font-size:1.3rem">Kebijakan privasi</h2>
  <p>Kami menyimpan nama, nomor telepon, alamat, NIK, dan data janji temu untuk pendaftaran pasien. Data ini hanya bisa dilihat oleh Anda dan admin rumah sakit.</p>
  <p>Percakapan dengan Leona AI disimpan agar admin bisa memperbaiki jawabannya, dan bisa diproses oleh penyedia layanan AI. Jangan menuliskan NIK atau nomor kartu di chat.</p>
</div>
</div>
@endsection
