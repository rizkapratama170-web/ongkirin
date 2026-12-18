<?php
// ekspedisi.php - daftar ekspedisi yang dibandingkan Ongkirin!, beserta layanan dan statistiknya.
// Data dari database: ekspedisi (1) -> (N) layanan (1) -> (N) hasil_tarif.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/data_ekspedisi.php';
require_once __DIR__ . '/inc/fungsi_ekspedisi.php';
require_once __DIR__ . '/inc/fungsi_db.php';      // formatEstimasi()
require_once __DIR__ . '/inc/fungsi_barang.php';

$urut = (string) ($_GET['urut'] ?? 'murah');
if (!isset(URUTAN_EKSPEDISI[$urut])) { $urut = 'murah'; }

try {
    $daftar   = daftarEkspedisi($urut);
    $layanan  = layananPerEkspedisi();
    $ringkas  = ringkasanEkspedisi();
} catch (Throwable $ex) {
    error_log('Ongkirin ekspedisi gagal: ' . $ex->getMessage());
    tampilPesan('Data ekspedisi tidak dapat dibaca', ['Pastikan MySQL di XAMPP menyala dan database ongkirin sudah diimpor.'], 500);
}
$juara = null;
foreach ($daftar as $d) { if ((int) $d['kali_termurah'] > (int) ($juara['kali_termurah'] ?? 0)) { $juara = $d; } }

// aturan barang per ekspedisi: kode_ekspedisi => status => [aturan + nama jenis]
$aturanEks = [];
$mBarang = matriksAturan();
$namaJenis = array_column($mBarang['jenis'], 'nama_jenis', 'kode_jenis');
foreach ($mBarang['sel'] as $kodeJ => $perEks) {
    foreach ($perEks as $kodeE => $a) { $aturanEks[$kodeE][$a['status']][] = $a + ['nama_jenis' => $namaJenis[$kodeJ] ?? $kodeJ]; }
}

$judul = 'Ekspedisi';
$aktif = 'ekspedisi';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman ekspedisi">
    <p class="label-kecil">Ekspedisi</p>
    <h1>Kenali kurir yang kami bandingkan</h1>
    <p class="lead">Layanan setiap ekspedisi dan seberapa sering ia jadi pilihan termurah atau tercepat, dihitung dari semua pencarian di Ongkirin!</p>

    <div class="statistik kisi-4">
        <div class="kartu"><span class="stat-label">Ekspedisi</span><span class="stat-angka"><?= (int) $ringkas['ekspedisi'] ?></span><span class="sub">tercatat di database</span></div>
        <div class="kartu"><span class="stat-label">Jenis layanan</span><span class="stat-angka"><?= (int) $ringkas['layanan'] ?></span><span class="sub">REG, YES, HALU, dan lainnya</span></div>
        <div class="kartu"><span class="stat-label">Pencarian dianalisis</span><span class="stat-angka"><?= (int) $ringkas['pencarian'] ?></span><span class="sub">dari semua pengunjung</span></div>
        <div class="kartu"><span class="stat-label">Paling sering termurah</span><span class="stat-angka stat-nama"><?= $juara ? e(namaKurir($juara['kode_ekspedisi'])) : '-' ?></span><span class="sub"><?= $juara ? (int) $juara['kali_termurah'] . ' kali' : 'belum ada data' ?></span></div>
    </div>

    <?php if (!$daftar): ?>
        <div class="kartu kosong-riwayat">
            <h2>Belum ada data ekspedisi</h2>
            <p class="catatan">Daftar ekspedisi terisi otomatis setelah ada pencarian ongkir pertama.</p>
            <p><a class="tombol" href="index.php">Cek ongkir sekarang</a></p>
        </div>
    <?php else: ?>
        <nav class="kelompok jarak" aria-label="Urutkan ekspedisi">
            <span class="kontrol-judul">Urutkan</span>
            <?php foreach (URUTAN_EKSPEDISI as $kode => [$nama]): ?>
                <a class="chip" href="ekspedisi.php?urut=<?= e($kode) ?>"<?= $kode === $urut ? ' aria-current="true"' : '' ?>><?= e($nama) ?></a>
            <?php endforeach; ?>
        </nav>

        <ul class="daftar-ekspedisi">
            <?php foreach ($daftar as $i => $d):
                $kode = $d['kode_ekspedisi']; $logo = logoEkspedisi($kode);
                $muncul = (int) $d['muncul']; $layananIni = $layanan[(int) $d['id_ekspedisi']] ?? []; ?>
                <li class="kartu kartu-ekspedisi">
                    <div class="eks-kepala">
                        <?php if ($logo): ?>
                            <img class="eks-logo" src="<?= e($logo) ?>" alt="" width="56" height="56" loading="lazy">
                        <?php else: ?>
                            <span class="eks-inisial eks-warna-<?= $i % 3 ?>" aria-hidden="true"><?= e(mb_substr(namaKurir($kode), 0, 2)) ?></span>
                        <?php endif; ?>
                        <div>
                            <h2><?= e($d['nama_ekspedisi']) ?></h2>
                            <p class="catatan"><?= tautanEkspedisi($kode, 'Situs resmi') ?></p>
                        </div>
                        <?php if ($juara && $juara['id_ekspedisi'] === $d['id_ekspedisi']): ?><span class="pil pil-kecil eks-juara">Juara hemat</span><?php endif; ?>
                    </div>

                    <dl class="eks-angka">
                        <div><dt>Muncul</dt><dd><?= $muncul ?>&times;</dd></div>
                        <div><dt>Termurah</dt><dd><?= (int) $d['kali_termurah'] ?>&times;<?php if ($muncul): ?> <span class="sub"><?= round((int) $d['kali_termurah'] / $muncul * 100) ?>%</span><?php endif; ?></dd></div>
                        <div><dt>Tercepat</dt><dd><?= (int) $d['kali_tercepat'] ?>&times;<?php if ($muncul): ?> <span class="sub"><?= round((int) $d['kali_tercepat'] / $muncul * 100) ?>%</span><?php endif; ?></dd></div>
                        <div><dt>Rata-rata / kg</dt><dd><?= $d['rata_per_kg'] !== null ? e(rupiah((int) $d['rata_per_kg'])) : '-' ?></dd></div>
                    </dl>

                    <?php if ($muncul): ?>
                        <div class="eks-bilah" aria-hidden="true">
                            <span class="eks-bilah-murah" style="--isi: <?= round((int) $d['kali_termurah'] / $muncul * 100, 1) ?>%"></span>
                            <span class="eks-bilah-cepat" style="--isi: <?= round((int) $d['kali_tercepat'] / $muncul * 100, 1) ?>%"></span>
                        </div>
                    <?php endif; ?>

                    <p class="eks-judul-layanan"><?= count($layananIni) ?> layanan<?= $d['hari_tercepat'] !== null ? ' &middot; tercepat ' . e(estimasiTampil($d['hari_tercepat'] . ' day')) : '' ?></p>
                    <ul class="eks-layanan">
                        <?php foreach ($layananIni as $l): ?>
                            <li title="<?= e($l['deskripsi'] ?? '') ?>"><strong><?= e($l['kode_layanan']) ?></strong><?php if (!empty($l['deskripsi']) && $l['deskripsi'] !== $l['kode_layanan']): ?> <span><?= e($l['deskripsi']) ?></span><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if (!empty($aturanEks[$kode])): $ae = $aturanEks[$kode]; $tolak = $ae['tidak'] ?? []; ?>
                        <div class="eks-barang">
                            <p class="eks-judul-layanan">Aturan barang
                                <span class="eks-barang-hitung"><?= lencanaStatus('bisa', true) ?> <?= count($ae['bisa'] ?? []) ?>
                                <?= lencanaStatus('bersyarat', true) ?> <?= count($ae['bersyarat'] ?? []) ?>
                                <?= lencanaStatus('tidak', true) ?> <?= count($tolak) ?></span></p>
                            <?php if ($tolak): ?>
                                <p class="catatan">Tidak menerima: <?= e(implode(', ', array_map(fn($a) => mb_strtolower($a['nama_jenis']), $tolak))) ?>.</p>
                            <?php endif; ?>
                            <?php $sumberEks = []; foreach ($ae as $daftarSt) { foreach ($daftarSt as $a) { $sumberEks[$a['url_sumber']] = $a; } } ?>
                            <p class="catatan eks-sumber"><?php foreach ($sumberEks as $a): ?><a class="tautan-sumber" href="<?= e($a['url_sumber']) ?>" target="_blank" rel="noopener noreferrer"><?= e($a['nama_sumber']) ?><span aria-hidden="true"> &#8599;</span></a> <?php endforeach; ?>
                                &middot; <a href="barang.php">Panduan barang</a></p>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <link rel="stylesheet" href="assets/barang.css?v=<?= (int) @filemtime(__DIR__ . '/assets/barang.css') ?>">
        <p class="catatan">Termurah dan tercepat dihitung per pencarian: bila dua ekspedisi seri, keduanya dihitung. Rata-rata per kg memakai layanan termurah ekspedisi itu di setiap pencarian. Tarif asli dapat berubah sewaktu-waktu.</p>
    <?php endif; ?>

    <div class="baris-aksi"><a class="tombol tombol-besar" href="index.php">Bandingkan ongkir sekarang</a></div>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
