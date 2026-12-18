<?php
// fungsi_ekspedisi.php - data untuk halaman Ekspedisi (ekspedisi.php).
// Semua angka dihitung dari seluruh pencarian di database (data gabungan, bukan data pribadi pengunjung).
require_once __DIR__ . '/koneksi.php';

const URUTAN_EKSPEDISI = [
    'murah'  => ['Paling sering termurah', 'kali_termurah DESC, rata_per_kg IS NULL, rata_per_kg ASC, e.nama_ekspedisi'],
    'per_kg' => ['Tarif per kg terendah',   'rata_per_kg IS NULL, rata_per_kg ASC, e.nama_ekspedisi'],
    'sering' => ['Paling sering muncul',    'muncul DESC, e.nama_ekspedisi'],
    'nama'   => ['Nama A-Z',                'e.nama_ekspedisi'],
];

/**
 * Q19: semua ekspedisi di database + jumlah layanannya + statistik dari hasil pencarian.
 * Ekspedisi yang belum pernah punya hasil tarif tetap tampil (LEFT JOIN), dengan statistik kosong.
 */
function daftarEkspedisi(string $urut = 'murah'): array
{
    $orderBy = (URUTAN_EKSPEDISI[$urut] ?? URUTAN_EKSPEDISI['murah'])[1];   // dari daftar tetap, bukan dari input
    return db()->query(
        "WITH tarif_hari AS (
             SELECT h.id_pencarian, l.id_ekspedisi, h.tarif,
                    CAST(NULLIF(REGEXP_SUBSTR(SUBSTRING_INDEX(h.estimasi, '-', -1), '[0-9]+'), '') AS UNSIGNED) AS hari_maks
             FROM hasil_tarif h
             JOIN layanan l ON l.id_layanan = h.id_layanan
         ),
         per_ekspedisi AS (
             SELECT id_pencarian, id_ekspedisi, MIN(tarif) AS tarif_min, MIN(hari_maks) AS hari_min
             FROM tarif_hari GROUP BY id_pencarian, id_ekspedisi
         ),
         terbaik AS (
             SELECT id_pencarian, MIN(tarif_min) AS tarif_terbaik, MIN(hari_min) AS hari_terbaik
             FROM per_ekspedisi GROUP BY id_pencarian
         ),
         statistik AS (
             SELECT pe.id_ekspedisi,
                    COUNT(*)                                              AS muncul,
                    SUM(pe.tarif_min = tb.tarif_terbaik)                  AS kali_termurah,
                    COALESCE(SUM(pe.hari_min = tb.hari_terbaik), 0)       AS kali_tercepat,
                    ROUND(AVG(pe.tarif_min / CEIL(p.berat_gram / 1000))) AS rata_per_kg,
                    MIN(pe.hari_min)                                      AS hari_tercepat
             FROM per_ekspedisi pe
             JOIN terbaik tb  ON tb.id_pencarian = pe.id_pencarian
             JOIN pencarian p ON p.id_pencarian  = pe.id_pencarian
             GROUP BY pe.id_ekspedisi
         )
         SELECT e.id_ekspedisi, e.kode_ekspedisi, e.nama_ekspedisi,
                (SELECT COUNT(*) FROM layanan l WHERE l.id_ekspedisi = e.id_ekspedisi) AS jumlah_layanan,
                COALESCE(s.muncul, 0) AS muncul, COALESCE(s.kali_termurah, 0) AS kali_termurah,
                COALESCE(s.kali_tercepat, 0) AS kali_tercepat, s.rata_per_kg, s.hari_tercepat
         FROM ekspedisi e
         LEFT JOIN statistik s ON s.id_ekspedisi = e.id_ekspedisi
         ORDER BY $orderBy")->fetchAll();
}

/** Q20: semua layanan, dikelompokkan per id_ekspedisi. */
function layananPerEkspedisi(): array
{
    $hasil = [];
    $rows = db()->query('SELECT id_ekspedisi, kode_layanan, deskripsi FROM layanan ORDER BY id_ekspedisi, kode_layanan')->fetchAll();
    foreach ($rows as $r) { $hasil[(int) $r['id_ekspedisi']][] = $r; }
    return $hasil;
}

/** Ringkasan kecil untuk bagian atas halaman. */
function ringkasanEkspedisi(): array
{
    return db()->query(
        'SELECT (SELECT COUNT(*) FROM ekspedisi) AS ekspedisi, (SELECT COUNT(*) FROM layanan) AS layanan,
                (SELECT COUNT(DISTINCT id_pencarian) FROM hasil_tarif) AS pencarian')->fetch();
}
