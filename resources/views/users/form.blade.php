@extends('layout')
@php $edit = $user->exists; @endphp
@section('title', $edit ? 'Edit akun' : 'Tambah akun')
@section('content')
<div class="page-head"><div><h1 class="h1">{{ $edit ? 'Edit akun' : 'Tambah akun' }}</h1><p class="sub">{{ $edit ? 'Kosongkan password jika tidak ingin mengubahnya.' : 'Pengguna baru diminta mengganti password saat login pertama.' }}</p></div></div>
<form method="post" action="{{ $edit ? route('users.update',$user) : route('users.store') }}" class="card pad" style="max-width:560px;display:grid;gap:16px">
  @csrf @if($edit) @method('PUT') @endif
  <div><label class="label">Nama</label><input class="input" name="name" value="{{ old('name',$user->name) }}" required maxlength="100">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
  <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email',$user->email) }}" required>@error('email')<p class="err">{{ $message }}</p>@enderror</div>
  <div>
    <label class="label">Peran</label>
    <select class="select" name="role">
      @foreach(\App\Models\User::ROLES as $k => $l)<option value="{{ $k }}" @selected(old('role',$user->role)===$k)>{{ $l }}</option>@endforeach
    </select>
    <p class="hint">Admin: semua akses · Editor: kelola slide &amp; lihat statistik · Viewer: hanya melihat.</p>
    @error('role')<p class="err">{{ $message }}</p>@enderror
  </div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="label">Password{{ $edit ? ' baru' : '' }}</label><input class="input" type="password" name="password" autocomplete="new-password" {{ $edit ? '' : 'required' }}>@error('password')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Ulangi password</label><input class="input" type="password" name="password_confirmation" autocomplete="new-password" {{ $edit ? '' : 'required' }}></div>
  </div>
  <p class="hint" style="margin:0">Minimal 8 karakter.</p>
  <div style="display:flex;gap:10px"><button class="btn btn-primary">Simpan</button><a href="{{ route('users.index') }}" class="btn btn-ghost">Batal</a></div>
</form>
@endsection
