@extends('layouts.admin')
@section('title', $name)
@section('content')
<a class="crumb" href="{{ route("admin.$route.index") }}"><x-icon name="arrow-left" /> {{ $title }}</a>
<div class="head"><h1>{{ Str::limit($name, 90) }}</h1><div class="row">@if ($canEdit)<a class="btn sm" href="{{ route("admin.$route.edit", $record->id) }}"><x-icon name="pencil" /> Ubah</a>@endif @if ($canDelete)@include('admin.crud._delete', ['id' => $record->id])@endif</div></div>
@if ($image = $record->photo ?? $record->image ?? $record->cover_image ?? $record->logo)<img src="{{ asset($image) }}" alt="" style="max-height:220px;border-radius:10px;margin-bottom:20px">@endif
<dl class="dl side" style="max-width:820px">@foreach ($details as $label => $value)<div><dt>{{ $label }}</dt><dd class="lines">{{ $value }}</dd></div>@endforeach</dl>
@endsection
