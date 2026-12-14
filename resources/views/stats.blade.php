@extends('layout')
@section('title','Statistik')
@section('content')
<div class="page-head">
  <div><h1 class="h1">Statistik tayangan</h1><p class="sub">Tayangan = slide ditampilkan (sekali per slide per kunjungan). Perangkat unik dihitung dari ID acak di browser pengunjung.</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <div class="seg">@foreach([7,30,90] as $d)<a href="{{ route('stats',['days'=>$d]) }}" class="{{ $days==$d ? 'on' : '' }}">{{ $d }} hari</a>@endforeach</div>
    <a href="{{ route('stats.export',['days'=>$days]) }}" class="btn btn-ghost">@include('partials.icon',['n'=>'download']) Ekspor Excel</a>
  </div>
</div>

<div class="grid sm:grid-cols-2 gap-4 mb-4">
  <div class="card pad"><div class="sub" style="margin:0">Total tayangan ({{ $days }} hari)</div><div style="font-size:26px;font-weight:700">{{ number_format(array_sum($daily)) }}</div></div>
  <div class="card pad"><div class="sub" style="margin:0">Perangkat unik ({{ $days }} hari)</div><div style="font-size:26px;font-weight:700">{{ number_format($uniqRange) }}</div></div>
</div>

<div class="card pad mb-4" style="overflow-x:auto">
  <h2 class="h2">Tayangan harian</h2>
  @php $max = max(1, max($daily)); @endphp
  <div class="bars" style="min-width: {{ count($daily) * 26 }}px;gap:{{ count($daily) > 31 ? 2 : 8 }}px">
    @foreach($daily as $d => $v)
    <div class="bar-col" title="{{ $d }}: {{ $v }}">
      <div class="bar" style="height: {{ max(1, $v / $max * 100) }}%"></div>
      @if(count($daily) <= 31)<span class="bar-l">{{ \Carbon\Carbon::parse($d)->format('d') }}</span>@endif
    </div>
    @endforeach
  </div>
</div>

<div class="card pad mb-4" style="overflow-x:auto">
  <h2 class="h2">Jam tersibuk <span class="sub" style="font-weight:400">(akumulasi {{ $days }} hari terakhir)</span></h2>
  @php $hmax = max(1, max($hourly)); @endphp
  <div class="bars" style="min-width:520px;height:150px;gap:4px">
    @foreach($hourly as $h => $v)
    <div class="bar-col" title="Jam {{ sprintf('%02d',$h) }}:00 — {{ $v }} tayangan">
      <div class="bar" style="height: {{ max(1, $v / $hmax * 100) }}%"></div>
      <span class="bar-l">{{ sprintf('%02d',$h) }}</span>
    </div>
    @endforeach
  </div>
</div>

<div class="card" style="overflow-x:auto">
  <table class="tbl">
    <thead><tr><th>Slide</th><th>Status</th><th style="text-align:right">Tayangan</th><th style="text-align:right">Unik</th><th style="text-align:right">Total</th></tr></thead>
    <tbody>
    @forelse($slides as $s)
      <tr>
        <td><div style="display:flex;align-items:center;gap:12px"><div class="thumb" style="width:72px;border-radius:8px;flex:none"><img src="{{ $s->thumb_url }}" alt=""></div><span style="font-weight:550">{{ $s->title }}</span></div></td>
        <td>@if($s->trashed())<span class="badge b-gray">Diarsipkan</span>@else<span class="badge {{ $s->badge }}">{{ $s->status }}</span>@endif</td>
        <td style="text-align:right;font-weight:600">{{ number_format($s->range_views ?? 0) }}</td>
        <td style="text-align:right">{{ number_format($s->range_unique ?? 0) }}</td>
        <td style="text-align:right;color:var(--muted)">{{ number_format($s->total_views ?? 0) }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">Belum ada data.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<p class="hint" style="margin-top:10px">"Unik" per slide dihitung per perangkat; satu perangkat yang melihat beberapa slide dihitung sekali di kartu Perangkat unik di atas. Data perangkat unik disimpan 90 hari (jumlah tayangan disimpan selamanya).</p>
@endsection
