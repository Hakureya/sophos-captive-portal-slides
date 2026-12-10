<!doctype html>
<html lang="id"><head><title>Masuk · Slide WiFi</title>@include('partials.head')
<style>
.lg{min-height:100vh;display:grid;grid-template-columns:1.05fr 1fr}
.lg-art{position:relative;overflow:hidden;color:#fff;padding:48px;display:flex;flex-direction:column;justify-content:space-between;
  background:radial-gradient(700px 400px at 15% 0%,#6366f1 0%,transparent 60%),radial-gradient(600px 400px at 100% 100%,#06b6d4 0%,transparent 55%),#0b1020}
.lg-art::after{content:"";position:absolute;width:420px;height:420px;border-radius:50%;border:1px solid rgba(255,255,255,.12);right:-120px;top:30%;box-shadow:0 0 0 60px rgba(255,255,255,.03),0 0 0 120px rgba(255,255,255,.02)}
.lg-form{display:flex;align-items:center;justify-content:center;padding:32px;background:var(--bg)}
@media(max-width:860px){.lg{grid-template-columns:1fr}.lg-art{display:none}}
</style></head>
<body>
<div class="lg">
  <div class="lg-art">
    <div style="display:flex;align-items:center;gap:10px;font-weight:700;font-size:18px"><span class="logo">@include('partials.icon',['n'=>'layers'])</span> Slide WiFi</div>
    <div style="position:relative;z-index:1">
      <h2 style="font-size:34px;line-height:1.15;font-weight:700;letter-spacing:-.02em;max-width:420px">Kelola slide halaman login WiFi Anda.</h2>
      <p style="margin-top:14px;color:rgba(255,255,255,.7);max-width:400px;line-height:1.6">Unggah gambar, atur jadwal tayang dan urutan, lalu pantau jumlah tayangan — semua dari satu dashboard.</p>
    </div>
    <div style="font-size:12px;color:rgba(255,255,255,.5)">Captive portal · Sophos</div>
  </div>
  <div class="lg-form">
    <form method="post" action="{{ route('login') }}" class="card pad" style="width:100%;max-width:400px;padding:28px">
      @csrf
      <h1 class="h1" style="font-size:22px">Selamat datang kembali</h1>
      <p class="sub" style="margin-bottom:22px">Masuk untuk mengelola dashboard.</p>
      <div style="margin-bottom:16px">
        <label class="label">Email</label>
        <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email')<p class="err">{{ $message }}</p>@enderror
      </div>
      <div style="margin-bottom:16px">
        <label class="label">Password</label>
        <div style="position:relative">
          <input class="input" type="password" name="password" id="pw" required style="padding-right:64px">
          <button type="button" class="btn-sm" style="position:absolute;right:6px;top:5px;background:none;border:0;color:var(--muted);font-size:12px;font-weight:600;cursor:pointer" onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Tampil':'Sembunyi'">Tampil</button>
        </div>
      </div>
      <label class="switch" style="margin-bottom:20px;font-size:13px"><input type="checkbox" name="remember"><span class="track"></span> Ingat saya</label>
      <button class="btn btn-primary" style="width:100%;height:44px">Masuk</button>
    </form>
  </div>
</div>
</body></html>
