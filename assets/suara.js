/* suara.js - efek suara klik Ongkirin!, tema "Rute Malam" (dunia pengiriman)
   - klik biasa / pindah menu : "tuk" lembut seperti mengetuk kayu
   - pilih opsi / chip        : "ting" kecil seperti marimba
   - tombol kirim / cari      : "tin-tin" klakson truk kecil (lembut)  <- suara kendaraan, tidak diubah
   - hapus                    : dua nada marimba turun
   - ganti tema               : "plop" naik/turun yang empuk
   - suara dihidupkan         : mesin truk menyala lalu "tuk"         <- suara kendaraan, tidak diubah
   - Suara dibuat langsung oleh browser (Web Audio API), tanpa file audio.
   - Ada tombol suara (kanan bawah) untuk menghidupkan/mematikan; pilihan diingat di browser.
   - Hanya berbunyi setelah pengguna mengklik (sesuai aturan browser), jadi tidak ada suara tiba-tiba.
   Ubah angka di bagian PENGATURAN bila suaranya kurang pas. */
(function () {
  'use strict';

  // ===== PENGATURAN =====
  var VOLUME = 0.11;                     // 0 sampai 1. Biarkan kecil agar nyaman di telinga.
  var JEDA_PINDAH_KLIK = 120;            // ms: waktu suara terdengar sebelum pindah halaman
  var JEDA_PINDAH_KIRIM = 280;           // ms: sama, untuk tombol kirim form (klakson dua kali)
  var KUNCI = 'ongkirin_suara';
  // elemen yang dianggap "bisa diklik" (kolom ketik teks sengaja tidak berbunyi)
  var SELEKTOR = 'a, button, summary, label, select, [role="button"], .chip, .tombol, ' +
                 'input[type="radio"], input[type="checkbox"], input[type="submit"], input[type="button"]';

  var Ctx = window.AudioContext || window.webkitAudioContext;
  if (!Ctx) { return; }                  // browser lama: tidak ada suara, website tetap jalan

  var ctx = null, master = null, aktif = true, terakhir = 0;
  try { aktif = window.localStorage.getItem(KUNCI) !== 'mati'; } catch (e) { /* abaikan */ }

  function siap() {
    try {
      if (!ctx) {
        ctx = new Ctx();
        master = ctx.createGain();
        master.gain.value = VOLUME;
        master.connect(ctx.destination);
      }
      if (ctx.state === 'suspended' && ctx.resume) { ctx.resume(); }
      return true;
    } catch (e) { return false; }
  }

  // ----- bahan suara -----
  // satu nada lembut: masuk halus (tanpa "tek" digital), turun perlahan
  function nada(frekAwal, frekAkhir, tunda, durasi, kuat, bentuk, potong) {
    var t = ctx.currentTime + tunda;
    var osc = ctx.createOscillator(), g = ctx.createGain(), saring = ctx.createBiquadFilter();
    osc.type = bentuk || 'sine';
    osc.frequency.setValueAtTime(frekAwal, t);
    if (frekAkhir !== frekAwal) { osc.frequency.exponentialRampToValueAtTime(frekAkhir, t + durasi * 0.7); }
    saring.type = 'lowpass';
    saring.frequency.value = potong || 2400;
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(kuat, t + 0.012);           // masuk 12 ms: tanpa "tek"
    g.gain.exponentialRampToValueAtTime(0.0001, t + durasi);
    osc.connect(saring); saring.connect(g); g.connect(master);
    osc.start(t);
    osc.stop(t + durasi + 0.03);
  }

  // desis pendek (untuk bunyi mekanis "tik"), disaring agar tidak kasar
  var bufDesis = null;
  function desis(tunda, durasi, frek, kuat) {
    if (!bufDesis) {
      bufDesis = ctx.createBuffer(1, Math.floor(ctx.sampleRate * 0.1), ctx.sampleRate);
      var d = bufDesis.getChannelData(0);
      for (var i = 0; i < d.length; i++) { d[i] = Math.random() * 2 - 1; }
    }
    var t = ctx.currentTime + tunda;
    var src = ctx.createBufferSource(), bp = ctx.createBiquadFilter(), g = ctx.createGain();
    src.buffer = bufDesis;
    bp.type = 'bandpass'; bp.frequency.value = frek; bp.Q.value = 1.2;
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(kuat, t + 0.004);
    g.gain.exponentialRampToValueAtTime(0.0001, t + durasi);
    src.connect(bp); bp.connect(g); g.connect(master);
    src.start(t);
    src.stop(t + durasi + 0.02);
  }

  // nada marimba: nada dasar bulat + sedikit nada atas yang cepat hilang (empuk, tidak melengking)
  function marimba(frek, tunda, durasi, kuat) {
    var t = ctx.currentTime + tunda;
    var saring = ctx.createBiquadFilter(), g = ctx.createGain();
    saring.type = 'lowpass'; saring.frequency.value = 2600; saring.Q.value = 0.3;
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(kuat, t + 0.006);
    g.gain.exponentialRampToValueAtTime(0.0001, t + durasi);
    saring.connect(g); g.connect(master);
    [[1, 1], [4, 0.12], [2.01, 0.06]].forEach(function (p) {
      var o = ctx.createOscillator(), gp = ctx.createGain();
      o.type = 'sine'; o.frequency.value = frek * p[0];
      gp.gain.setValueAtTime(p[1], t);
      if (p[0] > 1) { gp.gain.exponentialRampToValueAtTime(0.0001, t + durasi * 0.35); }
      o.connect(gp); gp.connect(saring);
      o.start(t); o.stop(t + durasi + 0.03);
    });
  }

  // "tuk": ketukan kayu kecil, nadanya turun sedikit sehingga terasa empuk
  function tik(tunda, terang) {
    var t = ctx.currentTime + tunda;
    var o = ctx.createOscillator(), g = ctx.createGain(), saring = ctx.createBiquadFilter();
    var f = terang ? 640 : 500;
    o.type = 'sine';
    o.frequency.setValueAtTime(f, t);
    o.frequency.exponentialRampToValueAtTime(f * 0.72, t + 0.05);
    saring.type = 'lowpass'; saring.frequency.value = 1800;
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(0.7, t + 0.004);
    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.075);
    o.connect(saring); saring.connect(g); g.connect(master);
    o.start(t); o.stop(t + 0.1);
  }

  // klakson truk kecil: dua nada (terts besar) gelombang segitiga yang diredam, dengan getar halus
  function klakson(tunda, lama, kuat) {
    var t = ctx.currentTime + tunda;
    var g = ctx.createGain(), saring = ctx.createBiquadFilter();
    saring.type = 'lowpass'; saring.frequency.value = 950; saring.Q.value = 0.5;
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(kuat, t + 0.03);
    g.gain.setValueAtTime(kuat, t + lama - 0.03);
    g.gain.exponentialRampToValueAtTime(0.0001, t + lama + 0.06);
    saring.connect(g); g.connect(master);
    [415.3, 523.25].forEach(function (f) {                 // Gis + C: khas klakson
      var o = ctx.createOscillator(), getar = ctx.createOscillator(), dalam = ctx.createGain();
      o.type = 'triangle'; o.frequency.value = f;
      getar.frequency.value = 6; dalam.gain.value = f * 0.004;   // getaran kecil seperti membran klakson
      getar.connect(dalam); dalam.connect(o.frequency);
      o.connect(saring);
      o.start(t); getar.start(t);
      o.stop(t + lama + 0.1); getar.stop(t + lama + 0.1);
    });
  }

  // mesin menyala: "brrm" rendah yang naik
  function mesin() {
    var t = ctx.currentTime;
    var o = ctx.createOscillator(), g = ctx.createGain(), saring = ctx.createBiquadFilter(), lfo = ctx.createOscillator(), dl = ctx.createGain();
    o.type = 'sawtooth';
    o.frequency.setValueAtTime(55, t);
    o.frequency.exponentialRampToValueAtTime(95, t + 0.22);
    o.frequency.exponentialRampToValueAtTime(70, t + 0.4);
    lfo.frequency.value = 18; dl.gain.value = 0.2;           // suara "bergetar" seperti piston
    saring.type = 'lowpass'; saring.frequency.value = 260;
    g.gain.setValueAtTime(0.0001, t);
    g.gain.linearRampToValueAtTime(0.75, t + 0.08);
    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.42);
    lfo.connect(dl); dl.connect(g.gain);
    o.connect(saring); saring.connect(g); g.connect(master);
    o.start(t); lfo.start(t);
    o.stop(t + 0.45); lfo.stop(t + 0.45);
  }

  var BUNYI = {
    klik:       function () { tik(0, true); },
    pilih:      function () { marimba(784, 0, 0.2, 0.55); },                             // "ting" (G5)
    konfirmasi: function () { klakson(0, 0.09, 0.5); klakson(0.15, 0.16, 0.5); },      // "tin-tin"
    hapus:      function () { marimba(523.25, 0, 0.16, 0.5); marimba(392, 0.09, 0.24, 0.5); }, // C5 -> G4
    saklar:     function () {                                                              // naik ke terang, turun ke gelap
                  var tema = document.documentElement.getAttribute('data-tema');
                  var gelapSekarang = tema ? tema === 'gelap' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                  var keGelap = !gelapSekarang;
                  marimba(keGelap ? 659.25 : 493.88, 0, 0.12, 0.45);
                  marimba(keGelap ? 493.88 : 659.25, 0.07, 0.18, 0.45); },
    nyala:      function () { mesin(); tik(0.42, true); }
  };

  function jenisBunyi(el) {
    if (el.matches('.tombol-tema')) { return 'saklar'; }
    if (el.matches('.tautan-hapus, .tombol-bahaya')) { return 'hapus'; }
    if (el.matches('input[type="radio"], input[type="checkbox"], label, select, .chip')) { return 'pilih'; }
    if (el.matches('button[type="submit"], input[type="submit"], .tombol, button:not([type])')) {
      // form belum lengkap (tidak jadi terkirim): jangan bunyi "sukses"
      if (el.form && el.form.checkValidity && !el.form.checkValidity()) { return 'klik'; }
      return 'konfirmasi';
    }
    return 'klik';
  }

  function bolehTunda(e, el) {         // tautan biasa di tab yang sama: tunda pindah sebentar agar suara terdengar
    var href = el.getAttribute('href');
    return e.button === 0 && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && !e.defaultPrevented &&
           (!el.target || el.target === '_self') && !el.hasAttribute('download') &&
           href && href.charAt(0) !== '#' && el.origin === window.location.origin;
  }

  document.addEventListener('click', function (e) {
    if (!aktif) { return; }
    var el = e.target && e.target.closest ? e.target.closest(SELEKTOR) : null;
    if (!el || el.disabled || el.id === 'tombol-suara') { return; }
    var sekarang = Date.now();
    if (sekarang - terakhir < 90) { return; }                  // cegah bunyi ganda (label lalu input)
    terakhir = sekarang;
    if (!siap()) { return; }
    var jenis = jenisBunyi(el);
    BUNYI[jenis]();
    if (el.tagName === 'A' && bolehTunda(e, el)) {
      e.preventDefault();
      var tujuan = el.href;
      window.setTimeout(function () { window.location.assign(tujuan); }, jenis === 'konfirmasi' ? JEDA_PINDAH_KIRIM : JEDA_PINDAH_KLIK);
    }
  }, true);

  // kirim form: beri waktu suara terdengar (validasi bawaan HTML5 sudah lolos jika event ini muncul)
  document.addEventListener('submit', function (e) {
    if (!aktif || !ctx || e.defaultPrevented) { return; }
    if (Date.now() - terakhir > 600) { return; }               // bukan dari klik tombol: kirim seperti biasa
    var form = e.target;
    e.preventDefault();
    window.setTimeout(function () { form.submit(); }, JEDA_PINDAH_KIRIM);   // submit() tidak memicu event ini lagi
  }, true);

  // ===== tombol suara (dibuat otomatis, kanan bawah) =====
  var IKON_HIDUP = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/><path d="M19 6a8.5 8.5 0 0 1 0 12"/></svg>';
  var IKON_MATI  = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M17 9l5 6M22 9l-5 6"/></svg>';

  function pasangTombol() {
    if (document.getElementById('tombol-suara')) { return; }
    var b = document.createElement('button');
    b.type = 'button'; b.id = 'tombol-suara'; b.className = 'tombol-suara';
    function perbarui() {
      b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
      b.setAttribute('aria-label', aktif ? 'Suara klik hidup. Tekan untuk mematikan' : 'Suara klik mati. Tekan untuk menghidupkan');
      b.title = aktif ? 'Suara klik: hidup' : 'Suara klik: mati';
      b.innerHTML = aktif ? IKON_HIDUP : IKON_MATI;
    }
    b.addEventListener('click', function () {
      aktif = !aktif;
      try { window.localStorage.setItem(KUNCI, aktif ? 'hidup' : 'mati'); } catch (e) { /* abaikan */ }
      perbarui();
      if (aktif && siap()) { BUNYI.nyala(); }
    });
    perbarui();
    document.body.appendChild(b);
    // Gaya cadangan: dipakai HANYA bila CSS situs belum punya aturan .tombol-suara
    if (window.getComputedStyle(b).position !== 'fixed') {
      var gaya = document.createElement('style');
      gaya.id = 'gaya-suara';
      gaya.textContent =
        '.tombol-suara{position:fixed;right:18px;bottom:18px;z-index:9999;width:48px;height:48px;padding:0;border:0;border-radius:50%;' +
        'display:grid;place-items:center;cursor:pointer;color:#fff;background:#FF8A3D;color:#1A0D04;' +
        'box-shadow:0 8px 22px rgba(255,138,61,.45);transition:transform .15s ease}' +
        '.tombol-suara:hover{transform:scale(1.07)}.tombol-suara:focus-visible{outline:3px solid #fff;outline-offset:2px;box-shadow:0 0 0 5px #FF8A3D}' +
        '.tombol-suara[aria-pressed="false"]{background:#9AA8B6;box-shadow:0 4px 12px rgba(0,0,0,.15)}' +
        '@media (prefers-reduced-motion:reduce){.tombol-suara{transition:none}}';
      document.head.appendChild(gaya);
    }
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', pasangTombol); }
  else { pasangTombol(); }
})();
