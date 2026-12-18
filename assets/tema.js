/* assets/tema.js - tombol mode terang / gelap untuk Ongkirin! (warna bilah browser: tema Rute Malam)
   - Tanpa pilihan tersimpan: mengikuti pengaturan sistem (CSS yang mengurus).
   - Setelah tombol ditekan: pilihan disimpan di localStorage dan menang atas sistem.
   Pasang di semua halaman:  <script src="assets/tema.js" defer></script>
   Agar tidak berkedip saat halaman dimuat, taruh juga cuplikan ini di <head>, sebelum link CSS:
   <script>try{var t=localStorage.getItem('ongkirin-tema');if(t)document.documentElement.setAttribute('data-tema',t)}catch(e){}</script>
*/
(function () {
  'use strict';
  var KUNCI = 'ongkirin-tema';
  var html = document.documentElement;
  var sistemGelap = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function simpan() { try { return localStorage.getItem(KUNCI); } catch (e) { return null; } }
  function tulis(v) { try { localStorage.setItem(KUNCI, v); } catch (e) {} }

  function gelapSekarang() {
    var t = html.getAttribute('data-tema');
    if (t === 'gelap') return true;
    if (t === 'terang') return false;
    return !!(sistemGelap && sistemGelap.matches);
  }

  function terapkan(tema, animasi) {
    if (animasi) {
      html.classList.add('ganti-tema');
      setTimeout(function () { html.classList.remove('ganti-tema'); }, 450);
    }
    html.setAttribute('data-tema', tema);
    perbarui();
  }

  var tombol;
  function perbarui() {
    var gelap = gelapSekarang();
    if (tombol) {
      tombol.setAttribute('aria-pressed', gelap ? 'true' : 'false');
      tombol.setAttribute('aria-label', gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
      tombol.title = gelap ? 'Mode terang' : 'Mode gelap';
    }
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', gelap ? '#0B1420' : '#F3EEE3');
  }

  function buat() {
    var stroke = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
    tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'tombol-tema';
    tombol.innerHTML =
      '<svg class="ikon-matahari" viewBox="0 0 24 24" ' + stroke + ' aria-hidden="true">' +
        '<circle cx="12" cy="12" r="4.2"/>' +
        '<path d="M12 2.5v2.3M12 19.2v2.3M2.5 12h2.3M19.2 12h2.3M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6 1.6"/>' +
      '</svg>' +
      '<svg class="ikon-bulan" viewBox="0 0 24 24" ' + stroke + ' aria-hidden="true">' +
        '<path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7z"/>' +
      '</svg>';
    tombol.addEventListener('click', function () {
      var tema = gelapSekarang() ? 'terang' : 'gelap';
      tulis(tema);
      terapkan(tema, true);
    });
    document.body.appendChild(tombol);
    perbarui();
  }

  var tersimpan = simpan();
  if (tersimpan === 'gelap' || tersimpan === 'terang') html.setAttribute('data-tema', tersimpan);

  // jika belum memilih sendiri, ikuti perubahan sistem (mis. otomatis malam hari)
  if (sistemGelap) {
    var saatBerubah = function () { if (!simpan()) perbarui(); };
    if (sistemGelap.addEventListener) sistemGelap.addEventListener('change', saatBerubah);
    else if (sistemGelap.addListener) sistemGelap.addListener(saatBerubah);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', buat);
  else buat();
})();
