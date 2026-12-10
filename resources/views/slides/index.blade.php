@extends('layout')
@section('title','Slide')
@section('content')
@php $can = auth()->user()->canEdit(); @endphp
<div class="page-head">
  <div><h1 class="h1">Slide</h1><p class="sub">{{ $can ? 'Seret kartu untuk mengatur urutan — tersimpan otomatis.' : 'Anda memiliki akses lihat saja.' }}</p></div>
  @if($can)
  <div style="display:flex;gap:8px">
    <a href="{{ route('slides.archive') }}" class="btn btn-ghost">@include('partials.icon',['n'=>'archive']) Arsip</a>
    <a href="{{ route('slides.create') }}" class="btn btn-primary">@include('partials.icon',['n'=>'plus']) Tambah slide</a>
  </div>
  @endif
</div>

@if($slides->isEmpty())
  <div class="card empty">@include('partials.icon',['n'=>'image','class'=>'!w-10 !h-10 mx-auto mb-3']) Belum ada slide.</div>
@else
<div id="list" class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
@foreach($slides as $s)
  <div data-id="{{ $s->id }}" class="card" style="overflow:hidden">
    <div class="thumb" style="border-radius:0">
      <img src="{{ $s->thumb_url }}" alt="">
      @if($can)<span class="handle iconbtn" style="position:absolute;left:10px;top:10px;cursor:grab;background:rgba(15,23,42,.7);border-color:transparent;color:#fff;width:32px;height:32px" title="Seret">@include('partials.icon',['n'=>'grip'])</span>@endif
      <span class="badge {{ $s->badge }}" style="position:absolute;right:10px;top:10px;backdrop-filter:blur(6px)">{{ $s->status }}</span>
      <span class="no" title="Nomor urut" style="position:absolute;left:10px;bottom:10px;min-width:30px;height:30px;padding:0 9px;border-radius:99px;display:grid;place-items:center;background:rgba(15,23,42,.8);color:#fff;font-size:14px;font-weight:700;backdrop-filter:blur(6px)">{{ $loop->iteration }}</span>
    </div>
    <div style="padding:14px 16px">
      <div style="font-weight:650;font-size:15px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $s->title }}</div>
      <div class="sub" style="font-size:12.5px;margin-top:4px;line-height:1.6">
        {{ $s->start_date?->format('d M Y') ?? 'Sekarang' }} → {{ $s->end_date?->format('d M Y') ?? 'Tanpa batas' }}
        @if($s->start_time && $s->end_time)<br>@include('partials.icon',['n'=>'clock','class'=>'!w-3 !h-3 inline']) {{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}@endif
        @if($s->days)· {{ collect($s->day_list)->map(fn($d)=>\App\Models\Slide::DAYS[$d])->implode(', ') }}@endif<br>
        {{ $s->duration ? $s->duration.' dtk' : 'Durasi default' }} · {{ number_format($s->total_views ?? 0) }} tayangan
      </div>
      @if($can)
      <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap">
        <form method="post" action="{{ route('slides.toggle',$s) }}">@csrf @method('PATCH')
          <button class="btn btn-ghost btn-sm">{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        <a href="{{ route('slides.edit',$s) }}" class="btn btn-ghost btn-sm">@include('partials.icon',['n'=>'edit','class'=>'!w-4 !h-4']) Edit</a>
        <form method="post" action="{{ route('slides.destroy',$s) }}" onsubmit="return confirm('Pindahkan slide ini ke arsip?')" style="margin-left:auto">@csrf @method('DELETE')
          <button class="btn btn-danger btn-sm" title="Arsipkan">@include('partials.icon',['n'=>'archive','class'=>'!w-4 !h-4'])</button></form>
      </div>
      @endif
    </div>
  </div>
@endforeach
</div>
@if($can)
<script src="{{ asset('vendor/Sortable.min.js') }}"></script>
<script>
const list = document.getElementById('list');
Sortable.create(list, {
  handle: '.handle', animation: 180, ghostClass: 'opacity-40',
  onEnd() {
    [...list.children].forEach((el, i) => { el.querySelector('.no').textContent = i + 1; });
    fetch('{{ route('slides.reorder') }}', {
      method: 'POST',
      headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
      body: JSON.stringify({ids: [...list.children].map(e => +e.dataset.id)})
    });
  }
});
</script>
@endif
@endif
@endsection
