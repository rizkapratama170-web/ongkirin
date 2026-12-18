/* assets/animasi.js - gerak tampilan Ongkirin! (tanpa library, tanpa GSAP)
   1. Topbar menyusut jadi kapsul saat halaman digulir
   2. Kapsul menu (.navpill) yang meluncur ke menu aktif
   3. Perpindahan halaman: View Transitions bawaan browser, atau animasi cadangan (Firefox)
   4. Elemen muncul bertahap saat digulir ke bawah
   5. Angka statistik & harga "menghitung naik"
   6. Jalur kiriman bergerak di latar + sorotan kursor di kartu + paralaks halus
   Semua ini hanya hiasan: tanpa JavaScript, halaman tetap utuh dan bisa dipakai.
*/
(function () {
  'use strict';

  var html = document.documentElement;
  var hemat = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var adaVT = 'onpagereveal' in window;          // View Transitions antar halaman didukung?
  var KUNCI_PIL = 'ongkirin-pil';

  if (!adaVT && !hemat) html.classList.add('tanpa-vt');

  function siap(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  /* ---------- 1. topbar kapsul ---------- */
  function pasangTopbar() {
    // batas naik dan turun dibuat berbeda supaya kelas tidak bolak-balik saat berhenti di dekat batas,
    // dan pengecekan dibatasi satu kali per frame
    var aktif = false, tunggu = false;
    var cek = function () {
      tunggu = false;
      var y = window.scrollY;
      var baru = aktif ? y > 8 : y > 40;
      if (baru !== aktif) { aktif = baru; html.classList.toggle('tergulir', aktif); }
    };
    cek();
    window.addEventListener('scroll', function () {
      if (!tunggu) { tunggu = true; requestAnimationFrame(cek); }
    }, { passive: true });
  }

  /* ---------- 2. kapsul menu ---------- */
  var pil = null, daftar = null;

  function letakPil(target, tanpaAnim) {
    if (!pil || !target) return;
    var a = daftar.getBoundingClientRect();
    var b = target.getBoundingClientRect();
    if (tanpaAnim) pil.classList.add('tanpa-transisi');
    pil.style.width = b.width + 'px';
    pil.style.height = b.height + 'px';
    pil.style.transform = 'translate(' + (b.left - a.left - daftar.clientLeft) + 'px,' + (b.top - a.top - daftar.clientTop) + 'px)';
    if (tanpaAnim) { void pil.offsetWidth; pil.classList.remove('tanpa-transisi'); }
  }

  function pasangPil() {
    daftar = document.querySelector('.nav ul');
    var aktif = daftar && daftar.querySelector('a[aria-current="page"]');
    if (!aktif) return;                                   // halaman tanpa menu aktif (mis. pilih.php)

    pil = document.createElement('span');
    pil.className = 'navpill';
    pil.setAttribute('aria-hidden', 'true');
    daftar.insertBefore(pil, daftar.firstChild);
    html.classList.add('ada-pil');

    // Firefox: mulai dari posisi menu halaman sebelumnya, lalu meluncur ke menu ini
    var lama = null;
    if (!adaVT && !hemat) {
      try { lama = JSON.parse(sessionStorage.getItem(KUNCI_PIL) || 'null'); sessionStorage.removeItem(KUNCI_PIL); } catch (e) {}
    }
    if (lama && typeof lama.x === 'number') {
      pil.classList.add('tanpa-transisi');
      pil.style.width = lama.w + 'px';
      pil.style.height = lama.h + 'px';
      pil.style.transform = 'translate(' + lama.x + 'px,' + lama.y + 'px)';
      void pil.offsetWidth;
      pil.classList.remove('tanpa-transisi');
      requestAnimationFrame(function () { requestAnimationFrame(function () { letakPil(aktif, false); }); });
    } else {
      letakPil(aktif, true);
    }

    var ulang = function () { letakPil(aktif, true); };
    window.addEventListener('resize', ulang);
    // font web selesai dimuat bisa mengubah lebar menu: geser halus (jangan memotong luncuran awal)
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { setTimeout(function () { letakPil(aktif, false); }, 60); });
  }

  /* ---------- 3. perpindahan halaman (cadangan untuk browser tanpa View Transitions) ---------- */
  function tautanInternal(a, ev) {
    if (!a || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return false;
    if (a.target && a.target !== '_self') return false;
    if (a.hasAttribute('download')) return false;
    if ((a.getAttribute('href') || '').charAt(0) === '#') return false;              // tautan di halaman yang sama
    var url;
    try { url = new URL(a.href, location.href); } catch (e) { return false; }
    if (url.origin !== location.origin) return false;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return false;  // lompat ke anchor
    return url;
  }

  function pasangPindahHalaman() {
    if (adaVT || hemat) return;
    document.addEventListener('click', function (ev) {
      var a = ev.target.closest && ev.target.closest('a[href]');
      var url = tautanInternal(a, ev);
      if (!url) return;

      // simpan posisi kapsul agar di halaman berikutnya meluncur dari sini
      if (pil && daftar) {
        var p = pil.getBoundingClientRect(), d = daftar.getBoundingClientRect();
        try {
          sessionStorage.setItem(KUNCI_PIL, JSON.stringify({ x: p.left - d.left - daftar.clientLeft, y: p.top - d.top - daftar.clientTop, w: p.width, h: p.height }));
        } catch (e) {}
        var tujuanMenu = a.closest('.nav ul') ? a : null;
        if (tujuanMenu) letakPil(tujuanMenu, false);
      }
      html.classList.add('keluar');
      // suara.js mungkin sudah menahan tautan ini (agar bunyi klik terdengar) dan akan pindah sendiri
      if (!ev.defaultPrevented) {
        ev.preventDefault();
        setTimeout(function () { location.href = url.href; }, 190);
      }
    });
    // kembali lewat tombol Back (halaman dari cache): bersihkan keadaan "keluar"
    window.addEventListener('pageshow', function (e) {
      if (e.persisted) {
        html.classList.remove('keluar');
        var aktif = document.querySelector('.nav a[aria-current="page"]');
        if (aktif) letakPil(aktif, true);
      }
    });
  }

  /* ---------- 4. muncul saat digulir ---------- */
  var PILIH_MUNCUL = [
    '.hero .wadah > *', '.form-cari', '.langkah h2', '.kisi-3 > li',
    '.logo-ekspedisi h2', '.logo-keterangan', '.daftar-logo > li',
    '.halaman > .label-kecil', '.halaman > h1', '.halaman > h2', '.halaman > .lead',
    '.halaman > .kartu', '.terbaik > .kartu', '.kontrol', '.bungkus-tabel',
    '.tabel-hasil tbody tr', '.statistik > .kartu', '.kisi-4 > .kartu',
    '.tentang-blok', '.tentang-judul', '.daftar-ekspedisi > li', '.pilihan', '.pesan-admin', '.paginasi', '.baris-aksi', '.kaki'
  ].join(',');

  function pasangMuncul() {
    var semua = Array.prototype.slice.call(document.querySelectorAll(PILIH_MUNCUL));
    if (hemat || !('IntersectionObserver' in window) || !semua.length) return;

    var kaki = document.querySelector('.kaki');
    if (kaki) kaki.style.setProperty('--garis-kaki', '0');

    // batasi baris tabel agar tabel panjang ("Lihat semua") tidak terasa lambat
    var barisKe = 0;
    semua = semua.filter(function (el) {
      if (el.matches('.tabel-hasil tbody tr')) { barisKe++; return barisKe <= 12; }
      if (el.closest('.akan-muncul') && el.closest('.akan-muncul') !== el) return false;   // jangan dobel
      return true;
    });

    semua.forEach(function (el) { el.classList.add('akan-muncul'); });

    var antrean = [], jadwal = null;
    function lepas() {
      antrean.forEach(function (el, i) {
        el.style.setProperty('--tunda', Math.min(i * 70, 560) + 'ms');
        el.classList.add('muncul');
      });
      antrean = []; jadwal = null;
    }

    var pengamat = new IntersectionObserver(function (entri) {
      entri.forEach(function (en) {
        if (!en.isIntersecting) return;
        pengamat.unobserve(en.target);
        if (en.target === kaki) kaki.style.setProperty('--garis-kaki', '1');
        antrean.push(en.target);
      });
      if (antrean.length && !jadwal) jadwal = requestAnimationFrame(lepas);
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

    semua.forEach(function (el) {
      pengamat.observe(el);
      // setelah selesai muncul, lepas kelasnya agar efek hover tidak ikut tertunda
      el.addEventListener('transitionend', function selesai(e) {
        if (e.target !== el || e.propertyName !== 'transform') return;
        el.removeEventListener('transitionend', selesai);
        el.classList.remove('akan-muncul', 'muncul');
        el.style.removeProperty('--tunda');
      });
    });
  }

  /* ---------- 5. angka menghitung naik ---------- */
  function pasangHitung() {
    if (hemat) return;
    var pola = /^(\D*?)(\d{1,3}(?:\.\d{3})+|\d+)(\D*)$/;   // "Rp12.000", "245", "1.250 g", "3×" (tanggal dilewati)
    var el = document.querySelectorAll('.stat-angka, .harga');
    Array.prototype.forEach.call(el, function (n) {
      var teks = n.textContent.trim();
      var m = teks.match(pola);
      if (!m) return;
      var akhir = parseInt(m[2].replace(/\./g, ''), 10);
      if (!(akhir > 0)) return;
      var awalan = m[1], akhiran = m[3];
      var fmt = function (v) { return awalan + Math.round(v).toLocaleString('id-ID') + akhiran; };
      n.setAttribute('aria-label', teks);
      var mulai = null, lama = 900;
      var jalan = function (t) {
        if (mulai === null) mulai = t;
        var p = Math.min((t - mulai) / lama, 1);
        var e = 1 - Math.pow(1 - p, 3);
        n.textContent = fmt(akhir * e);
        if (p < 1) requestAnimationFrame(jalan); else { n.textContent = teks; n.removeAttribute('aria-label'); }
      };
      var po = new IntersectionObserver(function (en) {
        if (en[0].isIntersecting) { po.disconnect(); n.textContent = fmt(0); requestAnimationFrame(jalan); }
      });
      po.observe(n);
    });
  }

  /* ---------- 6a. jalur kiriman di latar ---------- */
  function pasangLatarRute() {
    if (hemat || document.querySelector('.latar-rute')) return;
    var ns = 'http://www.w3.org/2000/svg';
    var jalur = [
      'M-40 640 C 220 560 300 380 560 400 S 900 620 1160 470 S 1420 260 1500 230',
      'M-60 180 C 200 260 360 120 620 170 S 980 360 1180 250 S 1400 120 1520 150',
      'M180 960 C 260 760 520 820 700 700 S 1040 560 1220 760 S 1400 900 1500 860'
    ];
    var wadah = document.createElement('div');
    wadah.className = 'latar-rute';
    wadah.setAttribute('aria-hidden', 'true');
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 1440 900');
    svg.setAttribute('preserveAspectRatio', 'xMidYMid slice');
    svg.setAttribute('focusable', 'false');

    jalur.forEach(function (d, i) {
      var p = document.createElementNS(ns, 'path');
      p.setAttribute('d', d);
      p.setAttribute('id', 'jalur-kirim-' + i);
      svg.appendChild(p);
    });
    jalur.forEach(function (d, i) {
      var c = document.createElementNS(ns, 'circle');
      c.setAttribute('r', i === 0 ? '4.5' : '3.5');
      var gerak = document.createElementNS(ns, 'animateMotion');
      gerak.setAttribute('dur', [26, 34, 40][i] + 's');
      gerak.setAttribute('begin', (-i * 7) + 's');
      gerak.setAttribute('repeatCount', 'indefinite');
      gerak.setAttribute('rotate', 'auto');
      gerak.setAttribute('path', d);
      c.appendChild(gerak);
      svg.appendChild(c);
    });
    wadah.appendChild(svg);
    document.body.insertBefore(wadah, document.body.firstChild);
  }

  /* ---------- 6b. sorotan kursor di kartu + paralaks latar ---------- */
  function pasangSorot() {
    if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) return;
    document.addEventListener('pointermove', function (e) {
      var k = e.target.closest && e.target.closest('.kartu');
      if (!k) return;
      var r = k.getBoundingClientRect();
      k.style.setProperty('--mx', (e.clientX - r.left) + 'px');
      k.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });
  }

  function pasangParalaks() {
    return; // diganti animasi berbasis gulir di style.css (tidak menghitung ulang gaya seluruh halaman tiap frame)
    if (hemat) return;
    var tunggu = false;
    window.addEventListener('scroll', function () {
      if (tunggu) return;
      tunggu = true;
      requestAnimationFrame(function () {
        html.style.setProperty('--par-y', String(Math.round(window.scrollY)));
        tunggu = false;
      });
    }, { passive: true });
  }

  siap(function () {
    pasangTopbar();
    pasangPil();
    pasangPindahHalaman();
    pasangLatarRute();
    pasangMuncul();
    pasangHitung();
    pasangSorot();
    pasangParalaks();
  });
})();
