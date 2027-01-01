@extends('layouts.admin')
@section('title', 'Reservasi '.$reservation->queue_number)
@section('content')
<a class="crumb" href="{{ route('admin.reservasi.index') }}"><x-icon name="arrow-left" /> Reservasi</a>
<div class="row" style="margin-bottom:24px"><h1>Antrean {{ $reservation->queue_number }}</h1><x-badge :status="$reservation->status" :labels="\App\Models\Reservation::STATUSES" /></div>
<div class="two"><div>
  <dl class="dl side">
    <div><dt>Pasien</dt><dd>{{ $reservation->visitorName() }}</dd></div>
    <div><dt>Pemilik akun</dt><dd><a href="{{ route('admin.pasien.show', $reservation->patient_id) }}">{{ $reservation->patient->full_name }}</a>, {{ $reservation->patient->phone }}</dd></div>
    <div><dt>Dokter</dt><dd>{{ $reservation->schedule->doctor->name }}, poli {{ $reservation->schedule->doctor->specialist->name }}</dd></div>
    <div><dt>Jadwal</dt><dd>{{ tanggal($reservation->reservation_date) }}, {{ $reservation->timeLabel() }}</dd></div>
    <div><dt>Penjamin</dt><dd>{{ $reservation->insurancePartner?->name ?? 'Umum / pribadi' }}{{ $reservation->policy_number ? ", {$reservation->policy_number}" : '' }}</dd></div>
    <div><dt>Keluhan</dt><dd>{{ $reservation->complaint ?: '–' }}</dd></div>
    <div><dt>Dibuat</dt><dd>{{ tanggal($reservation->created_at, 'D MMM YYYY, HH.mm') }} oleh {{ $reservation->created_by }}</dd></div>
  </dl>
  @include('admin._status', ['action' => route('admin.reservasi.status', $reservation->id)])
  @if ($reservation->notifications->isNotEmpty())<h2 style="font-size:1.15rem;margin:32px 0 8px">Notifikasi</h2><div class="items">@foreach ($reservation->notifications as $n)<div class="item small" style="padding:10px 0"><div>{{ $n->message }}<br><span class="muted">{{ tanggal($n->sent_at, 'D MMM YYYY, HH.mm') }}, {{ $n->channel }}, {{ $n->status }}</span></div></div>@endforeach</div>@endif
</div>
  @include('admin._payment', ['payment' => $reservation->payment, 'amount' => null, 'action' => route('admin.reservasi.payment', $reservation->id)])
</div>
@endsection
