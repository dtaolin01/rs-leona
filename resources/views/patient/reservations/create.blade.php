@extends('layouts.app')
@section('title', __('Buat janji temu'))
@section('content')
@php
    // Isian awal: dari form yang gagal validasi, atau dari tautan dokter / Leona AI.
    $doctorId = (int) old('doctor_id', request('doctor'));
    $selected = $doctors->firstWhere('id', $doctorId);
    $poliId = (int) ($selected?->specialist_id ?? request('poli', $specialists->first()?->id));
    $failed = $errors->isNotEmpty();
    $errorStep = $errors->hasAny(['doctor_id']) ? 1 : ($errors->hasAny(['date', 'time', 'patient_id']) ? 2 : 3);
    $initial = ['date' => old('date', request('date')), 'time' => old('time', request('time')), 'step' => $failed ? $errorStep : null, 'message' => $errors->first() ?: null];
    $pay = old('guarantor', 'umum');
@endphp
<div class="wrap page">
  @include('partials.flash')
  <h1 style="margin-bottom:24px">{{ __('Buat Janji Temu') }}</h1>
  <ol class="stepper">@foreach (['Poli & dokter', 'Tanggal & jam', 'Data & penjamin', 'Konfirmasi'] as $label)<li><b>{{ $loop->iteration }}</b><span>{{ __($label) }}</span></li>@endforeach</ol>
  <div class="booking">
    <form class="panel" id="booking" method="post" action="{{ route('janji') }}" data-initial="{{ json_encode($initial) }}" data-zone="{{ config('leona.timezone_label') }}" novalidate>
      @csrf
      <section class="booking-step">
        <div><h2 style="font-size:1.25rem">{{ __('Pilih poli') }}</h2>
          <div class="chips">@foreach ($specialists as $s)<label class="pick"><input type="radio" name="poli" value="{{ $s->id }}" @checked($s->id === $poliId)><span>{{ __($s->name) }}</span></label>@endforeach</div></div>
        <div><h2 style="font-size:1.25rem">{{ __('Pilih dokter') }}</h2>
          @foreach ($doctors as $d)
          <label class="pick" data-doctor-poli="{{ $d->specialist_id }}"><input type="radio" name="doctor_id" value="{{ $d->id }}" data-name="{{ $d->name }}" data-poli="{{ __($d->specialist->name) }}" @checked($d->id === $doctorId)>
            <span class="doc-row"><x-portrait :doctor="$d" round /><span>{{ $d->name }}<br><span class="small muted" style="font-weight:500">{{ $d->scheduleSummary() }}</span></span><em class="choose">{{ __('Pilih') }}</em><em class="chosen">{{ __('Dipilih') }}</em></span></label>
          @endforeach</div>
      </section>
      <section class="booking-step" hidden>
        <div><h2 style="font-size:1.25rem">{{ __('Pilih tanggal') }}</h2><div class="grid-dates" data-dates></div></div>
        <div><h2 style="font-size:1.25rem">{{ __('Pilih jam') }}</h2><div class="grid-times" data-times></div></div>
      </section>
      <section class="booking-step" hidden>
        <div><h2 style="font-size:1.25rem">{{ __('Janji temu untuk') }}</h2>
          <div class="chips">
            <label class="pick"><input type="radio" name="family_member_id" value="" data-name="{{ $patient->full_name }}" @checked(! old('family_member_id'))><span>{{ __('Diri sendiri') }}</span></label>
            @foreach ($patient->familyMembers as $m)<label class="pick"><input type="radio" name="family_member_id" value="{{ $m->id }}" data-name="{{ $m->full_name }}" @checked((int) old('family_member_id') === $m->id)><span>{{ $m->full_name }}</span></label>@endforeach
          </div>
          <p class="help">Untuk orang lain di keluarga, <a href="{{ route('akun.keluarga.create') }}">tambahkan anggota keluarga</a> dulu.</p>
          <dl class="dl side small"><div><dt>{{ __('Pemilik akun') }}</dt><dd>{{ $patient->full_name }}</dd></div><div><dt>NIK</dt><dd>{{ $patient->maskedNik() }}</dd></div><div><dt>{{ __('No. HP') }}</dt><dd>{{ $patient->phone }}</dd></div></dl>
          <x-field name="complaint" :label="__('Keluhan singkat (opsional)')" type="textarea" maxlength="500" :placeholder="__('Contoh: demam 3 hari, batuk')" /></div>
        <div><h2 style="font-size:1.25rem">{{ __('Penjamin biaya') }}</h2>
          <div class="chips">@foreach (\App\Models\Reservation::GUARANTORS as $key => $label)<label class="pick"><input type="radio" name="guarantor" value="{{ $key }}" data-name="{{ __($label) }}" @checked($pay === $key)><span>{{ __($label) }}</span></label>@endforeach</div>
          <div data-when="bpjs" class="field"><label for="bpjs-no">{{ __('Nomor kartu BPJS') }}</label><input class="input" id="bpjs-no" name="policy_number" inputmode="numeric" pattern="[0-9 \-]{13,20}" required data-invalid="{{ __('Isi 13 digit nomor kartu BPJS.') }}" placeholder="13 digit" value="{{ $pay === 'bpjs' ? old('policy_number') : '' }}"><p class="help">{{ __('Bawa surat rujukan dari faskes 1 saat datang.') }}</p></div>
          <div data-when="asuransi" class="form-grid">
            <div class="field"><label for="ins">{{ __('Rekanan asuransi') }}</label><select class="input" id="ins" name="insurance_partner_id" required data-invalid="{{ __('Pilih rekanan asuransi.') }}"><option value="">{{ __('Pilih rekanan') }}</option>@foreach ($insurers as $i)<option value="{{ $i->id }}" @selected((int) old('insurance_partner_id') === $i->id)>{{ $i->name }}</option>@endforeach</select></div>
            <div class="field"><label for="polis">{{ __('Nomor polis') }}</label><input class="input" id="polis" name="policy_number" maxlength="30" required data-invalid="{{ __('Isi nomor polis.') }}" value="{{ $pay === 'asuransi' ? old('policy_number') : '' }}"></div>
          </div></div>
      </section>
      <section class="booking-step" hidden>
        <div><h2 style="font-size:1.25rem">{{ __('Periksa kembali') }}</h2>
          <dl class="dl side">@foreach (['poli' => 'Poli', 'doctor' => 'dokter', 'date' => 'Tanggal', 'time' => 'Jam', 'patient' => 'pasien', 'pay' => 'Penjamin'] as $k => $l)<div><dt>{{ ucfirst(__($l)) }}</dt><dd data-sum="{{ $k }}">–</dd></div>@endforeach</dl>
          <p class="help">{{ __('Harap datang 30 menit sebelum jadwal untuk registrasi ulang. Pengingat dikirim sehari sebelumnya. Janji bisa dibatalkan dari akun Anda.') }}</p></div>
      </section>
      <p class="error" data-message role="alert" style="margin-top:16px;min-height:1.6em"></p>
      <div class="step-nav"><button type="button" class="btn line" data-back>{{ __('Batal') }}</button><button type="button" class="btn" data-next>{{ __('Lanjut') }}</button><button type="submit" class="btn accent" data-submit hidden>{{ __('Konfirmasi Janji Temu') }}</button></div>
    </form>
    <aside class="panel summary" aria-label="{{ __('Ringkasan') }}"><h2 style="font-size:1.15rem">{{ __('Ringkasan') }}</h2>
      <dl>@foreach (['poli' => 'Poli', 'doctor' => 'dokter', 'date' => 'Tanggal', 'time' => 'Jam', 'patient' => 'pasien', 'pay' => 'Penjamin'] as $k => $l)<div><dt>{{ ucfirst(__($l)) }}</dt><dd data-sum="{{ $k }}">–</dd></div>@endforeach</dl>
      <p class="help">{{ __('Bingung memilih dokter?') }} <button type="button" class="linkbtn" data-open-leona>{{ __('Tanya Leona AI') }}</button></p></aside>
  </div>
</div>
@endsection
