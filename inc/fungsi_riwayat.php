<?php
// fungsi_riwayat.php - fungsi database untuk halaman Riwayat dan hak akses per pengunjung.
// Parameter $token: token pengunjung (riwayat pribadi). null = tanpa penyaringan (untuk admin nanti).
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/admin_auth.php';

/** Potongan WHERE untuk menyaring per pengunjung. */
function _syaratToken(?string $token, string $alias = 'p'): string
{
    return $token === null ? '1=1' : $alias . '.token_pengunjung = :token';
}
function _ikatToken(PDOStatement $st, ?string $token): void
{
    if ($token !== null) { $st->bindValue(':token', $token, PDO::PARAM_STR); }
}

/** Menandai pencarian yang baru disimpan sebagai milik pengunjung ini. */
function tandaiPencarian(int $idPencarian, string $token): void
{
    $st = db()->prepare('UPDATE pencarian SET token_pengunjung = :t WHERE id_pencarian = :id');
    $st->execute([':t' => $token, ':id' => $idPencarian]);
}

/** Boleh melihat hasil pencarian ini? Pemiliknya (token cocok) atau admin. */
function bolehLihatPencarian(int $idPencarian): bool
{
    if (adminAktif()) { return true; }                 // admin boleh membuka hasil siapa pun
    require_once __DIR__ . '/pengunjung.php';
    $t = tokenPengunjungAda();
    if ($t === null) { return false; }
    $st = db()->prepare('SELECT 1 FROM pencarian WHERE id_pencarian = :id AND token_pengunjung = :t');
    $st->execute([':id' => $idPencarian, ':t' => $t]);
    return (bool) $st->fetchColumn();
}

function hitungRiwayat(?string $token): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM pencarian p WHERE ' . _syaratToken($token));
    _ikatToken($st, $token); $st->execute();
    return (int) $st->fetchColumn();
}

/** Q8 (halaman + milik pengunjung): pencarian terbaru lebih dulu, dengan jumlah opsi dan tarif termurah. */
function ambilRiwayatHalaman(int $batas, int $offset, ?string $token): array
{
    $st = db()->prepare(
        'SELECT p.id_pencarian, la.label AS asal, lt.label AS tujuan, p.berat_gram, p.tanggal_pencarian,
                COUNT(h.id_hasil) AS jumlah_opsi, MIN(h.tarif) AS tarif_termurah
         FROM pencarian p
         JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
         JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
         LEFT JOIN hasil_tarif h ON h.id_pencarian = p.id_pencarian
         WHERE ' . _syaratToken($token) . '
         GROUP BY p.id_pencarian, la.label, lt.label, p.berat_gram, p.tanggal_pencarian
         ORDER BY p.tanggal_pencarian DESC, p.id_pencarian DESC
         LIMIT ' . max(1, $batas) . ' OFFSET ' . max(0, $offset));
    _ikatToken($st, $token); $st->execute();
    return $st->fetchAll();
}

/** Q10 (milik pengunjung): rute yang paling sering dicari. */
function rutePopuler(int $maks, ?string $token): array
{
    $st = db()->prepare(
        'SELECT la.label AS asal, lt.label AS tujuan, COUNT(*) AS jumlah_pencarian
         FROM pencarian p
         JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
         JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
         WHERE ' . _syaratToken($token) . '
         GROUP BY la.label, lt.label
         ORDER BY jumlah_pencarian DESC, asal ASC
         LIMIT ' . max(1, $maks));
    _ikatToken($st, $token); $st->execute();
    return $st->fetchAll();
}

/** Detail satu pencarian milik pengunjung (null bila bukan miliknya / tidak ada). */
function pencarianMilik(int $id, ?string $token): ?array
{
    $st = db()->prepare(
        'SELECT p.id_pencarian, la.label AS asal, lt.label AS tujuan, p.berat_gram, p.tanggal_pencarian
         FROM pencarian p
         JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
         JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
         WHERE p.id_pencarian = :id AND ' . _syaratToken($token));
    $st->bindValue(':id', $id, PDO::PARAM_INT); _ikatToken($st, $token); $st->execute();
    return $st->fetch() ?: null;
}

/** Q12 (milik pengunjung): hapus satu riwayat; hasil_tarif ikut terhapus (ON DELETE CASCADE). */
function hapusRiwayatMilik(int $id, ?string $token): bool
{
    $st = db()->prepare('DELETE p FROM pencarian p WHERE p.id_pencarian = :id AND ' . _syaratToken($token));
    $st->bindValue(':id', $id, PDO::PARAM_INT); _ikatToken($st, $token); $st->execute();
    return $st->rowCount() > 0;
}

/** Q13 (milik pengunjung): hapus semua riwayat pengunjung ini. Mengembalikan jumlah yang dihapus. */
function hapusSemuaRiwayat(?string $token): int
{
    $st = db()->prepare('DELETE p FROM pencarian p WHERE ' . _syaratToken($token));
    _ikatToken($st, $token); $st->execute();
    return $st->rowCount();
}
