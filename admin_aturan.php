<?php
// admin_aturan.php - kelola aturan jenis barang per ekspedisi beserta sumbernya.
// Semua admin bisa melihat; hanya admin utama yang bisa mengubah status, catatan, dan sumber.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/admin_auth.php';
require_once __DIR__ . '/inc/fungsi_barang.php';

wajibAdmin();
$csrf  = tokenCsrfAdmin();
$boleh = adminUtama();
$fEks   = preg_match('/^[a-z]{2,15}$/', (string) ($_GET['eks'] ?? '')) ? (string) $_GET['eks'] : '';
$fJenis = cariJenisBarang($_GET['jenis'] ?? '')['kode_jenis'] ?? '';
$kembali = 'admin_aturan.php' . (($q = http_build_query(array_filter(['eks' => $fEks, 'jenis' => $fJenis]))) ? '?' . $q : '');
$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfAdminValid($_POST['csrf'] ?? null)) {
        tampilPesan('Sesi kedaluwarsa', ['Muat ulang halaman lalu coba lagi.'], 400, 'admin_aturan.php', 'Kembali');
    }
    if (!$boleh) {
        tampilPesan('Hanya admin utama', ['Admin pembantu hanya bisa melihat aturan barang.'], 403, 'admin_aturan.php', 'Kembali');
    }
    $aksi = (string) ($_POST['aksi'] ?? '');
    $pesan = '';
    if ($aksi === 'aturan') {
        $g = ubahAturan((int) ($_POST['id_aturan'] ?? 0), (string) ($_POST['status'] ?? ''), (string) ($_POST['catatan'] ?? ''), (int) ($_POST['id_sumber'] ?? 0));
        $g ? $galat[] = $g : $pesan = 'Aturan disimpan.';
    } elseif ($aksi === 'sumber') {
        $g = ubahSumberAturan((int) ($_POST['id_sumber'] ?? 0), (string) ($_POST['nama'] ?? ''), (string) ($_POST['url'] ?? ''),
                              (string) ($_POST['jenis_sumber'] ?? ''), (string) ($_POST['tanggal'] ?? ''));
        $g ? $galat[] = $g : $pesan = 'Sumber disimpan.';
    } else {
        $galat[] = 'Aksi tidak dikenali.';
    }
    if (!$galat) {
        $_SESSION['flash_aturan'] = $pesan;
        header('Location: ' . $kembali . ($aksi === 'sumber' ? '#sumber' : ''), true, 303);
        exit;
    }
}

$flash = $_SESSION['flash_aturan'] ?? '';
unset($_SESSION['flash_aturan']);
$jenis   = daftarJenisBarang();
$sumber  = daftarSumberAturan();
$aturan  = semuaAturanAdmin($fEks, $fJenis);
$semuaEks = [];
foreach (semuaAturanAdmin() as $a) { $semuaEks[$a['kode_ekspedisi']] = $a['nama_ekspedisi']; }
asort($semuaEks);

$judul = 'Aturan barang';
$aktif = 'admin';
require __DIR__ . '/inc/_header.php';
?>
<link rel="stylesheet" href="assets/barang.css?v=<?= (int) @filemtime(__DIR__ . '/assets/barang.css') ?>">
<section class="wadah halaman admin-aturan">
    <p class="label-kecil">Admin &middot; <?= e(namaAdmin()) ?></p>
    <h1>Aturan jenis barang</h1>
    <p class="lead">Status tiap jenis barang di tiap ekspedisi, tampil di halaman Hasil, Ekspedisi, dan Panduan barang.</p>
    <p class="baris-aksi"><a class="tombol tombol-sekunder tombol-kecil" href="admin_dasbor.php">&larr; Dasbor</a>
        <a class="tombol tombol-sekunder tombol-kecil" href="barang.php" target="_blank">Lihat halaman publik</a></p>

    <?php if ($flash): ?><p class="pesan-sukses"><?= e($flash) ?></p><?php endif; ?>
    <?php foreach ($galat as $g): ?><p class="galat-info"><?= e($g) ?></p><?php endforeach; ?>
    <?php if (!$boleh): ?><p class="info-sumber">Kamu admin pembantu: halaman ini hanya bisa dilihat. Perubahan aturan dilakukan oleh admin utama.</p><?php endif; ?>

    <?php if (!$jenis): ?>
        <div class="kartu kosong-riwayat"><h2>Tabel aturan belum ada</h2><p class="catatan">Impor tambah_jenis_barang.sql lewat phpMyAdmin terlebih dahulu.</p></div>
    <?php else: ?>

    <form class="kartu saring-aturan" method="get" action="admin_aturan.php">
        <label>Ekspedisi
            <select name="eks" class="input">
                <option value="">Semua</option>
                <?php foreach ($semuaEks as $k => $n): ?><option value="<?= e($k) ?>"<?= $fEks === $k ? ' selected' : '' ?>><?= e(namaKurir($k)) ?></option><?php endforeach; ?>
            </select></label>
        <label>Jenis barang
            <select name="jenis" class="input">
                <option value="">Semua</option>
                <?php foreach ($jenis as $j): ?><option value="<?= e($j['kode_jenis']) ?>"<?= $fJenis === $j['kode_jenis'] ? ' selected' : '' ?>><?= e($j['nama_jenis']) ?></option><?php endforeach; ?>
            </select></label>
        <button class="tombol tombol-kecil" type="submit">Saring</button>
        <span class="sub"><?= count($aturan) ?> aturan</span>
    </form>

    <div class="bungkus-matriks">
        <table class="tabel-aturan">
            <thead><tr><th>Jenis barang</th><th>Ekspedisi</th><th>Status</th><th>Catatan</th><th>Sumber</th><?php if ($boleh): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($aturan as $a): $f = 'f' . (int) $a['id_aturan']; ?>
                <tr>
                    <td><?= e($a['nama_jenis']) ?></td>
                    <td><?= e(namaKurir($a['kode_ekspedisi'])) ?></td>
                    <?php if ($boleh): ?>
                        <td><select name="status" form="<?= $f ?>" class="input input-kecil" aria-label="Status">
                            <?php foreach (STATUS_BARANG as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $a['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                        </select></td>
                        <td><input name="catatan" form="<?= $f ?>" class="input input-kecil" maxlength="255" value="<?= e($a['catatan'] ?? '') ?>" aria-label="Catatan"></td>
                        <td><select name="id_sumber" form="<?= $f ?>" class="input input-kecil" aria-label="Sumber">
                            <?php foreach ($sumber as $s): ?><option value="<?= (int) $s['id_sumber'] ?>"<?= (int) $a['id_sumber'] === (int) $s['id_sumber'] ? ' selected' : '' ?>><?= e($s['nama_sumber']) ?></option><?php endforeach; ?>
                        </select></td>
                        <td><form id="<?= $f ?>" method="post" action="<?= e($kembali) ?>">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="aksi" value="aturan">
                            <input type="hidden" name="id_aturan" value="<?= (int) $a['id_aturan'] ?>">
                            <button class="tombol tombol-kecil" type="submit">Simpan</button></form></td>
                    <?php else: ?>
                        <td><?= lencanaStatus($a['status']) ?></td>
                        <td><?= e($a['catatan'] ?? '') ?></td>
                        <td><?php foreach ($sumber as $s) { if ((int) $s['id_sumber'] === (int) $a['id_sumber']) { echo tautanSumber($s) . ' <span class="sub">' . e($s['nama_sumber']) . '</span>'; } } ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 class="judul-bagian" id="sumber">Sumber aturan</h2>
    <div class="bungkus-matriks">
        <table class="tabel-aturan">
            <thead><tr><th>Nama sumber</th><th>Alamat (URL)</th><th>Jenis</th><th>Dicek</th><th>Dipakai</th><?php if ($boleh): ?><th></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($sumber as $s): $f = 's' . (int) $s['id_sumber']; ?>
                <tr>
                <?php if ($boleh): ?>
                    <td><input name="nama" form="<?= $f ?>" class="input input-kecil" maxlength="100" required value="<?= e($s['nama_sumber']) ?>" aria-label="Nama sumber"></td>
                    <td><input name="url" form="<?= $f ?>" class="input input-kecil" type="url" pattern="https://.+" required value="<?= e($s['url_sumber']) ?>" aria-label="URL"></td>
                    <td><select name="jenis_sumber" form="<?= $f ?>" class="input input-kecil" aria-label="Jenis sumber">
                        <?php foreach (JENIS_SUMBER as $k => $l): ?><option value="<?= e($k) ?>"<?= $s['jenis_sumber'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select></td>
                    <td><input name="tanggal" form="<?= $f ?>" class="input input-kecil" type="date" required value="<?= e($s['tanggal_dicek']) ?>" aria-label="Tanggal dicek"></td>
                    <td><?= (int) $s['dipakai'] ?></td>
                    <td><form id="<?= $f ?>" method="post" action="<?= e($kembali) ?>">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="aksi" value="sumber">
                        <input type="hidden" name="id_sumber" value="<?= (int) $s['id_sumber'] ?>">
                        <button class="tombol tombol-kecil" type="submit">Simpan</button></form></td>
                <?php else: ?>
                    <td><?= e($s['nama_sumber']) ?></td>
                    <td><?= tautanSumber($s) ?></td>
                    <td><?= e(JENIS_SUMBER[$s['jenis_sumber']] ?? '') ?></td>
                    <td><?= e(tanggalPendek($s['tanggal_dicek'])) ?></td>
                    <td><?= (int) $s['dipakai'] ?></td>
                <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="catatan">Setelah mengecek ulang sebuah sumber, perbarui tanggal "Dicek" agar pengunjung tahu data masih baru.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
