@extends('layout')
@php $edit = $slide->exists; $selDays = old('days', $slide->day_list); @endphp
@section('title', $edit ? 'Edit slide' : 'Tambah slide')
@section('content')
<div class="page-head">
  <div><h1 class="h1">{{ $edit ? 'Edit slide' : 'Tambah slide' }}</h1><p class="sub">Gambar dioptimasi otomatis (maks 1920 px, WebP) dan ditampilkan utuh di portal.</p></div>
</div>
<form method="post" enctype="multipart/form-data" action="{{ $edit ? route('slides.update',$slide) : route('slides.store') }}" class="grid lg:grid-cols-5 gap-4">
  @csrf @if($edit) @method('PUT') @endif
  <div class="card pad lg:col-span-3" style="display:grid;gap:18px;align-content:start">
    <div>
      <label class="label">Judul (internal)</label>
      <input class="input" name="title" value="{{ old('title',$slide->title) }}" required maxlength="100">
      @error('title')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
      <div><label class="label">Mulai tayang (tanggal)</label>
        <input class="input" type="date" name="start_date" value="{{ old('start_date',$slide->start_date?->toDateString()) }}"></div>
      <div><label class="label">Selesai tayang (tanggal)</label>
        <input class="input" type="date" name="end_date" value="{{ old('end_date',$slide->end_date?->toDateString()) }}">
        @error('end_date')<p class="err">{{ $message }}</p>@enderror</div>
      <div><label class="label">Jam mulai</label>
        <input class="input" type="time" name="start_time" value="{{ old('start_time', $slide->start_time ? substr($slide->start_time,0,5) : '') }}">
        @error('start_time')<p class="err">{{ $message }}</p>@enderror</div>
      <div><label class="label">Jam selesai</label>
        <input class="input" type="time" name="end_time" value="{{ old('end_time', $slide->end_time ? substr($slide->end_time,0,5) : '') }}">
        @error('end_time')<p class="err">{{ $message }}</p>@enderror</div>
    </div>
    <div>
      <label class="label">Hari tayang</label>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        @foreach(\App\Models\Slide::DAYS as $n => $label)
          <label class="switch" style="gap:6px"><input type="checkbox" name="days[]" value="{{ $n }}" {{ in_array($n, array_map('intval',(array)$selDays), true) ? 'checked' : '' }}><span class="track" style="width:34px;height:20px"></span> {{ $label }}</label>
        @endforeach
      </div>
      <p class="hint">Kosongkan semua = tayang setiap hari. Jam kosong = sepanjang hari. Jam boleh melewati tengah malam (mis. 22:00–02:00).</p>
    </div>
    <div>
      <label class="label">Durasi slide ini (detik)</label>
      <input class="input" type="number" name="duration" min="1" max="120" value="{{ old('duration',$slide->duration) }}" placeholder="Kosong = durasi default">
      @error('duration')<p class="err">{{ $message }}</p>@enderror
    </div>
    <label class="switch"><input type="checkbox" name="is_active" value="1" {{ old('is_active',$slide->is_active) ? 'checked' : '' }}><span class="track"></span> Aktif</label>
    <div style="display:flex;gap:10px"><button class="btn btn-primary">Simpan</button><a href="{{ route('slides.index') }}" class="btn btn-ghost">Batal</a></div>
  </div>

  <div class="card pad lg:col-span-2" style="align-self:start">
    <label class="label">Gambar @if(!$edit)<span style="color:#ef4444">*</span>@endif</label>
    <div class="thumb" id="box" style="{{ $edit ? '' : 'display:none' }};margin-bottom:12px"><img id="pv" src="{{ $edit ? $slide->rel_url : '' }}" alt=""></div>
    <label class="drop">
      @include('partials.icon',['n'=>'upload','class'=>'!w-6 !h-6'])
      <span style="font-weight:600;font-size:14px" id="fn">{{ $edit ? 'Ganti gambar (opsional)' : 'Klik untuk memilih gambar' }}</span>
      <span class="hint" style="margin:0">JPG, PNG, atau WebP · maks 5 MB</span>
      <input type="file" name="image" accept="image/*" {{ $edit ? '' : 'required' }} hidden
        onchange="if(this.files[0]){document.getElementById('pv').src=URL.createObjectURL(this.files[0]);document.getElementById('box').style.display='';document.getElementById('fn').textContent=this.files[0].name}">
    </label>
    @error('image')<p class="err">{{ $message }}</p>@enderror
    <p class="hint">Gunakan rasio yang sama untuk semua slide (mis. 16:9, lebar ≥ 1080 px) agar tampil rapi dan tulisan kecil tetap terbaca.</p>
  </div>
</form>
@endsection
