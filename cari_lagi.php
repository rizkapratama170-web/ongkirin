<?php
// cari_lagi.php - tombol "Cari lagi" di Riwayat: bandingkan ulang rute dan berat yang sama tanpa mengetik ulang.
// Alurnya memakai hasil.php yang sama persis (cache hari ini, cadangan bila API gagal, simpan, masuk riwayat),
// hanya saja pilihan lokasi diambil dari pencarian lama di database, bukan dari pilih.php.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/koneksi.php';
require_once __DIR__ . '/inc/fungsi_riwayat.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: riwayat.php'); exit; }

// hanya dari halaman Ongkirin sendiri
$asalKiriman = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($asalKiriman !== '' && parse_url($asalKiriman, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
    http_response_code(403); exit('Kiriman ditolak.');
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id || !bolehLihatPencarian((int) $id)) {
    tampilPesan('Pencarian tidak ditemukan', ['Pencarian ini tidak ada di riwayat browser ini.'], 404, 'riwayat.php', 'Kembali ke Riwayat');
}

// Q17: rute dan berat pencarian lama beserta label lokasinya
$st = db()->prepare(
    'SELECT p.id_lokasi_asal, p.id_lokasi_tujuan, p.berat_gram,
            la.label AS label_asal, la.kode_pos AS pos_asal, lt.label AS label_tujuan, lt.kode_pos AS pos_tujuan
     FROM pencarian p
     JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
     JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
     WHERE p.id_pencarian = :id');
$st->execute([':id' => $id]);
$lama = $st->fetch();
if (!$lama) { tampilPesan('Pencarian tidak ditemukan', ['Data pencarian ini sudah tidak ada.'], 404, 'riwayat.php', 'Kembali ke Riwayat'); }

// tombol "Tukar arah" di halaman Hasil: asal dan tujuan dibalik
if (!empty($_POST['tukar'])) {
    [$lama['id_lokasi_asal'], $lama['id_lokasi_tujuan']] = [$lama['id_lokasi_tujuan'], $lama['id_lokasi_asal']];
    [$lama['label_asal'], $lama['label_tujuan']] = [$lama['label_tujuan'], $lama['label_asal']];
    [$lama['pos_asal'], $lama['pos_tujuan']] = [$lama['pos_tujuan'], $lama['pos_asal']];
}

// isi "pilihan lokasi" seperti yang biasanya dibuat pilih.php, lalu jalankan hasil.php
session_start(['cookie_httponly' => true]);
$_SESSION['pilihan'] = [
    'asal'   => [(int) $lama['id_lokasi_asal']   => ['label' => $lama['label_asal'],   'zip' => $lama['pos_asal']]],
    'tujuan' => [(int) $lama['id_lokasi_tujuan'] => ['label' => $lama['label_tujuan'], 'zip' => $lama['pos_tujuan']]],
    'waktu'  => time(),
];
session_write_close();

$barangLama = preg_match('/^[a-z_]{1,30}$/', (string) ($_POST['barang'] ?? '')) ? (string) $_POST['barang'] : '';
$_POST = ['asal_id' => (int) $lama['id_lokasi_asal'], 'tujuan_id' => (int) $lama['id_lokasi_tujuan'], 'berat' => (int) $lama['berat_gram'], 'barang' => $barangLama];
require __DIR__ . '/hasil.php';
