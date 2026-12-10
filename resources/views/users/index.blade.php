@extends('layout')
@section('title','Kelola Admin')
@section('content')
<div class="page-head">
  <div><h1 class="h1">Kelola Admin</h1><p class="sub">Akun yang dapat masuk ke dashboard. Admin: semua akses · Editor: kelola slide · Viewer: lihat saja.</p></div>
  <a href="{{ route('users.create') }}" class="btn btn-primary">@include('partials.icon',['n'=>'plus']) Tambah akun</a>
</div>
<div class="card" style="overflow-x:auto">
  <table class="tbl">
    <thead><tr><th>Akun</th><th>Peran</th><th>Email</th><th>2FA</th><th style="text-align:right">Aksi</th></tr></thead>
    <tbody>
    @foreach($users as $u)
      <tr>
        <td><div style="display:flex;align-items:center;gap:12px"><span class="avatar">{{ Str::upper(Str::substr($u->name,0,1)) }}</span>
          <span style="font-weight:600">{{ $u->name }}</span>@if($u->id === auth()->id())<span class="badge b-blue">Anda</span>@endif</div></td>
        <td><span class="badge {{ ['admin'=>'b-blue','editor'=>'b-green','viewer'=>'b-gray'][$u->role] ?? 'b-gray' }}">{{ $u->role_label }}</span></td>
        <td style="color:var(--muted)">{{ $u->email }}</td>
        <td>{!! $u->two_factor_enabled ? '<span class="badge b-green">Aktif</span>' : '<span style="color:var(--muted)">—</span>' !!}</td>
        <td style="text-align:right;white-space:nowrap">
          <a href="{{ route('users.edit',$u) }}" class="btn btn-ghost btn-sm">@include('partials.icon',['n'=>'edit','class'=>'!w-4 !h-4']) Edit</a>
          @if($u->id !== auth()->id())
          <form method="post" action="{{ route('users.reset',$u) }}" style="display:inline" onsubmit="return confirm('Reset password {{ e($u->name) }}? Password sementara acak akan dibuat dan 2FA dimatikan.')">@csrf
            <button class="btn btn-ghost btn-sm" title="Reset password">@include('partials.icon',['n'=>'key','class'=>'!w-4 !h-4']) Reset</button></form>
          <form method="post" action="{{ route('users.destroy',$u) }}" style="display:inline" onsubmit="return confirm('Hapus akun {{ e($u->name) }}?')">@csrf @method('DELETE')
            <button class="btn btn-danger btn-sm" title="Hapus">@include('partials.icon',['n'=>'trash','class'=>'!w-4 !h-4'])</button></form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
