/* label.js - pratinjau & cetak label pengiriman (halaman label.php).
   Semua isian hanya diproses di browser ini; tidak ada yang dikirim ke server.
   Data pengirim boleh diingat di localStorage HANYA bila pengguna mencentang "Ingat data pengirim". */
(function () {
  'use strict';
  var isian = document.getElementById('isian-label');
  var label = document.getElementById('label-cetak');
  if (!isian || !label) { return; }

  var KUNCI = 'ongkirin-pengirim';
  var DATA_PENGIRIM = ['kirimNama', 'kirimHp', 'kirimAlamat'];
  var medan = {};
  isian.querySelectorAll('[data-isi]').forEach(function (el) { medan[el.getAttribute('data-isi')] = el; });
  var ingat = document.getElementById('ingat-pengirim');
  var tampilOngkir = document.getElementById('tampil-ongkir');
  var galat = document.getElementById('galat-label');

  function simpanLokal(k, v) { try { if (v === null) { localStorage.removeItem(k); } else { localStorage.setItem(k, v); } } catch (e) {} }
  function bacaLokal(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

  /* 08123456789 -> 0812-3456-789 (lebih mudah dibaca kurir) */
  function rapikanHp(v) {
    var d = String(v).replace(/[^\d+]/g, '');
    if (d.indexOf('+62') === 0) { d = '0' + d.slice(3); }
    else if (d.indexOf('62') === 0 && d.length > 10) { d = '0' + d.slice(2); }
    if (!/^0\d{8,13}$/.test(d)) { return String(v).trim(); }
    return d.replace(/^(\d{4})(\d{4})(\d+)$/, '$1-$2-$3');
  }
  function hpValid(v) {
    var d = String(v).replace(/[\s.\-()]/g, '');
    return /^(\+62|62|0)8\d{7,12}$/.test(d);
  }

  function perbarui() {
    label.querySelectorAll('[data-tampil]').forEach(function (el) {
      var kunci = el.getAttribute('data-tampil');
      var sumber = medan[kunci];
      var nilai = sumber ? sumber.value.trim() : '';
      if (kunci === 'kirimHp' || kunci === 'terimaHp') { nilai = nilai ? rapikanHp(nilai) : ''; }
      var awalan = el.getAttribute('data-awalan');
      if (!el.hasAttribute('data-bawaan')) { el.setAttribute('data-bawaan', el.textContent); }
      if (nilai) {
        el.textContent = (awalan || '') + nilai;
        el.classList.remove('lb-kosong');
      } else {
        el.textContent = awalan ? '' : el.getAttribute('data-bawaan');
        el.classList.toggle('lb-kosong', !awalan);
      }
      el.hidden = !!awalan && !nilai;
    });
    label.classList.toggle('tanpa-ongkir', !tampilOngkir.checked);
    if (ingat.checked) {
      var simpan = {};
      DATA_PENGIRIM.forEach(function (k) { simpan[k] = medan[k].value; });
      simpanLokal(KUNCI, JSON.stringify(simpan));
    }
  }

  /* salinan label untuk dicetak: anak langsung <body>, supaya bagian lain halaman bisa disembunyikan */
  var area = document.createElement('div');
  area.id = 'area-cetak';
  document.body.appendChild(area);
  function siapkanCetak() {
    perbarui();
    var salin = label.cloneNode(true);
    salin.removeAttribute('id');
    area.innerHTML = '';
    area.appendChild(salin);
  }
  window.addEventListener('beforeprint', siapkanCetak);   // juga saat pengguna menekan Ctrl+P

  /* ukuran kertas cetak: diatur lewat aturan @page yang disisipkan */
  var gayaKertas = document.createElement('style');
  document.head.appendChild(gayaKertas);
  function aturKertas() {
    var pilih = isian.querySelector('input[name="kertas"]:checked');
    var a4 = pilih && pilih.value === 'a4';
    gayaKertas.textContent = a4
      ? '@page { size: A4 portrait; margin: 10mm; }'
      : '@page { size: 100mm 150mm; margin: 0; }';
    document.documentElement.classList.toggle('cetak-a4', a4);
  }

  function periksa() {
    var wajib = [
      ['kirimNama', 'Nama pengirim'], ['kirimHp', 'No. HP pengirim'], ['kirimAlamat', 'Alamat pengirim'],
      ['terimaNama', 'Nama penerima'], ['terimaHp', 'No. HP penerima'], ['terimaAlamat', 'Alamat penerima']
    ];
    for (var i = 0; i < wajib.length; i++) {
      var el = medan[wajib[i][0]];
      if (!el.value.trim()) { return [el, wajib[i][1] + ' belum diisi.']; }
    }
    if (!hpValid(medan.kirimHp.value))  { return [medan.kirimHp, 'No. HP pengirim tidak valid. Contoh: 0812-3456-7890.']; }
    if (!hpValid(medan.terimaHp.value)) { return [medan.terimaHp, 'No. HP penerima tidak valid. Contoh: 0812-3456-7890.']; }
    return null;
  }

  /* tanggal hari ini, format Indonesia */
  var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var kini = new Date();
  var tgl = document.getElementById('lb-tanggal');
  if (tgl) { tgl.textContent = kini.getDate() + ' ' + bulan[kini.getMonth()] + ' ' + kini.getFullYear(); }

  /* isi ulang data pengirim yang pernah diingat */
  var lama = bacaLokal(KUNCI);
  if (lama) {
    try {
      var d = JSON.parse(lama);
      DATA_PENGIRIM.forEach(function (k) { if (typeof d[k] === 'string') { medan[k].value = d[k]; } });
      ingat.checked = true;
    } catch (e) { simpanLokal(KUNCI, null); }
  }

  isian.addEventListener('input', perbarui);
  isian.addEventListener('change', function (e) {
    if (e.target === ingat && !ingat.checked) { simpanLokal(KUNCI, null); }   // berhenti mengingat = hapus
    if (e.target.name === 'kertas') { aturKertas(); }
    perbarui();
  });

  document.getElementById('tombol-cetak').addEventListener('click', function () {
    var masalah = periksa();
    if (masalah) {
      galat.textContent = masalah[1];
      galat.hidden = false;
      masalah[0].focus();
      return;
    }
    galat.hidden = true;
    siapkanCetak();
    window.print();
  });

  document.getElementById('tombol-kosongkan').addEventListener('click', function () {
    Object.keys(medan).forEach(function (k) {
      if (ingat.checked && DATA_PENGIRIM.indexOf(k) !== -1) { return; }   // data pengirim yang diingat tetap
      medan[k].value = k === 'koli' ? '1' : '';
    });
    galat.hidden = true;
    perbarui();
  });

  aturKertas();
  perbarui();
})();
