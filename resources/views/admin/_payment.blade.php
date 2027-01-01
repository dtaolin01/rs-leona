{{-- $payment boleh null, $action tujuan form, $amount nilai awal --}}
<form method="post" action="{{ $action }}" class="panel stack">
  @csrf
  <h2 style="font-size:1.15rem">Pembayaran</h2>
  <x-field name="amount" label="Jumlah tagihan (Rp)" type="number" min="0" step="1" :value="$payment ? $payment->amount + 0 : $amount" required />
  <x-field name="method" label="Cara bayar di kasir" :options="\App\Models\Payment::METHODS" placeholder="Belum dipilih" :value="$payment?->method" />
  <x-field name="status" label="Status" :options="\App\Models\Payment::STATUSES" :value="$payment?->status ?? 'belum_bayar'" />
  <button class="btn">Simpan pembayaran</button>
  @if ($payment?->paid_at)<p class="help">Lunas {{ tanggal($payment->paid_at, 'D MMM YYYY, HH.mm') }}{{ $payment->admin ? ', dicatat '.$payment->admin->name : '' }}.</p>@endif
</form>
