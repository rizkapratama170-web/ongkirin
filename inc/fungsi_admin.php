<?php
// fungsi_admin.php - query statistik untuk dasbor admin (semua pengunjung).
require_once __DIR__ . '/koneksi.php';

function statistikRingkas(): array
{
    return db()->query(
        'SELECT COUNT(*)                                             AS total,
                COUNT(DISTINCT token_pengunjung)                     AS pengunjung,
                SUM(token_pengunjung IS NULL)                        AS tanpa_token,
                SUM(DATE(tanggal_pencarian) = CURDATE())             AS hari_ini,
                SUM(tanggal_pencarian >= CURDATE() - INTERVAL 6 DAY) AS tujuh_hari,
                ROUND(AVG(berat_gram))                               AS rata_berat
         FROM pencarian')->fetch();
}

/** Jumlah pencarian per hari untuk $hari hari terakhir (hari tanpa pencarian = 0). */
function pencarianPerHari(int $hari = 14): array
{
    $hari = max(1, min(90, $hari));
    $rows = db()->query(
        'SELECT DATE(tanggal_pencarian) AS tgl, COUNT(*) AS jumlah
         FROM pencarian
         WHERE tanggal_pencarian >= CURDATE() - INTERVAL ' . ($hari - 1) . ' DAY
         GROUP BY DATE(tanggal_pencarian)')->fetchAll(PDO::FETCH_KEY_PAIR);
    $hasil = [];
    for ($i = $hari - 1; $i >= 0; $i--) {
        $t = date('Y-m-d', strtotime("-$i day"));
        $hasil[$t] = (int) ($rows[$t] ?? 0);
    }
    return $hasil;
}

/** Ekspedisi yang paling sering memberi tarif termurah (dihitung per pencarian; bila seri, keduanya dihitung). */
function ekspedisiTermurahTerbanyak(int $maks = 5): array
{
    return db()->query(
        'SELECT e.nama_ekspedisi, COUNT(DISTINCT h.id_pencarian) AS kali
         FROM hasil_tarif h
         JOIN (SELECT id_pencarian, MIN(tarif) AS minimum FROM hasil_tarif GROUP BY id_pencarian) m
              ON m.id_pencarian = h.id_pencarian AND h.tarif = m.minimum
         JOIN layanan l   ON l.id_layanan = h.id_layanan
         JOIN ekspedisi e ON e.id_ekspedisi = l.id_ekspedisi
         GROUP BY e.id_ekspedisi, e.nama_ekspedisi
         ORDER BY kali DESC, e.nama_ekspedisi ASC
         LIMIT ' . max(1, $maks))->fetchAll();
}

/** Isi tabel lain (untuk kartu "data master"). */
function jumlahDataMaster(): array
{
    return db()->query(
        'SELECT (SELECT COUNT(*) FROM lokasi) AS lokasi, (SELECT COUNT(*) FROM ekspedisi) AS ekspedisi,
                (SELECT COUNT(*) FROM layanan) AS layanan, (SELECT COUNT(*) FROM hasil_tarif) AS hasil_tarif')->fetch();
}

/**
 * Q18: statistik per ekspedisi dari seluruh pencarian.
 *  - muncul        : di berapa pencarian ekspedisi ini punya tarif
 *  - kali_termurah : di berapa pencarian layanan termurahnya = tarif termurah pencarian itu
 *  - kali_tercepat : di berapa pencarian estimasi terlamanya (batas atas, mis. "1-2 day" -> 2) paling kecil
 *  - rata_per_kg   : rata-rata tarif layanan termurahnya dibagi berat (kg, dibulatkan ke atas)
 * Seri (dua ekspedisi sama-sama termurah/tercepat) dihitung untuk keduanya.
 * Memakai WITH (CTE): MariaDB 10.2+ / MySQL 8+.
 */
function statistikEkspedisi(): array
{
    return db()->query(
        "WITH tarif_hari AS (
             SELECT h.id_pencarian, l.id_ekspedisi, h.tarif,
                    CAST(NULLIF(REGEXP_SUBSTR(SUBSTRING_INDEX(h.estimasi, '-', -1), '[0-9]+'), '') AS UNSIGNED) AS hari_maks
             FROM hasil_tarif h
             JOIN layanan l ON l.id_layanan = h.id_layanan
         ),
         per_ekspedisi AS (
             SELECT id_pencarian, id_ekspedisi, MIN(tarif) AS tarif_min, MIN(hari_maks) AS hari_min
             FROM tarif_hari
             GROUP BY id_pencarian, id_ekspedisi
         ),
         terbaik AS (
             SELECT id_pencarian, MIN(tarif_min) AS tarif_terbaik, MIN(hari_min) AS hari_terbaik
             FROM per_ekspedisi
             GROUP BY id_pencarian
         )
         SELECT e.kode_ekspedisi, e.nama_ekspedisi,
                COUNT(*)                                              AS muncul,
                SUM(pe.tarif_min = tb.tarif_terbaik)                  AS kali_termurah,
                COALESCE(SUM(pe.hari_min = tb.hari_terbaik), 0)       AS kali_tercepat,
                ROUND(AVG(pe.tarif_min / CEIL(p.berat_gram / 1000))) AS rata_per_kg
         FROM per_ekspedisi pe
         JOIN terbaik tb   ON tb.id_pencarian = pe.id_pencarian
         JOIN pencarian p  ON p.id_pencarian  = pe.id_pencarian
         JOIN ekspedisi e  ON e.id_ekspedisi  = pe.id_ekspedisi
         GROUP BY e.id_ekspedisi, e.kode_ekspedisi, e.nama_ekspedisi
         ORDER BY kali_termurah DESC, rata_per_kg ASC")->fetchAll();
}
