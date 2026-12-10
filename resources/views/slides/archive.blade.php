@extends('layout')
@section('title','Arsip slide')
@section('content')
<div class="page-head">
  <div><h1 class="h1">Arsip slide</h1><p class="sub">Slide yang diarsipkan tidak tampil di portal, tetapi statistiknya tetap tersimpan.</p></div>
  <a href="{{ route('slides.index') }}" class="btn btn-ghost">← Kembali ke slide</a>
</div>
@if($slides->isEmpty())
  <div class="card empty">Arsip kosong.</div>
@else
<div class="card" style="overflow-x:auto">
  <table class="tbl">
    <thead><tr><th>Slide</th><th>Diarsipkan</th><th style="text-align:right">Total tayangan</th><th style="text-align:right">Aksi</th></tr></thead>
    <tbody>
    @foreach($slides as $s)
      <tr>
        <td><div style="display:flex;align-items:center;gap:12px"><div class="thumb" style="width:72px;border-radius:8px;flex:none"><img src="{{ $s->thumb_url }}" alt=""></div><span style="font-weight:550">{{ $s->title }}</span></div></td>
        <td style="color:var(--muted)">{{ $s->deleted_at?->format('d M Y H:i') }}</td>
        <td style="text-align:right">{{ number_format($s->total_views ?? 0) }}</td>
        <td style="text-align:right;white-space:nowrap">
          <form method="post" action="{{ route('slides.restore',$s->id) }}" style="display:inline">@csrf<button class="btn btn-ghost btn-sm">@include('partials.icon',['n'=>'restore','class'=>'!w-4 !h-4']) Pulihkan</button></form>
          <form method="post" action="{{ route('slides.force',$s->id) }}" style="display:inline" onsubmit="return confirm('Hapus PERMANEN slide ini beserta statistiknya?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" title="Hapus permanen">@include('partials.icon',['n'=>'trash','class'=>'!w-4 !h-4'])</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endif
@endsection
