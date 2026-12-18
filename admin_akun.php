<?php
// admin_akun.php - kelola akun admin (KHUSUS admin utama).
// Admin utama bisa: menambah admin pembantu (maks. ADMIN_MAKS_PEMBANTU), mengganti kata sandi
// semua admin, dan menghapus admin pembantu. Data akun disimpan di inc/admin_kredensial.php
// (username + HASH kata sandi), tanpa tabel users di database.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/admin_auth.php';

wajibAdminUtama();
$csrf  = tokenCsrfAdmin();
$akun  = kredensialAdmin() ?? [];
$galat = [];
$userIsian = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfAdminValid($_POST['csrf'] ?? null)) {
        tampilPesan('Sesi kedaluwarsa', ['Muat ulang halaman lalu coba lagi.'], 400, 'admin_akun.php', 'Kembali');
    }
    $aksi = (string) ($_POST['aksi'] ?? '');
    $user = trim((string) ($_POST['username'] ?? ''));
    $pesan = '';

    if ($aksi === 'hapus') {
        if ($user === ADMIN_UTAMA) {
            $galat[] = 'Admin utama tidak bisa dihapus.';
        } else {
            $sisa = array_values(array_filter($akun, fn($a) => $a['username'] !== $user));
            if (count($sisa) === count($akun))      { $galat[] = 'Admin tidak ditemukan.'; }
            elseif (!simpanKredensialAdmin($sisa))  { $galat[] = 'Gagal menyimpan. Folder inc/ di hosting tidak bisa ditulisi.'; }
            else                                    { $pesan = 'Admin ' . $user . ' dihapus dan langsung keluar dari dasbor.'; }
        }
    } elseif ($aksi === 'simpan') {
        $userIsian = $user;
        $galat = periksaAkunBaru($user, (string) ($_POST['sandi'] ?? ''), (string) ($_POST['sandi2'] ?? ''));
        $indeks = null;
        foreach ($akun as $i => $a) {
            if (strcasecmp($a['username'], $user) === 0) { $indeks = $i; }
        }
        $jumlahPembantu = count(array_filter($akun, fn($a) => $a['username'] !== ADMIN_UTAMA));
        if ($indeks === null && $jumlahPembantu >= ADMIN_MAKS_PEMBANTU) {
            $galat[] = 'Admin pembantu sudah ' . ADMIN_MAKS_PEMBANTU . ' orang (batas maksimal). Hapus salah satu dulu.';
        }
        if (!$galat) {
            $hash = password_hash((string) $_POST['sandi'], PASSWORD_DEFAULT);
            if ($indeks === null) { $akun[] = ['username' => $user, 'hash' => $hash]; }
            else                  { $akun[$indeks]['hash'] = $hash; $user = $akun[$indeks]['username']; }
            if (!simpanKredensialAdmin($akun)) {
                $galat[] = 'Gagal menyimpan. Folder inc/ di hosting tidak bisa ditulisi.';
            } else {
                $pesan = $indeks === null ? 'Admin pembantu ' . $user . ' ditambahkan.' : 'Kata sandi ' . $user . ' diganti.';
            }
        }
    } else {
        $galat[] = 'Aksi tidak dikenali.';
    }

    if (!$galat) {                                   // PRG: hindari kirim ulang saat halaman dimuat ulang
        $_SESSION['flash_akun'] = $pesan;
        header('Location: admin_akun.php', true, 303);
        exit;
    }
}

$flash = $_SESSION['flash_akun'] ?? '';
unset($_SESSION['flash_akun']);
$akun = kredensialAdmin() ?? [];
usort($akun, fn($a, $b) => ($b['username'] === ADMIN_UTAMA) <=> ($a['username'] === ADMIN_UTAMA));   // utama di atas
$jumlahPembantu = count(array_filter($akun, fn($a) => $a['username'] !== ADMIN_UTAMA));

$judul = 'Kelola admin';
$aktif = 'admin';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <div class="admin-bar">
        <div>
            <p class="label-kecil">Admin</p>
            <h1>Kelola admin</h1>
            <p class="catatan">Hanya admin utama yang bisa membuka halaman ini. <a href="admin_dasbor.php">Kembali ke dasbor</a></p>
        </div>
    </div>

    <?php if ($flash): ?><p class="pesan-sukses" role="status"><?= e($flash) ?></p><?php endif; ?>
    <?php foreach ($galat as $g): ?><p class="galat-info" role="alert"><?= e($g) ?></p><?php endforeach; ?>

    <div class="kartu">
        <h2>Daftar admin</h2>
        <p class="catatan">Admin pembantu: <?= (int) $jumlahPembantu ?> dari <?= (int) ADMIN_MAKS_PEMBANTU ?>. Admin pembantu hanya bisa melihat dasbor, riwayat, dan masukan, tanpa bisa menghapus.</p>
        <div class="bungkus-tabel">
            <table class="tabel">
                <thead><tr><th>Username</th><th>Peran</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($akun as $a): ?>
                    <tr>
                        <td data-label="Username"><strong><?= e($a['username']) ?></strong><?= $a['username'] === namaAdmin() ? ' <span class="sub">(kamu)</span>' : '' ?></td>
                        <td data-label="Peran"><span class="pil pil-kecil<?= $a['username'] === ADMIN_UTAMA ? '' : ' pil-biru' ?>"><?= e(peranAdmin($a['username'])) ?></span></td>
                        <td data-label="Aksi" class="aksi-sel">
                            <?php if ($a['username'] !== ADMIN_UTAMA): ?>
                                <form class="form-sebaris" method="post" onsubmit="return confirm('Hapus admin ini?')">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="username" value="<?= e($a['username']) ?>">
                                    <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                                </form>
                            <?php else: ?>
                                <span class="catatan">Tidak bisa dihapus</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="kartu form-admin" style="margin-top:1.2rem">
        <h2>Tambah admin / ganti kata sandi</h2>
        <p class="catatan">Isi username baru untuk menambah admin pembantu. Isi username yang sudah ada untuk mengganti kata sandinya (termasuk kata sandimu sendiri).</p>
        <form method="post" action="admin_akun.php" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="simpan">
            <div class="kolom">
                <label for="username">Username</label>
                <input class="input" id="username" name="username" type="text" required maxlength="30" pattern="[A-Za-z0-9_.]{3,30}" value="<?= e($userIsian) ?>" autocapitalize="none" spellcheck="false">
            </div>
            <div class="kolom">
                <label for="sandi">Kata sandi</label>
                <input class="input" id="sandi" name="sandi" type="password" minlength="7" required autocomplete="new-password">
            </div>
            <div class="kolom">
                <label for="sandi2">Ulangi kata sandi</label>
                <input class="input" id="sandi2" name="sandi2" type="password" minlength="7" required autocomplete="new-password">
            </div>
            <div class="aksi"><button class="tombol" type="submit">Simpan</button>
                <p class="catatan">Minimal 7 karakter, tidak memuat username atau kata "ongkirin".</p></div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
