@extends('layout')
@section('title','Akun Saya')
@section('content')
<div class="page-head"><div><h1 class="h1">Akun Saya</h1><p class="sub">Kelola profil dan keamanan akun Anda.</p></div></div>

@if(session('recovery'))
<div class="card pad mb-4" style="border-color:#f59e0b">
  <h2 class="h2" style="color:#d97706">Simpan kode pemulihan ini sekarang</h2>
  <p class="sub" style="margin-bottom:12px">Tiap kode hanya bisa dipakai sekali bila Anda kehilangan akses ke aplikasi autentikator. Kode ini <b>tidak akan ditampilkan lagi</b>.</p>
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" style="font-family:ui-monospace,monospace">
    @foreach(session('recovery') as $c)<code style="padding:8px 10px;border-radius:8px;background:var(--surface2);border:1px solid var(--line);text-align:center">{{ $c }}</code>@endforeach
  </div>
</div>
@endif

<div class="grid lg:grid-cols-2 gap-4" style="align-items:start">
  <form method="post" action="{{ route('account.update') }}" class="card pad" style="display:grid;gap:16px">
    @csrf @method('PUT')
    <div style="display:flex;align-items:center;gap:14px">
      <span class="avatar" style="width:52px;height:52px;font-size:20px">{{ Str::upper(Str::substr($user->name,0,1)) }}</span>
      <div><h2 class="h2" style="margin:0">Profil</h2><div class="sub" style="margin:0;font-size:13px">Peran: {{ $user->role_label }} · dibuat {{ $user->created_at?->format('d M Y') }}</div></div>
    </div>
    <div><label class="label">Nama</label><input class="input" name="name" value="{{ old('name',$user->name) }}" required maxlength="100">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email',$user->email) }}" required>@error('email')<p class="err">{{ $message }}</p>@enderror</div>
    <div><button class="btn btn-primary">Simpan profil</button></div>
  </form>

  <form method="post" action="{{ route('account.password') }}" class="card pad" style="display:grid;gap:16px">
    @csrf @method('PUT')
    <div style="display:flex;align-items:center;gap:14px">
      <span class="ib ib-indigo">@include('partials.icon',['n'=>'key','class'=>'!w-5 !h-5'])</span>
      <div><h2 class="h2" style="margin:0">Ganti password</h2><div class="sub" style="margin:0;font-size:13px">Minimal 8 karakter.</div></div>
    </div>
    <div><label class="label">Password saat ini</label><input class="input" type="password" name="current_password" autocomplete="current-password" required>@error('current_password')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Password baru</label><input class="input" type="password" name="password" autocomplete="new-password" required>@error('password')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Ulangi password baru</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password" required></div>
    <div><button class="btn btn-primary">Ganti password</button></div>
  </form>

  <div class="card pad lg:col-span-2" style="display:grid;gap:14px">
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
      <span class="ib ib-green">@include('partials.icon',['n'=>'shield','class'=>'!w-5 !h-5'])</span>
      <div style="flex:1;min-width:200px"><h2 class="h2" style="margin:0">Verifikasi 2 langkah (2FA)</h2>
        <div class="sub" style="margin:0;font-size:13px">Tambahan kode dari aplikasi autentikator (Google Authenticator, Authy, Microsoft Authenticator) saat login.</div></div>
      <span class="badge {{ $user->two_factor_enabled ? 'b-green' : 'b-gray' }}">{{ $user->two_factor_enabled ? 'Aktif' : 'Nonaktif' }}</span>
    </div>

    @if($user->two_factor_enabled)
      <form method="post" action="{{ route('account.2fa.disable') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start">
        @csrf @method('DELETE')
        <div style="flex:1;min-width:220px"><input class="input" type="password" name="current_password" placeholder="Password untuk menonaktifkan 2FA" required>
          @error('current_password')<p class="err">{{ $message }}</p>@enderror</div>
        <button class="btn btn-danger">Nonaktifkan 2FA</button>
      </form>
    @elseif($pending)
      <ol style="font-size:14px;line-height:1.7;padding-left:18px;list-style:decimal">
        <li>Buka aplikasi autentikator → tambah akun → <b>masukkan kunci setelan</b> (manual) berikut:</li>
      </ol>
      <code style="display:block;padding:12px 14px;border-radius:10px;background:var(--surface2);border:1px solid var(--line);font-size:16px;letter-spacing:.12em;word-break:break-all;user-select:all">{{ trim(chunk_split($pending, 4, ' ')) }}</code>
      <details><summary class="hint" style="cursor:pointer">Tautan otpauth (untuk aplikasi yang mendukung impor)</summary><code style="font-size:12px;word-break:break-all;user-select:all">{{ $uri }}</code></details>
      <form method="post" action="{{ route('account.2fa.confirm') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start">
        @csrf
        <div style="width:200px"><input class="input" name="code" inputmode="numeric" maxlength="7" placeholder="Kode 6 digit" required autocomplete="one-time-code">@error('code')<p class="err">{{ $message }}</p>@enderror</div>
        <button class="btn btn-primary">Aktifkan</button>
      </form>
      <form method="post" action="{{ route('account.2fa.cancel') }}">@csrf<button class="btn btn-ghost btn-sm">Batal</button></form>
    @else
      <form method="post" action="{{ route('account.2fa.start') }}">@csrf<button class="btn btn-primary">Mulai aktifkan 2FA</button></form>
    @endif
  </div>
</div>
@endsection
