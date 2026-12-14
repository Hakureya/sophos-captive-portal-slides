@extends('layout')
@section('title','Akun Saya')
@section('content')
<div class="page-head"><div><h1 class="h1">Akun Saya</h1><p class="sub">Kelola profil dan keamanan akun Anda.</p></div></div>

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

</div>
@endsection
