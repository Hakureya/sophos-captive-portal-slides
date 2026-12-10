@extends('layout')
@php $edit = $site->exists; @endphp
@section('title', $edit ? 'Edit lokasi' : 'Tambah lokasi')
@section('content')
<div class="page-head"><div><h1 class="h1">{{ $edit ? 'Edit lokasi' : 'Tambah lokasi' }}</h1><p class="sub">Kode lokasi dipakai di Custom HTML Sophos untuk lokasi tersebut.</p></div></div>
<form method="post" action="{{ $edit ? route('sites.update',$site) : route('sites.store') }}" class="card pad" style="max-width:520px;display:grid;gap:16px">
  @csrf @if($edit) @method('PUT') @endif
  <div><label class="label">Nama lokasi</label><input class="input" name="name" value="{{ old('name',$site->name) }}" required maxlength="80" placeholder="mis. Lobi Kantor Pusat">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
  <div><label class="label">Kode (slug)</label><input class="input" name="slug" value="{{ old('slug',$site->slug) }}" maxlength="60" placeholder="otomatis dari nama">
    <p class="hint">Huruf kecil, angka, dan tanda minus. Mengubah kode berarti Custom HTML lokasi itu harus diperbarui.</p>@error('slug')<p class="err">{{ $message }}</p>@enderror</div>
  <div style="display:flex;gap:10px"><button class="btn btn-primary">Simpan</button><a href="{{ route('sites.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
