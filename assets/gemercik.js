/* assets/gemercik.js - percikan warna-warni di titik klik, di mana saja pada halaman (khusus klik mouse di laptop/PC)
   - Warna dibaca dari variabel CSS --gemercik-1 s.d. --gemercik-4, jadi ikut mode terang/gelap.
   - Satu kanvas transparan di atas halaman (pointer-events: none), tidak menghalangi klik.
   - Hanya menggambar saat ada partikel; diam total saat tidak ada klik.
   - "Kurangi gerakan" aktif: hanya cincin kecil yang memudar.
*/
(function () {
  'use strict';
  if (!window.requestAnimationFrame || !document.createElement('canvas').getContext) return;

  var hemat = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var MAKS = 260;
  var kanvas, ctx, dpr = 1, partikel = [], cincin = [], jalan = false;

  function buatKanvas() {
    kanvas = document.createElement('canvas');
    kanvas.className = 'kanvas-gemercik';
    kanvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(kanvas);
    ctx = kanvas.getContext('2d');
    ukur();
    window.addEventListener('resize', ukur);
  }

  function ukur() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    kanvas.width = Math.round(innerWidth * dpr);
    kanvas.height = Math.round(innerHeight * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function warna() {
    var gaya = getComputedStyle(document.documentElement);
    var w = [];
    for (var i = 1; i <= 4; i++) {
      var v = gaya.getPropertyValue('--gemercik-' + i).trim();
      if (v) w.push(v);
    }
    return w.length ? w : ['#FF8A3D', '#3DD6C6', '#FFD166', '#FF7A6B'];
  }

  function acak(a, b) { return a + Math.random() * (b - a); }

  function percik(x, y, besar) {
    var w = warna();
    cincin.push({ x: x, y: y, r: 4, umur: 0, lama: hemat ? 420 : 520, w: w[0] });
    if (!hemat) {
      cincin.push({ x: x, y: y, r: 2, umur: -70, lama: 520, w: w[1] });
      var n = besar ? 26 : 18;
      for (var i = 0; i < n; i++) {
        var sudut = (Math.PI * 2 * i) / n + acak(-.25, .25);
        var laju = acak(2.2, besar ? 7.5 : 6);
        var jenis = Math.random();
        partikel.push({
          x: x, y: y,
          vx: Math.cos(sudut) * laju, vy: Math.sin(sudut) * laju - acak(.5, 1.8),
          r: jenis < .35 ? acak(3.5, 6) : acak(1.8, 3.4),
          bentuk: jenis < .35 ? 'bintang' : (jenis < .65 ? 'kertas' : 'titik'),
          putar: acak(0, Math.PI), laju_putar: acak(-.25, .25),
          w: w[i % w.length],
          umur: 0, lama: acak(520, 900)
        });
      }
      if (partikel.length > MAKS) partikel.splice(0, partikel.length - MAKS);
    }
    if (!jalan) { jalan = true; terakhir = performance.now(); requestAnimationFrame(gambar); }
  }

  function bintang(r) {                       // kilau empat sudut
    ctx.beginPath();
    ctx.moveTo(0, -r);
    ctx.quadraticCurveTo(r * .18, -r * .18, r, 0);
    ctx.quadraticCurveTo(r * .18, r * .18, 0, r);
    ctx.quadraticCurveTo(-r * .18, r * .18, -r, 0);
    ctx.quadraticCurveTo(-r * .18, -r * .18, 0, -r);
    ctx.fill();
  }

  var terakhir = 0;
  function gambar(t) {
    var dt = Math.min((t - terakhir) / 16.67, 3);   // 1 = satu frame 60 fps
    terakhir = t;
    ctx.clearRect(0, 0, innerWidth, innerHeight);

    for (var i = cincin.length - 1; i >= 0; i--) {
      var c = cincin[i];
      c.umur += dt * 16.67;
      if (c.umur < 0) continue;
      var p = c.umur / c.lama;
      if (p >= 1) { cincin.splice(i, 1); continue; }
      var e = 1 - Math.pow(1 - p, 3);
      ctx.globalAlpha = (1 - p) * .9;
      ctx.strokeStyle = c.w;
      ctx.lineWidth = 2.2 * (1 - p) + .4;
      ctx.beginPath();
      ctx.arc(c.x, c.y, c.r + e * (hemat ? 16 : 30), 0, Math.PI * 2);
      ctx.stroke();
    }

    for (var j = partikel.length - 1; j >= 0; j--) {
      var k = partikel[j];
      k.umur += dt * 16.67;
      var q = k.umur / k.lama;
      if (q >= 1) { partikel.splice(j, 1); continue; }
      k.vx *= Math.pow(.92, dt);
      k.vy = k.vy * Math.pow(.92, dt) + .16 * dt;   // gravitasi ringan
      k.x += k.vx * dt;
      k.y += k.vy * dt;
      k.putar += k.laju_putar * dt;

      ctx.globalAlpha = q < .7 ? 1 : (1 - q) / .3;
      ctx.fillStyle = k.w;
      ctx.save();
      ctx.translate(k.x, k.y);
      ctx.rotate(k.putar);
      var s = k.r * (1 - q * .45);
      if (k.bentuk === 'bintang') bintang(s * 1.6);
      else if (k.bentuk === 'kertas') ctx.fillRect(-s, -s * .45, s * 2, s * .9);
      else { ctx.beginPath(); ctx.arc(0, 0, s * .8, 0, Math.PI * 2); ctx.fill(); }
      ctx.restore();
    }
    ctx.globalAlpha = 1;

    if (partikel.length || cincin.length) requestAnimationFrame(gambar);
    else { jalan = false; ctx.clearRect(0, 0, innerWidth, innerHeight); }
  }

  function mulai() {
    // Hanya untuk perangkat dengan mouse/touchpad (laptop, PC). Di HP & tablet (layar sentuh saja)
    // efek ini dimatikan total: tidak ada kanvas, tidak ada percikan saat mengetuk atau menggulir.
    var adaMouse = window.matchMedia && window.matchMedia('(any-pointer: fine)').matches;
    if (!adaMouse) return;
    buatKanvas();
    document.addEventListener('pointerdown', function (e) {
      if (e.pointerType && e.pointerType !== 'mouse') return;   // laptop layar sentuh: ketukan jari juga tanpa percikan
      if (e.button !== undefined && e.button !== 0) return;     // hanya klik kiri
      var besar = !!(e.target.closest && e.target.closest('button, .tombol, .chip, .nav a, .opsi'));
      percik(e.clientX, e.clientY, besar);
    }, { passive: true });
    // keyboard: Enter/Spasi pada tombol juga memercik dari tengah tombol
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var el = document.activeElement;
      if (!el || !el.matches || !el.matches('button, a[href], .opsi input')) return;
      var r = el.getBoundingClientRect();
      if (r.width) percik(r.left + r.width / 2, r.top + r.height / 2, true);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai);
  else mulai();
})();
