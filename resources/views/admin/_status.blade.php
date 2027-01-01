@if ($next)
<div class="row" style="margin-top:22px">
@foreach ($next as $s)
  <form method="post" action="{{ $action }}" @if ($s === 'dibatalkan') data-confirm="Batalkan? Pasien akan mendapat notifikasi." @endif>@csrf<input type="hidden" name="status" value="{{ $s }}"><button class="btn {{ $s === 'dibatalkan' ? 'danger' : '' }}">{{ ['dikonfirmasi' => 'Konfirmasi', 'diproses' => 'Proses order', 'selesai' => 'Tandai selesai', 'dibatalkan' => 'Batalkan'][$s] }}</button></form>
@endforeach
</div>
@endif
