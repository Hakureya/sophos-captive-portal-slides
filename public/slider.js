/* Slider WiFi — dipasang di Custom HTML Sophos. Semua gaya ditulis inline (tanpa <style>).
   <div id="wifi-slider"></div>
   <script src="https://DOMAIN/slider.js" data-target="wifi-slider" data-ratio="auto" data-controls="below" data-fit="contain"></script>
   data-ratio    : "16/9", "4/3", ... atau "auto" (ikut rasio gambar pertama)
   data-controls : "below" = kontrol di bar bawah gambar (tidak menutupi gambar); default = di atas gambar
   data-fit      : "contain" = gambar selalu utuh (tidak terpotong); default mengikuti pengaturan dashboard
   data-reserve  : (atribut pada div target) tinggi gambar maks = tinggi layar dikurangi N px
   Event         : div target memancarkan "wifislider" {detail:{count}} setelah data siap (count 0 = tidak ada slide) */
(function () {
  var me = document.currentScript;
  if (!me) return;
  var origin = new URL(me.src).origin;
  var API = origin + '/api/v1/slides';
  var VIEW = origin + '/api/v1/slides/';
  var CK = 'ws_cache';
  var box = document.getElementById(me.getAttribute('data-target') || 'wifi-slider');
  if (!box) return;

  var ratio = me.getAttribute('data-ratio') || '16/9';
  var below = me.getAttribute('data-controls') === 'below';
  var fitAttr = me.getAttribute('data-fit');
  var autoRatio = ratio === 'auto';
  var cssRatio = (autoRatio ? '16/9' : ratio).replace('/', ' / ');

  box.style.cssText += ';position:relative;overflow:hidden;width:100%;touch-action:pan-y;-webkit-user-select:none;user-select:none;' +
    (below ? 'display:flex;flex-direction:column' : 'aspect-ratio:' + cssRatio);

  // Ikon (gaya inline pada svg)
  var SV = '<svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:#fff;pointer-events:none">';
  var I = {
    prev: SV + '<path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg>',
    next: SV + '<path d="M8.6 5.4 10 4l8 8-8 8-1.4-1.4 6.6-6.6z"/></svg>',
    pause: SV + '<path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>',
    play: SV + '<path d="M7 4v16l13-8z"/></svg>'
  };

  // Gaya inline
  var BG = below ? 'rgba(255,255,255,.14)' : 'rgba(15,23,42,.45)';
  var BG_H = below ? 'rgba(255,255,255,.28)' : 'rgba(15,23,42,.75)';
  var S_BTN = 'border:0;cursor:pointer;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;padding:0;flex:none;transition:background .2s;-webkit-tap-highlight-color:transparent;' +
    'z-index:10;width:' + (below ? 32 : 36) + 'px;height:' + (below ? 32 : 36) + 'px;background:' + BG + ';' + (below ? 'position:static;margin:0;' : 'position:absolute;');
  var S_POS = {
    prev: 'left:10px;top:50%;margin-top:-18px;',
    next: 'right:10px;top:50%;margin-top:-18px;',
    pause: 'right:10px;top:10px;'
  };
  var S_DOTS = below
    ? 'display:flex;flex:1;flex-wrap:wrap;justify-content:center;gap:7px;position:static;'
    : 'position:absolute;z-index:10;left:0;right:0;bottom:10px;display:flex;justify-content:center;gap:7px;';
  var S_DOT = 'height:8px;padding:0;border:0;border-radius:99px;cursor:pointer;transition:all .25s;';
  var S_BAR = 'display:flex;align-items:center;gap:8px;padding:5px 8px;background:#0f172a;';

  var cfg = {}, all = [], bad = {}, rt = null, slides = [], els = [], dots = [], cur = -1, timer = null, sig = '', paused = false, pauseBtn = null, stage = null, ready = false, counted = {}, memDev = '';

  // Batas tinggi gambar: data-reserve="N" pada div target => tinggi maks = 100% layar dikurangi N px
  function applyReserve() {
    var r = parseInt(box.getAttribute('data-reserve'), 10);
    if (!stage || !below || !r) return;
    stage.style.maxHeight = 'calc(100vh - ' + r + 'px)';
    stage.style.maxHeight = 'calc(100dvh - ' + r + 'px)'; // diabaikan browser lama yang belum mendukung dvh
    stage.style.minHeight = '160px';
  }
  window.addEventListener('resize', applyReserve);

  function mk(tag, cls, html, css) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (html) e.innerHTML = html;
    if (css) e.style.cssText = css;
    if (tag === 'button') e.type = 'button';
    return e;
  }

  function btn(kind, icon, label, onclick) {
    var b = mk('button', 'ws-btn ws-' + kind, icon, S_BTN + (below ? '' : S_POS[kind]));
    b.setAttribute('aria-label', label);
    b.onclick = onclick;
    b.addEventListener('mouseenter', function () { b.style.background = BG_H; });
    b.addEventListener('mouseleave', function () { b.style.background = BG; });
    return b;
  }

  function rand() {
    var a = new Uint8Array(16), i;
    try { crypto.getRandomValues(a); } catch (e) { for (i = 0; i < 16; i++) a[i] = Math.floor(Math.random() * 256); }
    return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
  }
  function device() { // ID acak anonim untuk menghitung perangkat unik
    try {
      var v = localStorage.getItem('ws_dev');
      if (v && /^[A-Za-z0-9]{16,64}$/.test(v)) return v;
      v = rand(); localStorage.setItem('ws_dev', v); return v;
    } catch (e) { return memDev || (memDev = rand()); }
  }

  // Satu tayangan per slide per kunjungan (geser/ulang putar tidak dihitung ganda)
  function track(s) {
    if (document.hidden || !box.offsetParent || counted[s.id]) return;
    counted[s.id] = 1;
    try {
      fetch(VIEW + s.id + '/view', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ d: device() }), keepalive: true });
    } catch (e) {}
  }

  function schedule() {
    clearTimeout(timer);
    if (paused || els.length < 2) return;
    timer = setTimeout(function () { step(1); }, (slides[cur].duration || 5) * 1000);
  }

  function step(dir) { go((cur + dir + els.length) % els.length, dir); }
  function jump(i) { if (i !== cur) go(i, i > cur ? 1 : -1); }

  function togglePause() {
    paused = !paused;
    pauseBtn.innerHTML = paused ? I.play : I.pause;
    pauseBtn.setAttribute('aria-label', paused ? 'Putar' : 'Jeda');
    if (paused) clearTimeout(timer); else schedule();
  }

  function paintDots(n) {
    dots.forEach(function (d, j) {
      var on = j === n;
      d.className = 'ws-dot' + (on ? ' on' : '');
      d.style.width = on ? '22px' : '8px';
      d.style.background = on ? '#fff' : 'rgba(255,255,255,.55)';
    });
  }

  function controls() {
    if (slides.length < 2) return;
    var p = btn('prev', I.prev, 'Sebelumnya', function () { step(-1); });
    var n = btn('next', I.next, 'Berikutnya', function () { step(1); });
    pauseBtn = btn('pause', paused ? I.play : I.pause, paused ? 'Putar' : 'Jeda', togglePause);
    var dbox = mk('div', 'ws-dots', '', S_DOTS);
    slides.forEach(function (s, i) {
      var d = mk('button', 'ws-dot', '', S_DOT + 'width:8px;background:rgba(255,255,255,.55);');
      d.setAttribute('aria-label', 'Slide ' + (i + 1));
      d.onclick = function () { jump(i); };
      dbox.appendChild(d); dots.push(d);
    });
    if (below) {
      var bar = mk('div', 'ws-bar', '', S_BAR);
      bar.appendChild(p); bar.appendChild(dbox); bar.appendChild(pauseBtn); bar.appendChild(n);
      box.appendChild(bar);
    } else {
      box.appendChild(p); box.appendChild(n); box.appendChild(pauseBtn); box.appendChild(dbox);
    }
  }

  function build() {
    clearTimeout(timer);
    box.innerHTML = '';
    els = []; dots = []; cur = -1;
    box.style.display = slides.length ? (below ? 'flex' : '') : 'none';
    var bg = cfg.bg_color || '#000';
    box.style.background = bg;

    stage = mk('div', 'ws-stage');
    stage.style.cssText = below
      ? 'position:relative;width:100%;overflow:hidden;aspect-ratio:' + cssRatio
      : 'position:absolute;left:0;top:0;right:0;bottom:0;overflow:hidden';
    stage.style.background = bg;
    box.appendChild(stage);
    applyReserve();

    var fit = fitAttr || cfg.image_fit || 'cover';
    slides.forEach(function (s, i) {
      var d = document.createElement('div');
      d.style.cssText = 'position:absolute;left:0;top:0;right:0;bottom:0;opacity:0;will-change:opacity,transform';
      var img = document.createElement('img');
      img.alt = ''; img.draggable = false;          // alt kosong: gambar dekoratif, tidak ada teks pengganti
      img.style.cssText = 'width:100%;height:100%;display:block;object-fit:' + fit + ';-webkit-user-drag:none';
      img.onload = function () {
        if (autoRatio && i === 0 && img.naturalWidth && img.naturalHeight) stage.style.aspectRatio = img.naturalWidth + ' / ' + img.naturalHeight;
      };
      img.onerror = function () {                   // gambar gagal: buang slide ini (tanpa ikon rusak / teks pengganti)
        bad[s.image] = 1;
        if (window.console) console.warn('[slider] gambar gagal dimuat:', s.image);
        clearTimeout(rt);
        rt = setTimeout(function () { refilter(); build(); announce(); }, 80);
      };
      img.src = s.image;
      d.appendChild(img); stage.appendChild(d); els.push(d);
    });
    controls();
    if (els.length) go(0, 1);
  }

  function go(n, dir) {
    clearTimeout(timer);
    dir = dir || 1;
    var type = cfg.transition || 'fade', sp = cfg.transition_speed || 700;
    var prev = els[cur], next = els[n], tr = 'opacity ' + sp + 'ms ease, transform ' + sp + 'ms ease';
    if (prev && prev !== next) {
      prev.style.zIndex = 1;
      if (type === 'none') prev.style.opacity = 0;
      else {
        prev.style.transition = tr;
        if (type === 'slide') prev.style.transform = dir > 0 ? 'translateX(-100%)' : 'translateX(100%)';
        else prev.style.opacity = 0;
      }
    }
    cur = n;
    next.style.transition = 'none';
    next.style.zIndex = 2;
    next.style.opacity = (type === 'slide' || type === 'none') ? 1 : 0;
    next.style.transform = type === 'slide' ? (dir > 0 ? 'translateX(100%)' : 'translateX(-100%)') : type === 'zoom' ? 'scale(1.08)' : 'none';
    void next.offsetWidth;
    next.style.transition = type === 'none' ? 'none' : tr;
    next.style.opacity = 1;
    next.style.transform = 'none';
    paintDots(n);
    track(slides[n]);
    schedule();
  }

  // Geser (swipe) dengan jari / mouse
  var x0 = null, y0 = 0;
  box.addEventListener('pointerdown', function (e) {
    if (e.target.closest && e.target.closest('.ws-btn,.ws-dot')) return;
    x0 = e.clientX; y0 = e.clientY;
  });
  box.addEventListener('pointerup', function (e) {
    if (x0 === null) return;
    var dx = e.clientX - x0, dy = e.clientY - y0; x0 = null;
    if (els.length > 1 && Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) step(dx < 0 ? 1 : -1);
  });
  box.addEventListener('pointercancel', function () { x0 = null; });

  function announce() {
    ready = true;
    try { box.dispatchEvent(new CustomEvent('wifislider', { detail: { count: slides.length } })); } catch (e) {}
  }

  function apply(j) {
    var str = JSON.stringify(j);
    if (str !== sig) { sig = str; cfg = j.settings || {}; all = j.slides || []; bad = {}; refilter(); build(); }
    if (!all.length && window.console) console.warn('[slider] API tidak mengirim slide (tidak ada slide yang sedang tayang)');
    announce();
  }

  function refilter() { slides = all.filter(function (s) { return !bad[s.image]; }); }

  function load() {
    var ctl = window.AbortController ? new AbortController() : null;
    var to = setTimeout(function () { if (ctl) ctl.abort(); }, 8000);
    fetch(API, { cache: 'no-cache', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
      .then(function (j) {
        clearTimeout(to);
        try { localStorage.setItem(CK, JSON.stringify(j)); } catch (e) {}
        apply(j);
      })
      .catch(function () {
        clearTimeout(to);
        if (window.console) console.warn('[slider] API tidak bisa diakses:', API);
        if (ready) return;                       // sudah tampil: biarkan tampilan yang ada
        var c = null; try { c = JSON.parse(localStorage.getItem(CK)); } catch (e) {}
        apply(c && c.slides ? c : { settings: {}, slides: [] }); // server mati: pakai salinan terakhir bila ada
      });
  }

  load();
  setInterval(load, 5 * 60 * 1000); // cek perubahan tiap 5 menit
})();
