<?php
// _meta.php - favicon dan pratinjau tautan (WhatsApp, Telegram, Facebook, X, LinkedIn).
// Dipanggil dari _header.php di dalam <head>. Memakai $judul dari halaman bila ada.
// Gambar ada di assets/ikon/. Alamat lengkap (https://domain/...) dihitung otomatis,
// jadi tetap benar di localhost maupun setelah di-hosting.
$https    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$host     = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$folder   = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$akarUrl  = ($https ? 'https://' : 'http://') . $host . $folder . '/';
$halamanUrl = ($https ? 'https://' : 'http://') . $host . strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
$judulOg  = (isset($judul) && $judul !== 'Ongkirin!') ? $judul . ' | Ongkirin!' : 'Ongkirin! - Bandingkan ongkir 10 ekspedisi sekaligus';
$deskOg   = $deskripsi ?? 'Bandingkan tarif dan estimasi pengiriman dari 10 ekspedisi sekaligus. Temukan yang termurah, tercepat, dan paling pas. Gratis, tanpa login.';
?>
    <link rel="icon" href="<?= e($akarUrl) ?>assets/ikon/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="<?= e($akarUrl) ?>assets/ikon/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="<?= e($akarUrl) ?>assets/ikon/apple-touch-icon.png">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Ongkirin!">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="<?= e($judulOg) ?>">
    <meta property="og:description" content="<?= e($deskOg) ?>">
    <meta property="og:url" content="<?= e($halamanUrl) ?>">
    <meta property="og:image" content="<?= e($akarUrl) ?>assets/ikon/og-ongkirin.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Ongkirin! - bandingkan ongkir: termurah, tercepat, paling pas">
    <meta name="twitter:card" content="summary_large_image">
