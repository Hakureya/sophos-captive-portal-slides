@extends('layout')
@section('title','Lokasi')
@section('content')
<div class="page-head">
  <div><h1 class="h1">Lokasi</h1><p class="sub">Tampilkan slide berbeda per SSID/cabang. Slide tanpa lokasi tampil di semua lokasi.</p></div>
  <a href="{{ route('sites.create') }}" class="btn btn-primary">@include('partials.icon',['n'=>'plus']) Tambah lokasi</a>
</div>
@if($sites->isEmpty())
  <div class="card empty">Belum ada lokasi. Semua slide tampil di semua portal.</div>
@else
<div class="card" style="overflow-x:auto">
  <table class="tbl">
    <thead><tr><th>Nama</th><th>Kode (slug)</th><th style="text-align:right">Slide</th><th style="text-align:right">Aksi</th></tr></thead>
    <tbody>
    @foreach($sites as $s)
      <tr>
        <td style="font-weight:600">{{ $s->name }}</td>
        <td><code>{{ $s->slug }}</code></td>
        <td style="text-align:right">{{ $s->slides_count }}</td>
        <td style="text-align:right;white-space:nowrap">
          <a href="{{ route('portal.show',['site'=>$s->slug]) }}" class="btn btn-ghost btn-sm">@include('partials.icon',['n'=>'eye','class'=>'!w-4 !h-4']) Kode</a>
          <a href="{{ route('sites.edit',$s) }}" class="btn btn-ghost btn-sm">@include('partials.icon',['n'=>'edit','class'=>'!w-4 !h-4']) Edit</a>
          <form method="post" action="{{ route('sites.destroy',$s) }}" style="display:inline" onsubmit="return confirm('Hapus lokasi ini? Slide-nya akan tampil di semua lokasi.')">@csrf @method('DELETE')
            <button class="btn btn-danger btn-sm">@include('partials.icon',['n'=>'trash','class'=>'!w-4 !h-4'])</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endif
@endsection
