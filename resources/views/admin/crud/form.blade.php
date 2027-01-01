@extends('layouts.admin')
@section('title', ($record ? 'Ubah ' : 'Tambah ').strtolower($title))
@section('content')
<a class="crumb" href="{{ $record ? route("admin.$route.show", $record->id) : route("admin.$route.index") }}"><x-icon name="arrow-left" /> {{ $record ? $name : $title }}</a>
<h1 style="margin-bottom:24px">{{ $record ? 'Ubah' : 'Tambah' }} {{ strtolower($title) }}</h1>
<form method="post" enctype="multipart/form-data" class="form-grid" style="max-width:820px" action="{{ $record ? route("admin.$route.update", $record->id) : route("admin.$route.store") }}">
  @csrf @if ($record) @method('put') @endif
  @foreach ($fields as $key => $f)
    @php
      $value = $record?->$key ?? ($f['default'] ?? null);
      if ($value instanceof \Carbon\CarbonInterface) $value = $value->toDateString();
      if ($f['type'] === 'time') $value = substr((string) $value, 0, 5);
      if ($f['type'] === 'number' && $value !== null) $value = $value + 0;
      if ($f['type'] === 'password') $value = null;
      $required = in_array('required', $f['rules'], true);
    @endphp
    <div @class(['full' => in_array($f['type'], ['textarea', 'checkbox'])])>
    @if ($f['type'] === 'checkbox')
      <label class="check"><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $value))> {{ $f['label'] }}</label>
    @elseif ($f['type'] === 'select')
      <x-field :name="$key" :label="$f['label']" :options="$f['options']" placeholder="Pilih" :value="$value" :help="$f['help'] ?? null" :required="$required" />
    @elseif ($f['type'] === 'image')
      <x-field :name="$key" :label="$f['label']" type="file" accept="image/*" :help="($record?->$key ? 'Biarkan kosong untuk memakai gambar sekarang. ' : '').$f['help']" />
    @else
      <x-field :name="$key" :label="$f['label']" :type="$f['type']" :value="$value" :rows="$f['rows'] ?? 4" :autocomplete="$f['type'] === 'password' ? 'new-password' : null" :help="$f['help'] ?? null" :required="$required" />
    @endif
    </div>
  @endforeach
  <div class="full"><button class="btn">{{ $record ? 'Simpan perubahan' : 'Tambah '.strtolower($title) }}</button></div>
</form>
@endsection
