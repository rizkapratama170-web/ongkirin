<?php
// data_ekspedisi.php - situs resmi, nama singkat, dan logo ekspedisi.
// Kunci array = kode_ekspedisi dari API RajaOngkir (sama dengan kolom kode_ekspedisi di tabel ekspedisi).
require_once __DIR__ . '/helper.php';

// Alamat situs resmi (sudah dicek dari sumber publik). Untuk ekspedisi lain, tambahkan baris baru di sini.
const SITUS_EKSPEDISI = [
    'jne'      => 'https://www.jne.co.id/',
    'jnt'      => 'https://www.jet.co.id/',          // J&T Express Indonesia
    'sicepat'  => 'https://www.sicepat.com/',
    'tiki'     => 'https://www.tiki.id/',
    'pos'      => 'https://www.posindonesia.co.id/',
    'anteraja' => 'https://anteraja.id/',
    'sap'      => 'https://www.sapx.id/',            // SAPX (dulu bernama SAP Express)
    'wahana'   => 'https://www.wahana.com/',
    'lion'     => 'https://www.lionparcel.com/',
    'ninja'    => 'https://www.ninjaxpress.co/',
];

// Nama pendek untuk tampilan logo. Ekspedisi yang tidak ada di sini memakai nama dari database.
const NAMA_SINGKAT_EKSPEDISI = [
    'jne' => 'JNE', 'jnt' => 'J&T', 'sicepat' => 'SiCepat', 'tiki' => 'TIKI', 'pos' => 'POS Indonesia',
    'anteraja' => 'AnterAja', 'sap' => 'SAP', 'wahana' => 'Wahana', 'lion' => 'Lion Parcel', 'ninja' => 'Ninja Xpress',
];

function situsEkspedisi(string $kode): ?string
{
    return SITUS_EKSPEDISI[strtolower($kode)] ?? null;
}

function namaSingkatEkspedisi(string $kode, string $namaDb): string
{
    return NAMA_SINGKAT_EKSPEDISI[strtolower($kode)] ?? $namaDb;
}

/** Alamat file logo (assets/logo/KODE.svg|png|webp|jpg) bila sudah ada, atau null. */
function logoEkspedisi(string $kode): ?string
{
    $k = preg_replace('/[^a-z0-9_-]/', '', strtolower($kode));
    if ($k === '') { return null; }
    foreach (['svg', 'png', 'webp', 'jpg', 'jpeg'] as $ekstensi) {
        if (is_file(__DIR__ . '/../assets/logo/' . $k . '.' . $ekstensi)) {
            return 'assets/logo/' . $k . '.' . $ekstensi;
        }
    }
    return null;
}

/** Nama ekspedisi sebagai tautan ke situs resminya (HTML aman). Tanpa alamat situs: teks biasa. */
function tautanEkspedisi(string $kode, string $nama): string
{
    $url = situsEkspedisi($kode);
    if ($url === null) { return e($nama); }
    return '<a class="tautan-ekspedisi" href="' . e($url) . '" target="_blank" rel="noopener noreferrer"'
         . ' title="Buka situs resmi (tab baru)">' . e($nama) . '<span class="ikon-luar" aria-hidden="true">&#8599;</span></a>';
}
