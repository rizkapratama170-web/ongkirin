<?php
// masukan.php - menerima kiriman "Kotak masukan" dari footer, lalu kembali ke halaman asal (Post/Redirect/Get).
// Tanpa JavaScript. Perlindungan: kolom jebakan bot, cek asal kiriman, batas 5 kiriman per jam.
require_once __DIR__ . '/inc/fungsi_masukan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$kembali = (string) ($_POST['kembali'] ?? '');
$pergi = function (string $status) use ($kembali) {
    header('Location: ' . urlKembaliMasukan($kembali, $status), true, 303);
    exit;
};

// kiriman dari situs lain ditolak
$asal = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($asal !== '' && parse_url($asal, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
    http_response_code(403); exit('Kiriman ditolak.');
}

// kolom jebakan: manusia tidak melihatnya, bot biasanya mengisinya. Pura-pura berhasil.
if (trim((string) ($_POST['situs'] ?? '')) !== '') { $pergi('terkirim'); }

$jenis = (string) ($_POST['jenis'] ?? 'saran');
if (!isset(JENIS_MASUKAN[$jenis])) { $jenis = 'lainnya'; }
$pesan = trim(preg_replace('/[^\P{C}\n]+/u', '', (string) ($_POST['pesan'] ?? '')));   // buang karakter kendali
$panjang = mb_strlen($pesan);
if ($panjang < MASUKAN_MIN || $panjang > MASUKAN_MAKS) { $pergi('pendek'); }

if (!bolehKirimMasukan()) { $pergi('batas'); }

$halaman = (string) (parse_url($kembali, PHP_URL_PATH) ?: '');
$pergi(simpanMasukan($jenis, $pesan, basename($halaman) ?: 'index.php') ? 'terkirim' : 'gagal');
