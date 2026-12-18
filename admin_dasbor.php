<?php
// admin_dasbor.php - dasbor statistik untuk admin.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/admin_auth.php';
require_once __DIR__ . '/inc/fungsi_db.php';
require_once __DIR__ . '/inc/fungsi_admin.php';
require_once __DIR__ . '/inc/fungsi_riwayat.php';

wajibAdmin();
$csrf = tokenCsrfAdmin();

try {
    $s       = statistikRingkas();
    $perHari = pencarianPerHari(14);
    $populer = rutePopuler(5, null);           // null = semua pengunjung
    $termurah = ekspedisiTermurahTerbanyak(5);
    $master  = jumlahDataMaster();
    $statEks = statistikEkspedisi();
} catch (Throwable $ex) {
    error_log('Ongkirin dasbor gagal: ' . $ex->getMessage());
    tampilPesan('Dasbor tidak dapat dibaca', ['Pastikan MySQL di XAMPP menyala dan database sudah dimigrasi ke v1.1.'], 500);
}
$puncak = max(1, max($perHari));
$totalPeriode = array_sum($perHari);
$namaHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

$judul = 'Dasbor admin';
$aktif = 'admin';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <div class="admin-bar">
        <div>
            <p class="label-kecil">Admin</p>
            <h1>Dasbor</h1>
            <p class="catatan">Masuk sebagai <strong><?= e(namaAdmin()) ?></strong> (<?= e(peranAdmin(namaAdmin())) ?>). Keluar otomatis setelah 30 menit tidak aktif.</p>
        </div>
        <div class="baris-aksi">
            <a class="tombol tombol-kecil" href="riwayat.php">Riwayat semua pengunjung</a>
            <a class="tombol tombol-kecil" href="admin_aturan.php">Aturan barang</a>
            <?php if (adminUtama()): ?><a class="tombol tombol-kecil" href="admin_akun.php">Kelola admin</a><?php endif; ?>
            <form method="post" action="admin.php">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="keluar">
                <button class="tombol tombol-sekunder tombol-kecil" type="submit">Keluar</button>
            </form>
        </div>
    </div>

    <div class="kisi-4 statistik">
        <div class="kartu"><span class="stat-label">Total pencarian</span><span class="stat-angka"><?= (int) $s['total'] ?></span>
            <span class="sub"><?= (int) $s['tanpa_token'] ?> di antaranya data lama tanpa pemilik</span></div>
        <div class="kartu"><span class="stat-label">Pengunjung unik</span><span class="stat-angka"><?= (int) $s['pengunjung'] ?></span>
            <span class="sub">dihitung dari cookie browser</span></div>
        <div class="kartu"><span class="stat-label">Hari ini</span><span class="stat-angka"><?= (int) $s['hari_ini'] ?></span>
            <span class="sub"><?= (int) $s['tujuh_hari'] ?> dalam 7 hari terakhir</span></div>
        <div class="kartu"><span class="stat-label">Rata-rata berat</span><span class="stat-angka"><?= $s['rata_berat'] !== null ? e(number_format((int) $s['rata_berat'], 0, ',', '.')) . ' g' : '-' ?></span>
            <span class="sub">per pencarian</span></div>
    </div>

    <div class="kartu">
        <h2>Pencarian per hari</h2>
        <p class="catatan">14 hari terakhir &middot; total <?= (int) $totalPeriode ?> pencarian</p>
        <table class="grafik-hari">
            <caption class="sr-only">Jumlah pencarian per hari, 14 hari terakhir</caption>
            <thead class="sr-only"><tr><th scope="col">Tanggal</th><th scope="col">Batang</th><th scope="col">Jumlah</th></tr></thead>
            <tbody>
            <?php foreach ($perHari as $tgl => $n): $ts = strtotime($tgl); ?>
                <tr<?= $tgl === date('Y-m-d') ? ' class="hari-ini"' : '' ?>>
                    <th scope="row"><?= e($namaHari[(int) date('w', $ts)] . ' ' . date('d/m', $ts)) ?></th>
                    <td class="batang-sel" aria-hidden="true"><span class="batang" style="--isi: <?= round($n / $puncak * 100, 1) ?>%" title="<?= e(date('d/m/Y', $ts)) ?>: <?= (int) $n ?> pencarian"></span></td>
                    <td class="angka"><?= (int) $n ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="tentang-dua">
        <div class="kartu">
            <h2>Rute paling sering dicari</h2>
            <?php if ($populer): ?>
                <ol class="daftar-rute">
                    <?php foreach ($populer as $r): ?>
                        <li><?= e(tampilLabel($r['asal'])) ?> &rarr; <?= e(tampilLabel($r['tujuan'])) ?> <span class="jumlah">(<?= (int) $r['jumlah_pencarian'] ?> kali)</span></li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?><p class="catatan">Belum ada data.</p><?php endif; ?>
        </div>
        <div class="kartu">
            <h2>Paling sering termurah</h2>
            <?php if ($termurah): ?>
                <ol class="daftar-rute">
                    <?php foreach ($termurah as $t): ?>
                        <li><?= e($t['nama_ekspedisi']) ?> <span class="jumlah">(<?= (int) $t['kali'] ?> pencarian)</span></li>
                    <?php endforeach; ?>
                </ol>
                <p class="catatan">Bila dua ekspedisi sama-sama termurah di satu pencarian, keduanya dihitung.</p>
            <?php else: ?><p class="catatan">Belum ada data.</p><?php endif; ?>
        </div>
    </div>

    <div class="kartu" id="statistik-ekspedisi">
        <h2>Statistik ekspedisi</h2>
        <p class="catatan">Dari seluruh pencarian. Diurutkan dari yang paling sering termurah.</p>
        <?php if ($statEks): $puncakMenang = max(1, max(array_map(function ($r) { return max((int) $r['kali_termurah'], (int) $r['kali_tercepat']); }, $statEks))); ?>
            <div class="bungkus-tabel tabel-statistik">
                <table class="tabel-hasil">
                    <thead><tr>
                        <th scope="col">Ekspedisi</th>
                        <th scope="col" class="angka">Muncul</th>
                        <th scope="col">Jadi termurah</th>
                        <th scope="col">Jadi tercepat</th>
                        <th scope="col" class="angka">Rata-rata / kg</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($statEks as $r): $m = max(1, (int) $r['muncul']); ?>
                        <tr>
                            <td data-label="Ekspedisi"><strong><?= e($r['nama_ekspedisi']) ?></strong></td>
                            <td data-label="Muncul" class="angka"><?= (int) $r['muncul'] ?>&times;</td>
                            <td data-label="Jadi termurah"><span class="batang-mini"><span class="batang" style="--isi: <?= round((int) $r['kali_termurah'] / $puncakMenang * 100, 1) ?>%"></span></span>
                                <span class="angka-mini"><?= (int) $r['kali_termurah'] ?>&times; <span class="sub">(<?= round((int) $r['kali_termurah'] / $m * 100) ?>%)</span></span></td>
                            <td data-label="Jadi tercepat"><span class="batang-mini"><span class="batang batang-teal" style="--isi: <?= round((int) $r['kali_tercepat'] / $puncakMenang * 100, 1) ?>%"></span></span>
                                <span class="angka-mini"><?= (int) $r['kali_tercepat'] ?>&times; <span class="sub">(<?= round((int) $r['kali_tercepat'] / $m * 100) ?>%)</span></span></td>
                            <td data-label="Rata-rata / kg" class="angka"><?= e(rupiah((int) $r['rata_per_kg'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="catatan">Persen = dari pencarian tempat ekspedisi itu muncul. Rata-rata / kg memakai layanan termurah ekspedisi itu di tiap pencarian. Bila seri, keduanya dihitung.</p>
        <?php else: ?><p class="catatan">Belum ada data.</p><?php endif; ?>
    </div>

    <div class="kartu">
        <h2>Isi database</h2>
        <p><?= (int) $master['lokasi'] ?> lokasi &middot; <?= (int) $master['ekspedisi'] ?> ekspedisi &middot; <?= (int) $master['layanan'] ?> layanan &middot; <?= (int) $master['hasil_tarif'] ?> hasil tarif</p>
    </div>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
