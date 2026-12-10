@extends('layout')
@section('title','Pengaturan')
@section('content')
<div class="page-head"><div><h1 class="h1">Pengaturan</h1><p class="sub">Identitas perusahaan dan perilaku slider di halaman login.</p></div></div>
<form method="post" enctype="multipart/form-data" action="{{ route('settings.update') }}" class="grid lg:grid-cols-2 gap-4" style="align-items:start">
  @csrf @method('PUT')

  <div class="card pad" style="display:grid;gap:16px">
    <h2 class="h2" style="margin:0">Identitas</h2>
    <div>
      <label class="label">Nama perusahaan</label>
      <input class="input" name="company_name" maxlength="80" value="{{ old('company_name',$s['company_name']) }}">
      @error('company_name')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="label">Logo</label>
      @if($s['logo'])
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:10px;padding:12px;border:1px solid var(--line);border-radius:12px;background:var(--surface2)">
          <img src="{{ asset('storage/'.$s['logo']) }}" alt="" style="max-height:48px;max-width:160px;object-fit:contain">
          <label class="switch" style="margin-left:auto;font-size:13px"><input type="checkbox" name="remove_logo" value="1"><span class="track"></span> Hapus</label>
        </div>
      @endif
      <input class="input" type="file" name="logo" accept="image/*">
      <p class="hint">PNG/JPG/WebP, maks 2 MB. PNG transparan paling bagus.</p>
      @error('logo')<p class="err">{{ $message }}</p>@enderror
    </div>
  </div>

  <div class="card pad" style="display:grid;gap:16px">
    <h2 class="h2" style="margin:0">Slider</h2>
    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="label">Durasi default (detik)</label>
        <input class="input" type="number" name="default_duration" min="1" max="120" value="{{ old('default_duration',$s['default_duration']) }}">
        @error('default_duration')<p class="err">{{ $message }}</p>@enderror
      </div>
      <div>
        <label class="label">Efek transisi</label>
        <select class="select" name="transition">
          @foreach(['fade'=>'Fade','slide'=>'Geser','zoom'=>'Zoom','none'=>'Tanpa efek'] as $k=>$l)
            <option value="{{ $k }}" @selected(old('transition',$s['transition'])==$k)>{{ $l }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="label">Kecepatan transisi (ms)</label>
        <input class="input" type="number" name="transition_speed" min="100" max="3000" step="50" value="{{ old('transition_speed',$s['transition_speed']) }}">
        @error('transition_speed')<p class="err">{{ $message }}</p>@enderror
      </div>
      <div>
        <label class="label">Warna latar slide</label>
        <input class="input" type="color" name="bg_color" value="{{ old('bg_color',$s['bg_color']) }}">
      </div>
    </div>
    <p class="hint" style="margin:0">Portal selalu menampilkan gambar utuh (tidak terpotong); warna latar mengisi sisa ruang.</p>
  </div>

  <div class="lg:col-span-2" style="display:flex;gap:10px"><button class="btn btn-primary">Simpan pengaturan</button></div>
</form>

<div class="card pad mt-4">
  <h2 class="h2">Endpoint untuk halaman login Sophos</h2>
  <div class="grid sm:grid-cols-2 gap-3" style="font-size:13px">
    <div><div class="hint" style="margin:0 0 4px">API</div><code style="display:block;padding:10px 12px;border-radius:10px;background:var(--surface2);border:1px solid var(--line);word-break:break-all">{{ url('api/v1/slides') }}</code></div>
    <div><div class="hint" style="margin:0 0 4px">Skrip slider</div><code style="display:block;padding:10px 12px;border-radius:10px;background:var(--surface2);border:1px solid var(--line);word-break:break-all">{{ url('slider.js') }}</code></div>
  </div>
</div>
@endsection
