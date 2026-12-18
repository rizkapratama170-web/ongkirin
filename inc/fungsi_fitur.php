<?php
// fungsi_fitur.php - tiga fitur tambahan Ongkirin!
//   1. Berat volumetrik   : berat yang ditagih kurir = yang lebih besar antara berat timbang dan (P x L x T / 6000)
//   2. Cache tarif        : rute + berat yang sama sudah dicari hari ini -> salin dari database, tanpa memanggil API
//                           (juga dipakai sebagai cadangan bila API gagal / jatah habis)
//   3. Rekomendasi "Paling pas" : termurah di antara layanan yang sampai paling lama 2 hari
// Tidak mengubah struktur database (tetap 5 tabel yang sama).
require_once __DIR__ . '/koneksi.php';

const PEMBAGI_VOLUMETRIK = 6000;   // standar umum ekspedisi darat Indonesia (cm3 per kg)
const BATAS_HARI_PAS     = 2;      // "paling pas" = sampai paling lama 2 hari
const CADANGAN_HARI      = 7;      // bila API gagal, boleh memakai tarif tersimpan maksimal 7 hari

/* ===================== 1. BERAT VOLUMETRIK ===================== */

/**
 * Membaca panjang, lebar, tinggi (cm) dari array input (GET/POST).
 * Mengembalikan [p, l, t] bila ketiganya terisi benar, null bila semuanya kosong,
 * atau string pesan galat bila diisi sebagian / tidak valid.
 */
function bacaUkuran(array $sumber)
{
    $mentah = [trim((string) ($sumber['p'] ?? '')), trim((string) ($sumber['l'] ?? '')), trim((string) ($sumber['t'] ?? ''))];
    if ($mentah === ['', '', '']) { return null; }
    if (in_array('', $mentah, true)) { return 'Ukuran paket harus diisi lengkap (panjang, lebar, tinggi) atau dikosongkan semua.'; }
    $ukuran = [];
    foreach ($mentah as $v) {
        $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 300]]);
        if (!$n) { return 'Panjang, lebar, dan tinggi berupa bilangan bulat 1 sampai 300 cm.'; }
        $ukuran[] = $n;
    }
    return $ukuran;
}

/** P x L x T (cm) / 6000 -> gram, dibulatkan ke atas. Contoh 30 x 20 x 15 = 1.500 gram. */
function beratVolumetrik(array $ukuran): int
{
    return (int) ceil($ukuran[0] * $ukuran[1] * $ukuran[2] / PEMBAGI_VOLUMETRIK * 1000);
}

/**
 * Berat yang dipakai untuk menghitung ongkir.
 * Mengembalikan ['tagih' => gram, 'timbang' => gram, 'volume' => gram|null, 'ukuran' => [p,l,t]|null, 'pakai_volume' => bool]
 */
function beratTagih(int $beratTimbang, ?array $ukuran): array
{
    $volume = $ukuran ? beratVolumetrik($ukuran) : null;
    $pakai  = $volume !== null && $volume > $beratTimbang;
    return ['tagih' => $pakai ? $volume : $beratTimbang, 'timbang' => $beratTimbang,
            'volume' => $volume, 'ukuran' => $ukuran, 'pakai_volume' => $pakai];
}

/* ===================== 2. CACHE TARIF ===================== */

/**
 * Q14: cari pencarian lain dengan rute dan berat yang sama yang punya hasil tarif.
 * $hariIniSaja = true  -> hanya yang dicari hari ini (cache normal)
 * $hariIniSaja = false -> sampai CADANGAN_HARI hari ke belakang (cadangan saat API gagal)
 * Mengembalikan ['id_pencarian' => .., 'tanggal_pencarian' => ..] atau null.
 */
function cariTarifTersimpan(int $idAsal, int $idTujuan, int $beratGram, bool $hariIniSaja = true): ?array
{
    $syaratWaktu = $hariIniSaja
        ? 'DATE(p.tanggal_pencarian) = CURDATE()'
        : 'p.tanggal_pencarian >= NOW() - INTERVAL ' . CADANGAN_HARI . ' DAY';
    $st = db()->prepare(
        "SELECT p.id_pencarian, p.tanggal_pencarian
         FROM pencarian p
         WHERE p.id_lokasi_asal = :a AND p.id_lokasi_tujuan = :t AND p.berat_gram = :b
           AND $syaratWaktu
           AND EXISTS (SELECT 1 FROM hasil_tarif h WHERE h.id_pencarian = p.id_pencarian)
         ORDER BY p.tanggal_pencarian DESC, p.id_pencarian DESC
         LIMIT 1");
    $st->execute([':a' => $idAsal, ':t' => $idTujuan, ':b' => $beratGram]);
    return $st->fetch() ?: null;
}

/**
 * Q15: salin satu pencarian lama menjadi pencarian baru (milik pengunjung yang sedang mencari),
 * lengkap dengan semua hasil tarifnya, memakai INSERT ... SELECT dalam satu transaksi.
 * Mengembalikan id_pencarian yang baru.
 */
function salinPencarian(int $idSumber): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO pencarian (id_lokasi_asal, id_lokasi_tujuan, berat_gram)
             SELECT id_lokasi_asal, id_lokasi_tujuan, berat_gram FROM pencarian WHERE id_pencarian = :s');
        $st->execute([':s' => $idSumber]);
        $idBaru = (int) $pdo->lastInsertId();

        $st = $pdo->prepare(
            'INSERT INTO hasil_tarif (id_pencarian, id_layanan, tarif, estimasi)
             SELECT :baru, id_layanan, tarif, estimasi FROM hasil_tarif WHERE id_pencarian = :s');
        $st->execute([':baru' => $idBaru, ':s' => $idSumber]);

        $pdo->commit();
        return $idBaru;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* ===================== 3. REKOMENDASI "PALING PAS" ===================== */

/** "1-2 day" -> 2 (batas atas hari); tanpa angka -> null */
function hariMaksimal(?string $etd): ?int
{
    if (!preg_match_all('/\d+/', (string) $etd, $m)) { return null; }
    return max(array_map('intval', $m[0]));
}

/**
 * Pilih layanan "paling pas" dari baris hasil (format ambilHasil()).
 * Aturan 1: termurah di antara layanan yang sampai paling lama BATAS_HARI_PAS hari (seri: yang lebih cepat).
 * Aturan 2 (bila tidak ada yang secepat itu): nilai seimbang = 50% harga + 50% waktu (dinormalkan 0..1).
 * Mengembalikan ['baris' => .., 'alasan' => teks] atau null bila tidak ada estimasi sama sekali.
 */
function pilihPalingPas(array $baris): ?array
{
    $adaEstimasi = array_values(array_filter($baris, function ($b) { return hariMaksimal($b['estimasi']) !== null; }));
    if (!$adaEstimasi) { return null; }

    $cepat = array_values(array_filter($adaEstimasi, function ($b) { return hariMaksimal($b['estimasi']) <= BATAS_HARI_PAS; }));
    if ($cepat) {
        usort($cepat, function ($x, $y) {
            return [(int) $x['tarif'], hariMaksimal($x['estimasi'])] <=> [(int) $y['tarif'], hariMaksimal($y['estimasi'])];
        });
        return ['baris' => $cepat[0], 'alasan' => 'Termurah di antara yang sampai maksimal ' . BATAS_HARI_PAS . ' hari'];
    }

    $tarif = array_map(function ($b) { return (int) $b['tarif']; }, $adaEstimasi);
    $hari  = array_map(function ($b) { return hariMaksimal($b['estimasi']); }, $adaEstimasi);
    $rentangT = max(max($tarif) - min($tarif), 1);
    $rentangH = max(max($hari) - min($hari), 1);
    $terbaik = null; $nilaiTerbaik = INF;
    foreach ($adaEstimasi as $i => $b) {
        $nilai = 0.5 * ($tarif[$i] - min($tarif)) / $rentangT + 0.5 * ($hari[$i] - min($hari)) / $rentangH;
        if ($nilai < $nilaiTerbaik) { $nilaiTerbaik = $nilai; $terbaik = $b; }
    }
    return ['baris' => $terbaik, 'alasan' => 'Paling seimbang antara harga dan waktu'];
}
