@extends('layouts.admin')
@section('title', 'Buat reservasi')
@section('content')
<a class="crumb" href="{{ route('admin.reservasi.index') }}"><x-icon name="arrow-left" /> Reservasi</a>
<h1 style="margin-bottom:24px">Buat reservasi untuk pasien</h1>
@if ($errors->any())<div class="flash error-box" role="alert"><x-icon name="triangle-alert" /> {{ $errors->first() }}</div>@endif
<form id="admin-booking" method="post" class="stack" style="max-width:820px;gap:22px" action="{{ route('admin.reservasi.store') }}" data-initial="{{ json_encode(['date' => old('date'), 'time' => old('time')]) }}">
  @csrf
  <div class="form-grid">
    <x-field name="patient_id" label="Pasien" :options="$patients->mapWithKeys(fn ($p) => [$p->id => $p->full_name.' ('.$p->phone.')'])" placeholder="Pilih pasien" required />
    <div class="field"><label for="fam">Untuk</label><select class="input" id="fam" name="family_member_id"><option value="">Pasien sendiri</option>@foreach ($patients as $p)@foreach ($p->familyMembers as $m)<option value="{{ $m->id }}" data-patient="{{ $p->id }}" @selected((int) old('family_member_id') === $m->id)>{{ $m->full_name }}</option>@endforeach @endforeach</select></div>
    <x-field name="doctor_id" label="Dokter" :options="$doctors->mapWithKeys(fn ($d) => [$d->id => $d->name.' ('.$d->specialist->name.')'])" placeholder="Pilih dokter" required />
  </div>
  <p class="help">Pasien belum terdaftar? <a href="{{ route('admin.pasien.create') }}">Daftarkan pasien</a> dulu.</p>
  <div class="field"><span class="label">Tanggal</span><div class="grid-dates" data-dates><p class="muted full">Pilih dokter dulu.</p></div></div>
  <div class="field"><span class="label">Jam</span><div class="grid-times" data-times></div></div>
  <div class="form-grid">
    <x-field name="guarantor" label="Penjamin" :options="\App\Models\Reservation::GUARANTORS" value="umum" />
    <div data-when="asuransi"><x-field name="insurance_partner_id" label="Rekanan asuransi" :options="$insurers->pluck('name', 'id')" placeholder="Pilih rekanan" required /></div>
    <div data-when="bpjs asuransi"><x-field name="policy_number" label="Nomor kartu BPJS / polis" required /></div>
  </div>
  <x-field name="complaint" label="Keluhan (opsional)" type="textarea" />
  <div><button class="btn">Buat reservasi</button></div>
</form>
@endsection
