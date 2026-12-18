<?php
// koneksi.php - koneksi PHP ke MariaDB memakai PDO
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;               // dibuat sekali, dipakai ulang
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // error jadi exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statement asli
            ]
        );
    }
    return $pdo;
}
