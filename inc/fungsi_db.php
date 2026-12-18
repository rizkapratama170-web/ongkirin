<?php
// fungsi_db.php - fungsi yang menyimpan dan membaca data (query ada di query_ongkirin.sql)
require_once __DIR__ . '/koneksi.php';

/** Q1: simpan/perbarui lokasi (data dari API: id, label, zip_code) */
function simpanLokasi(array $lok): void
{
    $st = db()->prepare(
        'INSERT INTO lokasi (id_lokasi, label, kode_pos) VALUES (:id, :label, :pos)
         ON DUPLICATE KEY UPDATE label = VALUES(label), kode_pos = VALUES(kode_pos)');
    $st->execute([
        ':id'    => (int) $lok['id'],
        ':label' => (string) $lok['label'],
        ':pos'   => isset($lok['zip_code']) ? (string) $lok['zip_code'] : null,
    ]);
}

/** Q2: simpan ekspedisi, kembalikan id_ekspedisi */
function simpanEkspedisi(string $kode, string $nama): int
{
    $st = db()->prepare(
        'INSERT INTO ekspedisi (kode_ekspedisi, nama_ekspedisi) VALUES (:kode, :nama)
         ON DUPLICATE KEY UPDATE nama_ekspedisi = VALUES(nama_ekspedisi),
                                 id_ekspedisi = LAST_INSERT_ID(id_ekspedisi)');
    $st->execute([':kode' => $kode, ':nama' => $nama]);
    return (int) db()->lastInsertId();
}

/** Q3: simpan layanan, kembalikan id_layanan */
function simpanLayanan(int $idEkspedisi, string $kode, ?string $deskripsi): int
{
    $st = db()->prepare(
        'INSERT INTO layanan (id_ekspedisi, kode_layanan, deskripsi) VALUES (:e, :kode, :desk)
         ON DUPLICATE KEY UPDATE deskripsi = VALUES(deskripsi),
                                 id_layanan = LAST_INSERT_ID(id_layanan)');
    $st->execute([':e' => $idEkspedisi, ':kode' => $kode, ':desk' => $deskripsi]);
    return (int) db()->lastInsertId();
}

/**
 * Q4 + Q5: simpan satu pencarian beserta semua hasil tarifnya.
 * Memakai TRANSAKSI: kalau satu langkah gagal, semuanya dibatalkan (tidak ada data setengah jadi).
 * $asal/$tujuan = baris lokasi dari API; $barisTarif = data[] dari API.
 * Mengembalikan id_pencarian.
 */
function simpanPencarianLengkap(array $asal, array $tujuan, int $beratGram, array $barisTarif): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        simpanLokasi($asal);
        simpanLokasi($tujuan);

        $st = $pdo->prepare(
            'INSERT INTO pencarian (id_lokasi_asal, id_lokasi_tujuan, berat_gram) VALUES (:a, :t, :b)');
        $st->execute([':a' => (int) $asal['id'], ':t' => (int) $tujuan['id'], ':b' => $beratGram]);
        $idPencarian = (int) $pdo->lastInsertId();

        $stHasil = $pdo->prepare(
            'INSERT INTO hasil_tarif (id_pencarian, id_layanan, tarif, estimasi)
             VALUES (:p, :l, :tarif, :etd)
             ON DUPLICATE KEY UPDATE tarif = VALUES(tarif), estimasi = VALUES(estimasi)');
        foreach ($barisTarif as $r) {
            $idEkspedisi = simpanEkspedisi((string) $r['code'], (string) $r['name']);
            $idLayanan   = simpanLayanan($idEkspedisi, (string) $r['service'], $r['description'] ?? null);
            $stHasil->execute([
                ':p'     => $idPencarian,
                ':l'     => $idLayanan,
                ':tarif' => (int) $r['cost'],
                ':etd'   => isset($r['etd']) ? (string) $r['etd'] : null,
            ]);
        }
        $pdo->commit();
        return $idPencarian;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Q6: hasil perbandingan satu pencarian, termurah dulu */
function ambilHasil(int $idPencarian): array
{
    $st = db()->prepare(
        'SELECT e.kode_ekspedisi, e.nama_ekspedisi, l.kode_layanan, l.deskripsi, h.tarif, h.estimasi
         FROM hasil_tarif h
         JOIN layanan l   ON l.id_layanan   = h.id_layanan
         JOIN ekspedisi e ON e.id_ekspedisi = l.id_ekspedisi
         WHERE h.id_pencarian = :id
         ORDER BY h.tarif ASC, e.nama_ekspedisi ASC');
    $st->execute([':id' => $idPencarian]);
    return $st->fetchAll();
}

/** Q7: kepala halaman hasil (rute, berat, tanggal) */
function ambilPencarian(int $idPencarian): ?array
{
    $st = db()->prepare(
        'SELECT p.id_pencarian, la.label AS asal, lt.label AS tujuan, p.berat_gram, p.tanggal_pencarian
         FROM pencarian p
         JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
         JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
         WHERE p.id_pencarian = :id');
    $st->execute([':id' => $idPencarian]);
    return $st->fetch() ?: null;
}

/** Q8: 20 pencarian terakhir untuk halaman riwayat */
function ambilRiwayat(): array
{
    return db()->query(
        'SELECT p.id_pencarian, la.label AS asal, lt.label AS tujuan, p.berat_gram,
                p.tanggal_pencarian, COUNT(h.id_hasil) AS jumlah_opsi, MIN(h.tarif) AS tarif_termurah
         FROM pencarian p
         JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
         JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
         LEFT JOIN hasil_tarif h ON h.id_pencarian = p.id_pencarian
         GROUP BY p.id_pencarian, la.label, lt.label, p.berat_gram, p.tanggal_pencarian
         ORDER BY p.tanggal_pencarian DESC
         LIMIT 20')->fetchAll();
}

/** Q12: hapus satu riwayat (hasil_tarif ikut terhapus oleh ON DELETE CASCADE) */
function hapusRiwayat(int $idPencarian): bool
{
    $st = db()->prepare('DELETE FROM pencarian WHERE id_pencarian = :id');
    $st->execute([':id' => $idPencarian]);
    return $st->rowCount() > 0;
}

/**
 * Urutkan hasil di PHP: 'termurah' (default) atau 'tercepat'.
 * Format etd dari API: "3 day", "1-2 day", "0 day".
 * Tercepat = batas atas estimasi dulu (agar "1 hari" mengalahkan "1-2 hari"),
 * lalu batas bawah, lalu tarif termurah.
 */
function urutkanHasil(array $baris, string $mode = 'termurah'): array
{
    $hari = function (?string $etd): array {
        if (!preg_match_all('/\d+/', (string) $etd, $m)) {
            return [PHP_INT_MAX, PHP_INT_MAX];            // tanpa angka -> paling akhir
        }
        $n = array_map('intval', $m[0]);
        return [max($n), min($n)];
    };
    usort($baris, function ($x, $y) use ($mode, $hari) {
        if ($mode === 'tercepat') {
            return [...$hari($x['estimasi']), $x['tarif']] <=> [...$hari($y['estimasi']), $y['tarif']];
        }
        return $x['tarif'] <=> $y['tarif'];
    });
    return $baris;
}

/** Estimasi dari API berbahasa Inggris ("3 day", "1-2 day"); tampilkan dalam bahasa Indonesia. */
function formatEstimasi(?string $etd): string
{
    if ($etd === null || trim($etd) === '') { return '-'; }
    return trim(preg_replace('/\bdays?\b/i', 'hari', $etd));
}

/** Label dari API kadang diawali "-, " (kelurahan kosong). Data asli tetap disimpan utuh; ini hanya untuk tampilan. */
function tampilLabel(string $label): string
{
    return preg_replace('/^-,\s*/', '', $label);
}

/** Q9: saran lokasi dari data yang sudah tersimpan (tanpa memanggil API, hemat jatah hit) */
function cariLokasiTersimpan(string $kata, int $batas = 5): array
{
    // escape karakter khusus LIKE agar "%" dan "_" yang diketik pengguna dianggap huruf biasa
    $kata = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kata);
    $st = db()->prepare(
        'SELECT id_lokasi, label, kode_pos FROM lokasi WHERE label LIKE :pola ORDER BY label LIMIT ' . (int) $batas);
    $st->execute([':pola' => '%' . $kata . '%']);
    return $st->fetchAll();
}
