<!doctype html>
<html lang="id"><head><title>Verifikasi 2 Langkah · Slide WiFi</title>@include('partials.head')</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px">
  <form method="post" action="{{ route('2fa.verify') }}" class="card pad" style="width:100%;max-width:400px;padding:28px">
    @csrf
    <span class="ib ib-indigo" style="margin-bottom:14px">@include('partials.icon',['n'=>'shield','class'=>'!w-5 !h-5'])</span>
    <h1 class="h1" style="font-size:22px">Verifikasi 2 langkah</h1>
    <p class="sub" style="margin-bottom:20px">Masukkan 6 digit kode dari aplikasi autentikator Anda, atau salah satu kode pemulihan.</p>
    <input class="input" name="code" inputmode="text" autocomplete="one-time-code" autofocus required placeholder="123456" style="text-align:center;font-size:20px;letter-spacing:.2em;height:50px">
    @error('code')<p class="err">{{ $message }}</p>@enderror
    <button class="btn btn-primary" style="width:100%;height:44px;margin-top:16px">Verifikasi</button>
    <a href="{{ route('login') }}" class="sub" style="display:block;text-align:center;margin-top:14px;font-size:13px">← Kembali ke login</a>
  </form>
</div>
</body></html>
