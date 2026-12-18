<?php
// riwayat.php - daftar pencarian yang pernah dilakukan OLEH BROWSER INI (riwayat pribadi, tanpa login).
//   - tampil per halaman (10 per halaman), statistik singkat, dan rute terpopuler
//   - hapus satu / hapus semua: memakai POST + token CSRF, dengan halaman konfirmasi (tanpa JavaScript)
session_start(['cookie_httponly' => true]);
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/fungsi_db.php';
require_once __DIR__ . '/inc/fungsi_riwayat.php';
require_once __DIR__ . '/inc/pengunjung.php';
require_once __DIR__ . '/inc/admin_auth.php';

const RIWAYAT_PER_HALAMAN = 10;

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$token = $_SESSION['csrf'];
$tokenSaya = tokenPengunjung();   // penanda browser ini (cookie dibuat di sini, sebelum ada output)
$modeAdmin = adminAktif();
$lingkup   = $modeAdmin ? null : $tokenSaya;   // null = semua pengunjung (khusus admin)
$bolehHapus = !$modeAdmin || adminUtama();     // admin pembantu hanya boleh melihat

function halamanDari($sumber): int
{
    return (int) filter_var($sumber ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
}
function urlRiwayat(array $param = []): string
{
    if (isset($param['hal']) && (int) $param['hal'] <= 1) { unset($param['hal']); }   // halaman 1 = alamat polos
    $param = array_filter($param, function ($v) { return $v !== null && $v !== ''; });
    return 'riwayat.php' . ($param ? '?' . http_build_query($param) : '');
}
function rutePendek(string $label): string { return tampilLabel($label); }

try {
    // ===================== POST: hapus =====================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf']) || !hash_equals($token, (string) $_POST['csrf'])) {
            tampilPesan('Permintaan tidak valid', ['Formulir sudah kedaluwarsa. Muat ulang halaman Riwayat lalu coba lagi.'], 403, 'riwayat.php', 'Kembali ke Riwayat');
        }
        if (!$bolehHapus) {
            tampilPesan('Akses ditolak', ['Hanya admin utama (' . ADMIN_UTAMA . ') yang boleh menghapus riwayat.'], 403, 'riwayat.php', 'Kembali ke Riwayat');
        }
        $aksi = (string) ($_POST['aksi'] ?? '');
        $hal  = halamanDari($_POST['hal'] ?? 1);
        if ($aksi === 'hapus') {
            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $_SESSION['flash'] = ($id && hapusRiwayatMilik($id, $lingkup))
                ? 'Pencarian nomor ' . $id . ' berhasil dihapus.'
                : 'Pencarian tidak ditemukan (mungkin sudah dihapus).';
        } elseif ($aksi === 'hapus_semua') {
            $n = hapusSemuaRiwayat($lingkup);
            $_SESSION['flash'] = $n . ' pencarian berhasil dihapus.';
            $hal = 1;
        } else {
            tampilPesan('Permintaan tidak dikenali', ['Aksi yang diminta tidak valid.'], 400, 'riwayat.php', 'Kembali ke Riwayat');
        }
        header('Location: ' . urlRiwayat(['hal' => $hal]));
        exit;
    }

    // ===================== GET: halaman konfirmasi hapus =====================
    $hapus = $_GET['hapus'] ?? null;
    if ($hapus !== null && !$bolehHapus) {
        tampilPesan('Akses ditolak', ['Hanya admin utama (' . ADMIN_UTAMA . ') yang boleh menghapus riwayat.'], 403, 'riwayat.php', 'Kembali ke Riwayat');
    }
    if ($hapus !== null) {
        $halAsal = halamanDari($_GET['hal'] ?? 1);
        $judul = 'Konfirmasi hapus';
        $aktif = 'riwayat';
        if ($hapus === 'semua') {
            $jumlah = hitungRiwayat($lingkup);
            if ($jumlah === 0) { header('Location: riwayat.php'); exit; }
            $kepala = null;
        } else {
            $id = filter_var($hapus, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $kepala = $id ? pencarianMilik($id, $lingkup) : null;
            if (!$kepala) { tampilPesan('Pencarian tidak ditemukan', ['Pencarian itu tidak ada atau sudah dihapus.'], 404, 'riwayat.php', 'Kembali ke Riwayat'); }
            $jumlahHasil = count(ambilHasil($id));
        }
        require __DIR__ . '/inc/_header.php';
        ?>
        <section class="wadah halaman">
            <p class="label-kecil">Konfirmasi</p>
            <h1><?= $kepala ? 'Hapus pencarian ini?' : ($modeAdmin ? 'Hapus riwayat SEMUA pengunjung?' : 'Hapus seluruh riwayatmu?') ?></h1>
            <div class="kartu">
                <?php if ($kepala): ?>
                    <dl class="rincian">
                        <dt>Asal</dt><dd><?= e(rutePendek($kepala['asal'])) ?></dd>
                        <dt>Tujuan</dt><dd><?= e(rutePendek($kepala['tujuan'])) ?></dd>
                        <dt>Berat</dt><dd><?= e(beratTampil((int) $kepala['berat_gram'])) ?></dd>
                        <dt>Waktu</dt><dd><?= e(date('d/m/Y H:i', strtotime($kepala['tanggal_pencarian']))) ?></dd>
                    </dl>
                    <p class="catatan">Sebanyak <?= (int) $jumlahHasil ?> hasil tarif milik pencarian ini juga ikut terhapus. Tindakan ini tidak bisa dibatalkan.</p>
                <?php else: ?>
                    <p>Seluruh <strong><?= (int) $jumlah ?></strong> pencarian<?= $modeAdmin ? ' dari semua pengunjung' : '' ?> beserta hasil tarifnya akan dihapus. Tindakan ini tidak bisa dibatalkan.</p>
                <?php endif; ?>
                <form method="post" action="riwayat.php" class="baris-aksi">
                    <input type="hidden" name="csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="aksi" value="<?= $kepala ? 'hapus' : 'hapus_semua' ?>">
                    <?php if ($kepala): ?><input type="hidden" name="id" value="<?= (int) $kepala['id_pencarian'] ?>"><?php endif; ?>
                    <input type="hidden" name="hal" value="<?= (int) $halAsal ?>">
                    <button type="submit" class="tombol tombol-bahaya">Ya, hapus</button>
                    <a class="tombol tombol-sekunder" href="<?= e(urlRiwayat(['hal' => $halAsal])) ?>">Batal</a>
                </form>
            </div>
        </section>
        <?php
        require __DIR__ . '/inc/_footer.php';
        exit;
    }

    // ===================== GET: daftar riwayat =====================
    $total     = hitungRiwayat($lingkup);
    $totalHal  = max(1, (int) ceil($total / RIWAYAT_PER_HALAMAN));
    $hal       = min(halamanDari($_GET['hal'] ?? 1), $totalHal);
    $baris     = $total ? ambilRiwayatHalaman(RIWAYAT_PER_HALAMAN, ($hal - 1) * RIWAYAT_PER_HALAMAN, $lingkup) : [];
    $populer   = $total ? rutePopuler(5, $lingkup) : [];
    $terakhir  = $total ? ($hal === 1 ? $baris[0] : ambilRiwayatHalaman(1, 0, $lingkup)[0]) : null;
} catch (Throwable $ex) {
    error_log('Ongkirin riwayat gagal: ' . $ex->getMessage());
    tampilPesan('Riwayat tidak dapat dibaca', ['Pastikan MySQL di XAMPP menyala dan database ongkirin sudah diimpor.'], 500);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$judul = 'Riwayat pencarian';
$aktif = 'riwayat';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <p class="label-kecil">Riwayat</p>
    <h1>Riwayat pencarian</h1>
    <p class="lead">Perbandingan ongkir yang pernah kamu cari tersimpan di sini. Buka lagi hasilnya kapan saja tanpa memanggil API.</p>
    <?php if ($modeAdmin): ?>
    <p class="pesan-admin" role="status"><strong>Mode admin:</strong> menampilkan pencarian semua pengunjung, termasuk data lama tanpa pemilik.<?= $bolehHapus ? '' : ' Kamu admin pembantu, jadi hanya bisa melihat (tidak bisa menghapus).' ?> <a href="admin_dasbor.php">Kembali ke dasbor</a></p>
    <?php else: ?>
    <p class="catatan">Riwayat ini hanya terlihat di browser ini (dihubungkan lewat cookie), bukan oleh pengunjung lain. Kalau cookie dihapus atau kamu pindah perangkat, riwayatnya tidak muncul lagi.</p>
    <?php endif; ?>

    <?php if ($flash): ?><p class="pesan-sukses" role="status"><?= e($flash) ?></p><?php endif; ?>

    <?php if (!$total): ?>
        <div class="kartu kosong-riwayat">
            <h2>Belum ada pencarian dari browser ini</h2>
            <p class="catatan">Bandingkan ongkir dulu, nanti pencariannya muncul di sini.</p>
            <p><a class="tombol" href="index.php">Bandingkan ongkir</a></p>
        </div>
    <?php else: ?>
        <div class="kisi-3 statistik">
            <div class="kartu">
                <span class="stat-label">Total pencarian</span>
                <span class="stat-angka"><?= (int) $total ?></span>
            </div>
            <div class="kartu">
                <span class="stat-label">Pencarian terakhir</span>
                <span class="stat-angka"><?= e(date('d/m/Y', strtotime($terakhir['tanggal_pencarian']))) ?></span>
                <span class="sub"><?= e(date('H:i', strtotime($terakhir['tanggal_pencarian']))) ?></span>
            </div>
            <div class="kartu">
                <span class="stat-label">Rute terpopuler</span>
                <span class="stat-angka"><?= (int) $populer[0]['jumlah_pencarian'] ?>&times;</span>
                <span class="sub"><?= e(rutePendek($populer[0]['asal'])) ?> &rarr; <?= e(rutePendek($populer[0]['tujuan'])) ?></span>
            </div>
        </div>

        <div class="bungkus-tabel">
            <table class="tabel-hasil">
                <caption class="sr-only">Daftar pencarian terbaru, halaman <?= (int) $hal ?> dari <?= (int) $totalHal ?></caption>
                <thead><tr>
                    <th scope="col">Waktu</th><th scope="col">Rute</th><th scope="col">Berat</th>
                    <th scope="col" class="angka">Opsi</th><th scope="col" class="angka">Termurah</th><th scope="col">Aksi</th>
                </tr></thead>
                <tbody>
                <?php foreach ($baris as $b): ?>
                    <tr>
                        <td data-label="Waktu"><?= e(date('d/m/Y', strtotime($b['tanggal_pencarian']))) ?><span class="sub"><?= e(date('H:i', strtotime($b['tanggal_pencarian']))) ?></span></td>
                        <td data-label="Rute"><strong><?= e(rutePendek($b['asal'])) ?></strong><span class="sub">&rarr; <?= e(rutePendek($b['tujuan'])) ?></span></td>
                        <td data-label="Berat"><?= e(number_format((int) $b['berat_gram'], 0, ',', '.')) ?> g</td>
                        <td data-label="Opsi" class="angka"><?= (int) $b['jumlah_opsi'] ?></td>
                        <td data-label="Termurah" class="angka"><?= $b['tarif_termurah'] !== null ? e(rupiah((int) $b['tarif_termurah'])) : '-' ?></td>
                        <td data-label="Aksi" class="aksi-sel">
                            <a class="tombol tombol-kecil" href="hasil.php?id=<?= (int) $b['id_pencarian'] ?>">Lihat hasil</a>
                            <form class="form-sebaris" action="cari_lagi.php" method="post">
                                <input type="hidden" name="id" value="<?= (int) $b['id_pencarian'] ?>">
                                <button type="submit" class="tombol tombol-sekunder tombol-kecil" title="Bandingkan ulang rute dan berat yang sama">Cari lagi</button>
                            </form>
                            <?php if ($bolehHapus): ?><a class="tautan-hapus" href="<?= e(urlRiwayat(['hapus' => (int) $b['id_pencarian'], 'hal' => $hal])) ?>">Hapus</a><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalHal > 1): ?>
            <nav class="paginasi" aria-label="Halaman riwayat">
                <?php if ($hal > 1): ?><a class="chip" href="<?= e(urlRiwayat(['hal' => $hal - 1])) ?>" rel="prev">&larr; Sebelumnya</a><?php endif; ?>
                <?php for ($i = max(1, $hal - 2); $i <= min($totalHal, $hal + 2); $i++): ?>
                    <a class="chip" href="<?= e(urlRiwayat(['hal' => $i])) ?>"<?= $i === $hal ? ' aria-current="true"' : '' ?>><?= (int) $i ?></a>
                <?php endfor; ?>
                <?php if ($hal < $totalHal): ?><a class="chip" href="<?= e(urlRiwayat(['hal' => $hal + 1])) ?>" rel="next">Berikutnya &rarr;</a><?php endif; ?>
            </nav>
        <?php endif; ?>

        <?php if (count($populer) > 1 || $populer): ?>
            <div class="kartu">
                <h2>Rute paling sering dicari</h2>
                <ol class="daftar-rute">
                    <?php foreach ($populer as $r): ?>
                        <li><?= e(rutePendek($r['asal'])) ?> &rarr; <?= e(rutePendek($r['tujuan'])) ?>
                            <span class="jumlah">(<?= (int) $r['jumlah_pencarian'] ?> kali)</span></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>

        <?php if ($bolehHapus): ?>
        <p class="baris-aksi">
            <a class="tombol tombol-bahaya tombol-kecil" href="<?= e(urlRiwayat(['hapus' => 'semua'])) ?>"><?= $modeAdmin ? 'Hapus riwayat semua pengunjung' : 'Hapus semua riwayat saya' ?></a>
            <span class="catatan"><?= $modeAdmin ? 'Seluruh pencarian dari semua pengunjung akan terhapus.' : 'Hanya riwayat di browser ini yang terhapus.' ?> Data lokasi dan ekspedisi tidak ikut terhapus.</span>
        </p>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
