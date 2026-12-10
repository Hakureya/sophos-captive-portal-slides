<!doctype html>
<html lang="id">
<head>
<title>@yield('title', 'Dashboard') · Slide WiFi</title>
@include('partials.head')
</head>
<body>
@php
  $u = auth()->user();
  $nav = [
    'Menu' => [['dashboard','Dashboard','home','dashboard*',null],['slides.index','Slide','image','slides*',null],['stats','Statistik','chart','stats*',null]],
    'Pengaturan' => [
      ['settings.edit','Pengaturan','gear','settings*','admin'],
      ['portal.show','Pratinjau & Kode','eye','portal*','admin'],['account.edit','Akun Saya','user','account*',null],
      ['users.index','Kelola Admin','users','users*','admin'],['audit.index','Riwayat Aktivitas','activity','audit*','admin'],
    ],
  ];
@endphp
<div class="shell">
  <aside class="side">
    <div class="brandmark"><span class="logo">@include('partials.icon',['n'=>'layers'])</span> Slide WiFi</div>
    <nav class="nav" style="overflow-y:auto">
      @foreach($nav as $title => $items)
        <div class="nav-title">{{ $title }}</div>
        @foreach($items as [$route,$label,$icon,$pattern,$only])
          @if($only === null || $u->role === $only)
            <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'on' : '' }}">@include('partials.icon',['n'=>$icon]) {{ $label }}</a>
          @endif
        @endforeach
      @endforeach
    </nav>
    <div class="usercard">
      <span class="avatar">{{ Str::upper(Str::substr($u->name, 0, 1)) }}</span>
      <div style="min-width:0"><div class="nm">{{ $u->name }}</div><div class="em">{{ $u->role_label }}</div></div>
      <form method="post" action="{{ route('logout') }}" style="margin-left:auto">@csrf
        <button title="Keluar" class="iconbtn" style="background:transparent;border-color:rgba(255,255,255,.12);color:#94a3b8">@include('partials.icon',['n'=>'logout'])</button>
      </form>
    </div>
  </aside>
  <div class="overlay" onclick="document.body.classList.remove('nav-open')"></div>

  <div class="main">
    <header class="topbar">
      <button class="iconbtn menu-btn" onclick="document.body.classList.add('nav-open')" aria-label="Menu">@include('partials.icon',['n'=>'menu'])</button>
      <div style="font-weight:650;font-size:15px">@yield('title', 'Dashboard')</div>
      <div style="margin-left:auto;display:flex;gap:8px;align-items:center">
        <a href="{{ url('api/v1/slides') }}" target="_blank" class="btn btn-ghost btn-sm" title="Lihat respons API">@include('partials.icon',['n'=>'ext','class'=>'!w-4 !h-4']) API</a>
        <button class="iconbtn" aria-label="Ganti tema" onclick="var d=document.documentElement.classList.toggle('dark');try{localStorage.setItem('theme',d?'dark':'light')}catch(e){}">
          <span class="dark-show">@include('partials.icon',['n'=>'sun'])</span><span class="light-show">@include('partials.icon',['n'=>'moon'])</span>
        </button>
      </div>
    </header>
    <main class="content">
      @if(session('ok'))<div class="alert alert-ok">@include('partials.icon',['n'=>'check']) <span style="word-break:break-word">{{ session('ok') }}</span></div>@endif
      @if(session('err'))<div class="alert alert-err">{{ session('err') }}</div>@endif
      @if($errors->any())<div class="alert alert-err">Periksa kembali isian Anda — ada data yang belum sesuai.</div>@endif
      @yield('content')
    </main>
  </div>
</div>
<style>.dark-show{display:none}html.dark .dark-show{display:inline-flex}html.dark .light-show{display:none}</style>
</body>
</html>
