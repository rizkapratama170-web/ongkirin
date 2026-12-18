<?php
// admin_masukan.php - daftar masukan dari "Kotak masukan" di footer (khusus admin).
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/admin_auth.php';
require_once __DIR__ . '/inc/fungsi_masukan.php';

wajibAdmin();
$csrf = tokenCsrfAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfAdminValid($_POST['csrf'] ?? null)) { tampilPesan('Sesi kedaluwarsa', ['Muat ulang halaman lalu coba lagi.'], 400, 'admin_masukan.php', 'Kembali'); }
    if (($_POST['aksi'] ?? '') === 'hapus_semua') {
        wajibAdminUtama('admin_masukan.php');          // hanya admin utama yang boleh menghapus
        hapusSemuaMasukan();
    }
    header('Location: admin_masukan.php?dihapus=1', true, 303);
    exit;
}

$daftar = ambilMasukan(200);
$perJenis = array_count_values(array_column($daftar, 'jenis'));

$judul = 'Masukan pengunjung';
$aktif = 'admin';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <div class="admin-bar">
        <div>
            <p class="label-kecil">Admin</p>
            <h1>Masukan pengunjung</h1>
            <p class="catatan"><?= count($daftar) ?> masukan terbaru dari Kotak masukan di footer. <a href="admin_dasbor.php">Kembali ke dasbor</a></p>
        </div>
        <?php if ($daftar && adminUtama()): ?>
            <form method="post" class="baris-aksi">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="hapus_semua">
                <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus semua masukan</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['dihapus'])): ?><p class="pesan-sukses" role="status">Semua masukan sudah dihapus.</p><?php endif; ?>

    <?php if (!$daftar): ?>
        <div class="kartu kosong-riwayat"><h2>Belum ada masukan</h2><p class="catatan">Masukan dari pengunjung akan muncul di sini.</p></div>
    <?php else: ?>
        <div class="statistik kisi-4">
            <?php foreach (JENIS_MASUKAN as $kode => $nama): ?>
                <div class="kartu"><span class="stat-label"><?= e($nama) ?></span><span class="stat-angka"><?= (int) ($perJenis[$kode] ?? 0) ?></span></div>
            <?php endforeach; ?>
        </div>
        <ul class="daftar-masukan">
            <?php foreach ($daftar as $m): ?>
                <li class="kartu">
                    <p class="masukan-kepala">
                        <span class="pil<?= $m['jenis'] === 'masalah' ? '' : ' pil-biru' ?> pil-kecil"><?= e(JENIS_MASUKAN[$m['jenis']] ?? 'Lainnya') ?></span>
                        <time datetime="<?= e($m['waktu']) ?>"><?= e(date('d/m/Y H:i', strtotime($m['waktu']))) ?></time>
                        <?php if (!empty($m['halaman'])): ?><span class="sub">dari <?= e($m['halaman']) ?></span><?php endif; ?>
                    </p>
                    <p class="masukan-isi"><?= nl2br(e($m['pesan'])) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
