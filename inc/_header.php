<?php
// _header.php - bagian atas semua halaman (navbar). Set $judul dan $aktif sebelum require.
require_once __DIR__ . '/helper.php';
$judul = $judul ?? 'Ongkirin!';
$aktif = $aktif ?? '';
$menu = [
    'beranda' => ['index.php',   'Beranda'],
    'ekspedisi' => ['ekspedisi.php', 'Ekspedisi'],
    'riwayat' => ['riwayat.php', 'Riwayat'],
    'tentang' => ['tentang.php', 'Tentang'],
];
require_once __DIR__ . '/admin_auth.php';
if (adminAktif()) { $menu['admin'] = ['admin_dasbor.php', 'Admin']; }   // hanya tampil untuk admin
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Ongkirin!</title>
    <meta name="description" content="Bingung pilih ekspedisi? Bandingkan semuanya di Ongkirin!">
    <meta name="theme-color" content="#131313ff">
    <?php require __DIR__ . '/_meta.php'; ?>
    <script>try{var t=localStorage.getItem('ongkirin-tema');if(t)document.documentElement.setAttribute('data-tema',t)}catch(e){}if(!('onpagereveal' in window)&&!(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches))document.documentElement.classList.add('tanpa-vt')</script>
    <!-- tampilan: rute-malam -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body>
<a class="lewati" href="#konten">Lewati ke konten</a>
<header class="nav">
    <div class="wadah nav-isi">
        <a class="merek" href="index.php">Ongkirin<span>!</span></a>
        <nav aria-label="Menu utama">
            <ul>
                <?php foreach ($menu as $kode => [$url, $nama]): ?>
                    <li><a href="<?= e($url) ?>"<?= $kode === $aktif ? ' aria-current="page"' : '' ?>><?= e($nama) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</header>
<main id="konten">
