@extends('layout')
@section('title','Dashboard')
@section('content')
<div class="page-head">
  <div><h1 class="h1">Halo, {{ Str::before(auth()->user()->name, ' ') }} 👋</h1><p class="sub">Ringkasan slide dan tayangan di halaman login WiFi.</p></div>
  @if(auth()->user()->canEdit())<a href="{{ route('slides.create') }}" class="btn btn-primary">@include('partials.icon',['n'=>'plus']) Tambah slide</a>@endif
</div>

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  @foreach([
    ['Sedang tayang (dari '.$total.')',$live,'check','ib-green'],
    ['Tayangan hari ini',$viewsToday,'eye','ib-blue'],
    ['Perangkat unik hari ini',$uniqToday,'users','ib-indigo'],
    ['Tayangan 7 hari',$views7,'activity','ib-amber'],
  ] as [$l,$v,$i,$c])
  <div class="card pad" style="display:flex;gap:14px;align-items:center">
    <span class="ib {{ $c }}">@include('partials.icon',['n'=>$i,'class'=>'!w-5 !h-5'])</span>
    <div><div class="sub" style="margin:0;font-size:13px">{{ $l }}</div><div style="font-size:26px;font-weight:700;letter-spacing:-.02em;line-height:1.2">{{ number_format($v) }}</div></div>
  </div>
  @endforeach
</div>

<div class="grid lg:grid-cols-5 gap-4">
  <div class="card pad lg:col-span-3">
    <h2 class="h2">Tayangan 7 hari terakhir</h2>
    @php $max = max(1, max($daily)); @endphp
    <div class="bars">
      @foreach($daily as $d => $v)
      <div class="bar-col" title="{{ $d }}: {{ $v }} tayangan">
        <span class="bar-v">{{ $v }}</span>
        <div class="bar" style="height: {{ max(2, $v / $max * 100) }}%"></div>
        <span class="bar-l">{{ \Carbon\Carbon::parse($d)->format('d/m') }}</span>
      </div>
      @endforeach
    </div>
  </div>
  <div class="card pad lg:col-span-2">
    <h2 class="h2">Slide terpopuler</h2>
    @forelse($top as $s)
      <div style="display:flex;align-items:center;gap:12px;padding:9px 0;border-top:1px solid var(--line)" class="first:!border-0">
        <div class="thumb" style="width:76px;border-radius:8px;flex:none"><img src="{{ $s->thumb_url }}" alt=""></div>
        <div style="flex:1;min-width:0;font-size:14px;font-weight:550;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $s->title }}</div>
        <div style="font-weight:700;font-size:14px">{{ number_format($s->total_views ?? 0) }}</div>
      </div>
    @empty
      <div class="empty" style="padding:28px 0">Belum ada slide.@if(auth()->user()->canEdit())<br><a class="btn btn-ghost btn-sm" style="margin-top:12px" href="{{ route('slides.create') }}">Tambah slide</a>@endif</div>
    @endforelse
  </div>
</div>
@endsection
