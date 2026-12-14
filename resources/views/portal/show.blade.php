@extends('layout')
@section('title','Pratinjau & Kode Portal')
@section('content')
<div class="page-head">
  <div><h1 class="h1">Pratinjau &amp; kode portal</h1><p class="sub">Lihat tampilan portal sebenarnya, lalu salin kode Custom HTML ke Sophos. Alamat server sudah terisi otomatis dari <code>APP_URL</code>.</p></div>
</div>

<div class="card pad mb-4">
  <h2 class="h2">Diagnosa: kenapa slide tidak tampil?</h2>
  <div>
    @foreach($checks as $c)
      <div style="display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-top:1px solid var(--line)" class="first:!border-0">
        <span class="badge {{ $c['ok'] ? 'b-green' : 'b-red' }}" style="flex:none">{{ $c['ok'] ? 'OK' : 'Periksa' }}</span>
        <div style="min-width:0"><div style="font-size:14px;font-weight:550">{{ $c['label'] }}</div>
          @if($c['detail'])<div class="hint" style="margin:2px 0 0;word-break:break-all">{{ $c['detail'] }}</div>@endif</div>
      </div>
    @endforeach
  </div>
</div>

<div class="card pad mb-4">
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center">
    <div class="seg" id="dev"><a href="#" data-d="phone" class="on">HP</a><a href="#" data-d="desktop">Desktop</a></div>
    <div class="seg" id="stp"><a href="#" data-s="1" class="on">Langkah 1: Slide</a><a href="#" data-s="2">Langkah 2: Login</a></div>
    <span class="hint" style="margin:0">Form login di pratinjau adalah contoh; yang asli dibuat Sophos.</span>
  </div>
  <div id="stage" style="display:flex;justify-content:center;background:var(--surface2);border:1px solid var(--line);border-radius:14px;padding:16px;overflow:hidden">
    <div id="wrap" style="position:relative"><iframe id="fr" title="Pratinjau portal" style="border:0;background:#fff;border-radius:12px;transform-origin:top left;display:block"></iframe></div>
  </div>
</div>

<div class="card pad">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px">
    <h2 class="h2" style="margin:0">Kode Custom HTML Sophos</h2>
    <div style="display:flex;gap:8px">
      <button class="btn btn-ghost btn-sm" id="copy" type="button">@include('partials.icon',['n'=>'copy','class'=>'!w-4 !h-4']) Salin</button>
      <a class="btn btn-ghost btn-sm" href="{{ route('portal.download') }}">@include('partials.icon',['n'=>'download','class'=>'!w-4 !h-4']) Unduh .html</a>
    </div>
  </div>
  <textarea id="code" readonly class="input" style="height:280px;padding:12px;font-family:ui-monospace,monospace;font-size:12px;line-height:1.5;white-space:pre">{{ $code }}</textarea>
  <p class="hint">Syarat: server ini harus HTTPS bila halaman login Sophos HTTPS, dan domain/IP-nya diizinkan untuk klien yang belum login (walled garden / firewall rule hotspot).</p>
</div>

<script>
(function(){
  var fr=document.getElementById('fr'), wrap=document.getElementById('wrap'), stage=document.getElementById('stage');
  var dev='phone', stp='1';
  function render(){
    var w=dev==='phone'?390:1280, h=dev==='phone'?760:720;
    var avail=stage.clientWidth-32, k=Math.min(1,avail/w);
    fr.style.width=w+'px'; fr.style.height=h+'px'; fr.style.transform='scale('+k+')';
    wrap.style.width=(w*k)+'px'; wrap.style.height=(h*k)+'px';
    var q='?step='+stp;
    var src='{{ route('portal.frame') }}'+q; if(fr.getAttribute('src')!==src) fr.setAttribute('src',src);
  }
  function seg(id,key,fn){ document.querySelectorAll('#'+id+' a').forEach(function(a){ a.onclick=function(e){ e.preventDefault();
    document.querySelectorAll('#'+id+' a').forEach(function(x){x.className='';}); a.className='on'; fn(a.getAttribute(key)); render(); }; }); }
  seg('dev','data-d',function(v){dev=v}); seg('stp','data-s',function(v){stp=v});
  window.addEventListener('resize',render); render();
  document.getElementById('copy').onclick=function(){ var t=document.getElementById('code'); t.select();
    (navigator.clipboard?navigator.clipboard.writeText(t.value):Promise.reject()).catch(function(){document.execCommand('copy')}); this.textContent='Tersalin ✓'; };
})();
</script>
@endsection
