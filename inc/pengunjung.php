<?php
// pengunjung.php - penanda pengunjung untuk riwayat pribadi (tanpa login).
// Setiap browser diberi token acak 32 karakter di cookie "ongkirin_pengunjung". Pencarian disimpan bersama
// token itu, dan Riwayat hanya menampilkan pencarian dengan token yang sama.
// Token hanya penanda, bukan kata sandi: jangan dianggap rahasia kuat (cukup untuk memisahkan riwayat).

const COOKIE_PENGUNJUNG = 'ongkirin_pengunjung';

/** Token dari cookie bila bentuknya benar; tidak membuat cookie baru. */
function tokenPengunjungAda(): ?string
{
    $t = $_COOKIE[COOKIE_PENGUNJUNG] ?? '';
    return (is_string($t) && preg_match('/^[a-f0-9]{32}$/', $t)) ? $t : null;
}

/** Token pengunjung; dibuat dan disimpan di cookie (1 tahun) bila belum ada. Panggil SEBELUM ada output HTML. */
function tokenPengunjung(): string
{
    $t = tokenPengunjungAda();
    if ($t === null) {
        $t = bin2hex(random_bytes(16));
        setcookie(COOKIE_PENGUNJUNG, $t, [
            'expires'  => time() + 365 * 24 * 3600,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,       // tidak bisa dibaca JavaScript
            'samesite' => 'Lax',
        ]);
        $_COOKIE[COOKIE_PENGUNJUNG] = $t;
    }
    return $t;
}
