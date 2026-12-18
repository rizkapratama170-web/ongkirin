<?php
// admin_auth.php - login admin (bisa lebih dari satu akun, tanpa tabel database).
// Kata sandi TIDAK disimpan di kode. atur_admin.php membuat berkas admin_kredensial.php berisi
// daftar username dan HASH kata sandi (password_hash). Login: password_verify.
// Pengaman: token CSRF, ganti ID sesi saat masuk, batas waktu sesi, dan kunci sementara setelah
// 5 kali gagal (per alamat IP, disimpan di folder sementara sistem).

const ADMIN_BATAS_DIAM   = 30 * 60;      // keluar otomatis setelah 30 menit tidak aktif
const ADMIN_BATAS_SESI   = 8 * 3600;     // maksimal 8 jam sejak masuk
const ADMIN_MAKS_GAGAL   = 5;            // kesempatan salah sebelum dikunci
const ADMIN_LAMA_KUNCI   = 15 * 60;      // lama kunci (detik)
const ADMIN_BERKAS_KREDENSIAL = __DIR__ . '/admin_kredensial.php';
// Admin utama: satu-satunya yang boleh menghapus data dan mengelola akun admin lain.
// Admin lain (admin pembantu) hanya bisa melihat dasbor, riwayat semua pengunjung, dan masukan.
const ADMIN_UTAMA         = 'RizkiSehat';
const ADMIN_MAKS_PEMBANTU = 3;

/** Mulai sesi dengan pengaturan cookie yang aman (bila belum berjalan). */
function mulaiSesiAman(): bool
{
    if (session_status() === PHP_SESSION_ACTIVE) { return true; }
    if (headers_sent()) { return false; }
    return session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
}

/**
 * Daftar akun admin dari admin_kredensial.php: [ ['username'=>..., 'hash'=>...], ... ], atau null bila belum diatur.
 * Mendukung format lama (satu akun: ['username'=>..., 'hash'=>...]) dan format baru (['akun'=>[...]]).
 */
function kredensialAdmin(): ?array
{
    if (!is_file(ADMIN_BERKAS_KREDENSIAL)) { return null; }
    // OPcache bisa menyimpan isi lama berkas ini beberapa detik; paksa baca ulang
    if (function_exists('opcache_invalidate')) { @opcache_invalidate(ADMIN_BERKAS_KREDENSIAL, true); }
    $k = include ADMIN_BERKAS_KREDENSIAL;
    if (!is_array($k)) { return null; }
    $daftar = isset($k['akun']) && is_array($k['akun']) ? $k['akun'] : [$k];
    $daftar = array_values(array_filter($daftar, fn($a) => is_array($a) && !empty($a['username']) && !empty($a['hash'])));
    return $daftar ?: null;
}

/** Akun admin dengan username persis ini, atau null. */
function cariAkunAdmin(string $user): ?array
{
    foreach (kredensialAdmin() ?? [] as $a) {
        if (hash_equals((string) $a['username'], $user)) { return $a; }
    }
    return null;
}

/** Apakah pengunjung ini admin yang sedang masuk? Tidak membuat sesi baru bagi pengunjung biasa. */
function adminAktif(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!isset($_COOKIE[session_name()]) || !mulaiSesiAman()) { return false; }
    }
    $a = $_SESSION['admin'] ?? null;
    if (!is_array($a)) { return false; }
    $sekarang = time();
    if (cariAkunAdmin((string) ($a['user'] ?? '')) === null ||          // akun sudah dihapus
        $sekarang - (int) $a['aktif'] > ADMIN_BATAS_DIAM || $sekarang - (int) $a['masuk'] > ADMIN_BATAS_SESI) {
        unset($_SESSION['admin']);
        return false;
    }
    $_SESSION['admin']['aktif'] = $sekarang;
    return true;
}

function namaAdmin(): string
{
    return (string) ($_SESSION['admin']['user'] ?? '');
}

/** Apakah yang masuk adalah admin utama (boleh hapus & kelola admin)? */
function adminUtama(): bool
{
    return adminAktif() && namaAdmin() === ADMIN_UTAMA;
}

function peranAdmin(string $user): string
{
    return $user === ADMIN_UTAMA ? 'Admin utama' : 'Admin pembantu';
}

/** Hentikan halaman/aksi bila bukan admin utama. */
function wajibAdminUtama(string $kembali = 'admin_dasbor.php'): void
{
    wajibAdmin();
    if (!adminUtama()) {
        tampilPesan('Akses ditolak', ['Hanya admin utama (' . ADMIN_UTAMA . ') yang boleh menghapus data atau mengelola akun admin.'], 403, $kembali, 'Kembali');
    }
}

/** Tulis ulang daftar akun admin ke admin_kredensial.php (dengan cadangan .bak). */
function simpanKredensialAdmin(array $akun): bool
{
    $isi = "<?php\n"
         . "// admin_kredensial.php - diperbarui pada " . date('Y-m-d H:i') . ".\n"
         . "// Berisi HASH kata sandi, bukan kata sandi asli. Jangan dibagikan atau diunggah ke GitHub.\n"
         . "if (basename(\$_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }\n"
         . 'return ' . var_export(['akun' => array_values($akun)], true) . ";\n";
    if (is_file(ADMIN_BERKAS_KREDENSIAL)) {
        @copy(ADMIN_BERKAS_KREDENSIAL, ADMIN_BERKAS_KREDENSIAL . '.bak');   // satu cadangan terakhir
    }
    $ok = file_put_contents(ADMIN_BERKAS_KREDENSIAL, $isi, LOCK_EX) !== false;
    if ($ok && function_exists('opcache_invalidate')) { @opcache_invalidate(ADMIN_BERKAS_KREDENSIAL, true); }
    return $ok;
}

/** Periksa username & kata sandi baru. Mengembalikan daftar pesan galat (kosong = valid). */
function periksaAkunBaru(string $user, string $s1, string $s2): array
{
    $galat = [];
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $user))  { $galat[] = 'Username 3-30 karakter: huruf, angka, titik, atau garis bawah, tanpa spasi.'; }
    if (mb_strlen($s1) < 7)                           { $galat[] = 'Kata sandi minimal 7 karakter.'; }
    if ($s1 !== $s2)                                   { $galat[] = 'Kedua kata sandi tidak sama.'; }
    if ($user !== '' && stripos($s1, $user) !== false) { $galat[] = 'Kata sandi tidak boleh memuat username.'; }
    if (stripos($s1, 'ongkirin') !== false)            { $galat[] = 'Kata sandi tidak boleh memuat kata "ongkirin".'; }
    return $galat;  
}

/** Token CSRF untuk formulir admin. */
function tokenCsrfAdmin(): string
{
    mulaiSesiAman();
    if (empty($_SESSION['csrf_admin'])) { $_SESSION['csrf_admin'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf_admin'];
}
function csrfAdminValid(?string $t): bool
{
    return is_string($t) && !empty($_SESSION['csrf_admin']) && hash_equals($_SESSION['csrf_admin'], $t);
}

/** Halaman admin: hentikan bila belum masuk (arahkan ke admin.php). */
function wajibAdmin(): void
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Frame-Options: DENY');
    if (!adminAktif()) {
        header('Location: admin.php');
        exit;
    }
}

// ---------- pembatas percobaan login (per IP) ----------
function _berkasGagal(): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ongkirin_admin_gagal_' . substr(hash('sha256', __DIR__), 0, 12) . '.json';
}
function _kunciIp(): string
{
    return hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}
/** Ubah data percobaan gagal secara aman (dengan kunci berkas). $ubah menerima & mengembalikan array. */
function _aturGagal(callable $ubah): array
{
    $fp = fopen(_berkasGagal(), 'c+');
    if (!$fp) { return $ubah([]); }
    flock($fp, LOCK_EX);
    $isi = json_decode(stream_get_contents($fp) ?: '[]', true) ?: [];
    $sekarang = time();
    foreach ($isi as $k => $v) {                                     // bersihkan catatan lama
        if (($v['sampai'] ?? 0) < $sekarang && ($v['awal'] ?? 0) < $sekarang - ADMIN_LAMA_KUNCI) { unset($isi[$k]); }
    }
    $isi = $ubah($isi);
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($isi));
    flock($fp, LOCK_UN); fclose($fp);
    return $isi;
}
/** Sisa detik terkunci (0 bila tidak terkunci). */
function sisaKunciAdmin(): int
{
    $ip = _kunciIp(); $sisa = 0;
    _aturGagal(function ($isi) use ($ip, &$sisa) { $sisa = max(0, (int) ($isi[$ip]['sampai'] ?? 0) - time()); return $isi; });
    return $sisa;
}
function catatGagalAdmin(): void
{
    $ip = _kunciIp();
    _aturGagal(function ($isi) use ($ip) {
        $sekarang = time();
        $c = $isi[$ip] ?? ['n' => 0, 'awal' => $sekarang, 'sampai' => 0];
        if ($c['awal'] < $sekarang - ADMIN_LAMA_KUNCI) { $c = ['n' => 0, 'awal' => $sekarang, 'sampai' => 0]; }
        $c['n']++;
        if ($c['n'] >= ADMIN_MAKS_GAGAL) { $c = ['n' => 0, 'awal' => $sekarang, 'sampai' => $sekarang + ADMIN_LAMA_KUNCI]; }
        $isi[$ip] = $c;
        return $isi;
    });
}
function bersihkanGagalAdmin(): void
{
    $ip = _kunciIp();
    _aturGagal(function ($isi) use ($ip) { unset($isi[$ip]); return $isi; });
}

/** Coba masuk. Mengembalikan pesan galat, atau null bila berhasil. */
function cobaMasukAdmin(string $user, string $sandi): ?string
{
    if (kredensialAdmin() === null) { return 'Akun admin belum diatur. Jalankan atur_admin.php di komputer sendiri.'; }
    if (($s = sisaKunciAdmin()) > 0) {
        return 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . (int) ceil($s / 60) . ' menit.';
    }
    $k = cariAkunAdmin($user);
    // hash pengganti agar waktu proses sama walau username tidak ada
    $hash = $k['hash'] ?? '$2y$10$abcdefghijklmnopqrstuuJ5qzVvH0b3T2mXo2wZ8vYbQGJ6m3Q1e';
    $cocokSandi = password_verify($sandi, (string) $hash);
    if ($k === null || !$cocokSandi) {
        catatGagalAdmin();
        return 'Username atau kata sandi salah.';
    }
    bersihkanGagalAdmin();
    session_regenerate_id(true);
    $_SESSION['admin'] = ['user' => $k['username'], 'masuk' => time(), 'aktif' => time()];
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));              // token baru setelah masuk
    return null;
}

function keluarAdmin(): void
{
    unset($_SESSION['admin'], $_SESSION['csrf_admin']);
    session_regenerate_id(true);
}
