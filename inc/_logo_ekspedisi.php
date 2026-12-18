<?php
// _logo_ekspedisi.php - deretan logo ekspedisi yang ada di tabel ekspedisi.
// Sertakan di Beranda, tepat sebelum footer, dengan:  require __DIR__ . '/_logo_ekspedisi.php';
require_once __DIR__ . '/data_ekspedisi.php';
require_once __DIR__ . '/koneksi.php';

$daftarEkspedisi = [];
try {
    $daftarEkspedisi = db()->query('SELECT kode_ekspedisi, nama_ekspedisi FROM ekspedisi ORDER BY nama_ekspedisi')->fetchAll();
} catch (Throwable $ex) {
    // database bermasalah: bagian ini disembunyikan saja
}
if (!$daftarEkspedisi) { return; }
?>
<section class="logo-ekspedisi" aria-labelledby="judul-logo-ekspedisi">
    <div class="wadah">
        <h2 id="judul-logo-ekspedisi">Ekspedisi yang kami bandingkan</h2>
        <p class="logo-keterangan">Klik untuk membuka situs resminya.</p>
        <ul class="daftar-logo">
            <?php foreach ($daftarEkspedisi as $x):
                $kode = (string) $x['kode_ekspedisi'];
                $nama = namaSingkatEkspedisi($kode, (string) $x['nama_ekspedisi']);
                $logo = logoEkspedisi($kode);
                $url  = situsEkspedisi($kode); ?>
                <li>
                    <?php if ($url): ?>
                        <a class="logo-item" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($nama) ?> (situs resmi, tab baru)">
                    <?php else: ?>
                        <span class="logo-item">
                    <?php endif; ?>
                    <?php if ($logo): ?>
                        <img src="<?= e($logo) ?>" alt="<?= e($nama) ?>" height="32" loading="lazy">
                    <?php else: ?>
                        <span class="logo-titik" aria-hidden="true"></span><span class="logo-nama"><?= e($nama) ?></span>
                    <?php endif; ?>
                    <?php if ($url): ?></a><?php else: ?></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
