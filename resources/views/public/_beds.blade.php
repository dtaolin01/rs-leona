<table class="beds">
@foreach ($rooms as $r)
  <tr><th scope="row">{{ $r->name }}</th>
    <td><span class="bar" aria-hidden="true"><i style="width:{{ $r->total_beds ? round($r->available_beds / $r->total_beds * 100) : 0 }}%"></i></span></td>
    <td>{{ $r->available_beds ? __(':n tempat tidur kosong', ['n' => $r->available_beds]) : __('Penuh') }}</td></tr>
@endforeach
</table>
