<?php
// 404.php - halaman "tidak ditemukan" bertema Ongkirin!
// Dipasang lewat .htaccess:  ErrorDocument 404 /ongkirin/404.php
// (di hosting yang websitenya langsung di domain utama, ubah menjadi  ErrorDocument 404 /404.php)
require_once __DIR__ . '/inc/helper.php';
http_response_code(404);

// alamat seperti /ongkirin/a/b/c membuat tautan relatif (assets/...) salah arah,
// jadi tambahkan <base> yang menunjuk ke folder website
$dasar = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
$alamatIni = htmlspecialchars(strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '#'), ENT_QUOTES);
ob_start(function ($html) use ($dasar, $alamatIni) {
    $html = preg_replace('~<head>~i', '<head><base href="' . htmlspecialchars($dasar, ENT_QUOTES) . '">', $html, 1);
    return str_replace('href="#', 'href="' . $alamatIni . '#', $html);   // tautan #... tetap di halaman ini
});

$judul = 'Halaman tidak ditemukan';
$aktif = '';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman nyasar">
    <div class="nyasar-gambar" aria-hidden="true">
        <span class="nyasar-angka">4<span class="nyasar-o"></span>4</span>
        <span class="nyasar-truk"></span>
        <span class="nyasar-jalan"></span>
    </div>
    <p class="label-kecil">Error 404</p>
    <h1>Waduh, paketnya nyasar!</h1>
    <p class="lead">Halaman yang kamu cari tidak ada di rute kami. Mungkin alamatnya salah ketik, atau halamannya sudah pindah.</p>
    <div class="baris-aksi">
        <a class="tombol tombol-besar" href="index.php">Kembali ke Beranda</a>
        <a class="tombol tombol-sekunder" href="riwayat.php">Lihat riwayat</a>
    </div>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
