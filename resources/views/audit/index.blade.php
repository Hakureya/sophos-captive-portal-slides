@extends('layout')
@section('title','Riwayat Aktivitas')
@section('content')
<div class="page-head"><div><h1 class="h1">Riwayat aktivitas</h1><p class="sub">Siapa melakukan apa, dan kapan.</p></div></div>
<div class="card" style="overflow-x:auto">
  <table class="tbl">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>IP</th></tr></thead>
    <tbody>
    @forelse($logs as $l)
      <tr>
        <td style="white-space:nowrap;color:var(--muted)">{{ $l->created_at?->format('d M Y H:i') }}</td>
        <td>{{ $l->user_name ?? '—' }}</td>
        <td><span class="badge {{ Str::contains($l->action, ['gagal','hapus','nonaktif']) ? 'b-red' : 'b-blue' }}">{{ str_replace('_',' ',$l->action) }}</span></td>
        <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis">{{ $l->subject }} @if($l->detail)<span style="color:var(--muted)">· {{ $l->detail }}</span>@endif</td>
        <td style="color:var(--muted)">{{ $l->ip }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">Belum ada aktivitas.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div style="display:flex;gap:8px;margin-top:14px">
  @if($logs->previousPageUrl())<a class="btn btn-ghost btn-sm" href="{{ $logs->previousPageUrl() }}">← Lebih baru</a>@endif
  @if($logs->nextPageUrl())<a class="btn btn-ghost btn-sm" href="{{ $logs->nextPageUrl() }}">Lebih lama →</a>@endif
</div>
@endsection
