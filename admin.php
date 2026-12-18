<?php
// admin.php - halaman masuk & keluar admin. Alamat ini tidak ditautkan di menu publik.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/admin_auth.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
mulaiSesiAman();

// keluar (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'keluar') {
    if (csrfAdminValid($_POST['csrf'] ?? null)) { keluarAdmin(); $_SESSION['flash_admin'] = 'Kamu sudah keluar dari mode admin.'; }
    header('Location: admin.php');
    exit;
}

if (adminAktif()) { header('Location: admin_dasbor.php'); exit; }

$galat = null;
$user  = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = mb_substr(trim((string) ($_POST['username'] ?? '')), 0, 60);
    if (!csrfAdminValid($_POST['csrf'] ?? null)) {
        $galat = 'Formulir kedaluwarsa. Coba lagi.';
    } else {
        $galat = cobaMasukAdmin($user, (string) ($_POST['sandi'] ?? ''));
        if ($galat === null) { header('Location: admin_dasbor.php'); exit; }
    }
}
$csrf  = tokenCsrfAdmin();
$flash = $_SESSION['flash_admin'] ?? null;
unset($_SESSION['flash_admin']);
$belumDiatur = kredensialAdmin() === null;

$judul = 'Masuk admin';
$aktif = 'admin';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <p class="label-kecil">Admin</p>
    <h1>Masuk admin</h1>
    <p class="lead">Khusus pengelola Ongkirin!. Pengunjung biasa tidak perlu masuk.</p>
    <div class="kartu form-admin">
        <?php if ($flash): ?><p class="pesan-sukses" role="status"><?= e($flash) ?></p><?php endif; ?>
        <?php if ($belumDiatur): ?>
            <p class="galat-info">Akun admin belum diatur. Buka <code>atur_admin.php</code> dari komputer sendiri untuk membuatnya.</p>
        <?php else: ?>
            <?php if ($galat): ?><p class="galat-info" role="alert"><?= e($galat) ?></p><?php endif; ?>
            <form method="post" action="admin.php">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <div class="kolom">
                    <label for="username">Username</label>
                    <input class="input" id="username" name="username" type="text" required maxlength="60" autocomplete="username" value="<?= e($user) ?>" autocapitalize="none" spellcheck="false">
                </div>
                <div class="kolom">
                    <label for="sandi">Kata sandi</label>
                    <input class="input" id="sandi" name="sandi" type="password" required autocomplete="current-password">
                </div>
                <div class="aksi"><button class="tombol" type="submit">Masuk</button>
                    <p class="catatan">Silahkan masuk admin yang baik hati.</p></div>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
