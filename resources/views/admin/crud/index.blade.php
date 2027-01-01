@extends('layouts.admin')
@section('title', $title)
@section('content')
<div class="head"><h1>{{ $title }}</h1>@if ($canCreate)<a class="btn sm" href="{{ route("admin.$route.create") }}"><x-icon name="plus" /> Tambah</a>@endif</div>
<form class="toolbar">
  @if ($searchable)<input class="input" type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari" aria-label="Cari">@endif
  @foreach ($filters as $name => [$label, $options])<select class="input" name="{{ $name }}" aria-label="{{ $label }}" onchange="this.form.submit()"><option value="">{{ $label }}</option>@foreach ($options as $k => $v)<option value="{{ $k }}" @selected((string) request($name) === (string) $k)>{{ $v }}</option>@endforeach</select>@endforeach
  @if ($searchable)<button class="btn line sm">Cari</button>@endif
</form>
@if ($records->isEmpty())<p class="empty">{{ request()->query() ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data.' }}</p>
@else
<div class="scroll"><table class="table">
  <thead><tr>@foreach ($columns as $label => $cell)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
  <tbody>@foreach ($records as $record)<tr>
    @foreach ($columns as $cell)<td>@if ($loop->first)<a href="{{ route("admin.$route.show", $record->id) }}"><b class="cell">{{ $cell($record) }}</b></a>@else<span class="cell">{{ $cell($record) }}</span>@endif</td>@endforeach
    <td><div class="row" style="flex-wrap:nowrap;justify-content:flex-end">@if ($canEdit)<a href="{{ route("admin.$route.edit", $record->id) }}" class="small">Ubah</a>@endif @if ($canDelete)@include('admin.crud._delete', ['id' => $record->id, 'link' => true])@endif</div></td>
  </tr>@endforeach</tbody>
</table></div>
{{ $records->links() }}
@endif
@endsection
