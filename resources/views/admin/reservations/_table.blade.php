<div class="scroll"><table class="table">
  <thead><tr><th>Antrean</th><th>Pasien</th><th>Dokter</th><th>Jadwal</th><th>Penjamin</th><th>Status</th></tr></thead>
  <tbody>@foreach ($reservations as $r)<tr>
    <td><a href="{{ route('admin.reservasi.show', $r->id) }}"><b>{{ $r->queue_number }}</b></a></td><td>{{ $r->visitorName() }}</td>
    <td>{{ $r->schedule->doctor->name }}<br><span class="small muted">{{ $r->schedule->doctor->specialist->name }}</span></td>
    <td style="white-space:nowrap">{{ tanggal($r->reservation_date, 'ddd, D MMM YYYY') }}<br>{{ $r->timeLabel() }}</td><td>{{ \App\Models\Reservation::GUARANTORS[$r->guarantor] }}</td>
    <td><x-badge :status="$r->status" :labels="\App\Models\Reservation::STATUSES" /></td>
  </tr>@endforeach</tbody>
</table></div>
