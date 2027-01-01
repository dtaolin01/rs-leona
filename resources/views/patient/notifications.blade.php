@extends('layouts.account')
@section('title', __('Notifikasi'))
@section('account')
<h1 style="margin-bottom:24px">{{ __('Notifikasi') }}</h1>
@if ($notifications->isEmpty())<p class="empty">{{ __('Belum ada notifikasi. Konfirmasi dan pengingat janji temu akan muncul di sini.') }}</p>@endif
<div class="items">
@foreach ($notifications as $n)
  <article class="item"><div><h3>{{ __(\App\Models\Notification::TYPES[$n->type]) }}</h3><p>{{ $n->message }}</p><p class="small muted">{{ tanggal($n->sent_at, 'D MMMM YYYY, HH.mm') }}, lewat {{ $n->channel === 'whatsapp' ? 'WhatsApp' : 'web' }}{{ $n->status === 'gagal' ? ' (gagal terkirim)' : '' }}</p></div>
  @if ($n->reservation_id)<a class="btn line sm" href="{{ route('akun.reservasi.show', $n->reservation_id) }}">{{ __('Lihat janji') }}</a>@elseif ($n->order_id)<a class="btn line sm" href="{{ route('akun.order.show', $n->order_id) }}">{{ __('Lihat order') }}</a>@endif</article>
@endforeach
</div>
{{ $notifications->links() }}
@endsection
