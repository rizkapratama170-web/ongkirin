<?php
// helper.php - fungsi kecil yang dipakai di banyak halaman

/** Menampilkan teks dengan aman di HTML. WAJIB dipakai untuk semua teks dari API atau pengguna. */
function e(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/** 13000 -> "Rp 13.000" */
function rupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/** Estimasi dari API: "3 day" -> "3 hari", "0 day" -> "Hari yang sama". Butuh fungsi_db.php (formatEstimasi). */
function estimasiTampil(?string $etd): string
{
    $t = formatEstimasi($etd);
    return preg_match('/^0\s*hari$/i', $t) ? 'Hari yang sama' : $t;
}

/** 2500 -> "2.500 gram (2,5 kg)" */
function beratTampil(int $gram): string
{
    $kg = rtrim(rtrim(number_format($gram / 1000, 3, ',', '.'), '0'), ',');
    return number_format($gram, 0, ',', '.') . ' gram (' . $kg . ' kg)';
}

/** Nama kurir untuk kode yang tidak muncul di hasil (nama resmi dari API hanya ada bila kurirnya muncul). */
function namaKurir(string $kode): string
{
    $peta = ['jnt' => 'J&T', 'jne' => 'JNE', 'tiki' => 'TIKI', 'pos' => 'POS', 'sap' => 'SAP', 'sicepat' => 'SiCepat',
             'anteraja' => 'AnterAja', 'ninja' => 'Ninja', 'wahana' => 'Wahana', 'lion' => 'Lion'];
    return $peta[$kode] ?? strtoupper($kode);
}

/** Tampilkan halaman pesan (galat) lalu berhenti. */
function tampilPesan(string $judulPesan, array $baris, int $kodeHttp = 200,
                     string $url = 'index.php', string $teksTautan = 'Kembali ke Beranda'): void
{
    http_response_code($kodeHttp);
    $judul = $judulPesan;
    $aktif = 'beranda';
    require __DIR__ . '/_header.php';
    echo '<section class="wadah halaman"><div class="kartu"><h1>' . e($judulPesan) . '</h1><ul class="daftar-galat">';
    foreach ($baris as $b) { echo '<li>' . e($b) . '</li>'; }
    echo '</ul><p><a class="tombol" href="' . e($url) . '">' . e($teksTautan) . '</a></p></div></section>';
    require __DIR__ . '/_footer.php';
    exit;
}
