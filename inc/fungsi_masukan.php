<?php
// fungsi_masukan.php - kotak masukan di footer.
// Masukan disimpan di file inc/masukan_data.php (bukan di database), jadi struktur database dan ERD tidak berubah.
// Baris pertama file berisi perintah PHP "exit" (lihat PENJAGA_MASUKAN) sehingga isinya tidak bisa dibaca lewat browser
// walaupun hosting tidak mendukung .htaccess. Setiap baris berikutnya = satu masukan (format JSON).

require_once __DIR__ . '/config.php';   // zona waktu (date_default_timezone_set) ikut terpasang

const BERKAS_MASUKAN = __DIR__ . '/masukan_data.php';
const PENJAGA_MASUKAN = "<?php exit; ?>\n";
const JENIS_MASUKAN = ['saran' => 'Saran', 'masalah' => 'Laporan masalah', 'pujian' => 'Pujian', 'lainnya' => 'Lainnya'];
const MASUKAN_MIN = 5;
const MASUKAN_MAKS = 600;
const MASUKAN_PER_JAM = 5;           // batas kiriman per pengunjung (per IP) per jam

/** Simpan satu masukan. Mengembalikan true bila berhasil ditulis. */
function simpanMasukan(string $jenis, string $pesan, string $halaman): bool
{
    $baris = json_encode([
        'waktu'   => date('Y-m-d H:i:s'),
        'jenis'   => $jenis,
        'pesan'   => $pesan,
        'halaman' => $halaman,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($baris === false) { return false; }
    if (!is_file(BERKAS_MASUKAN) && @file_put_contents(BERKAS_MASUKAN, PENJAGA_MASUKAN, LOCK_EX) === false) { return false; }
    return @file_put_contents(BERKAS_MASUKAN, $baris . "\n", FILE_APPEND | LOCK_EX) !== false;
}

/** Masukan terbaru lebih dulu. */
function ambilMasukan(int $maks = 200): array
{
    if (!is_file(BERKAS_MASUKAN)) { return []; }
    $hasil = [];
    foreach (file(BERKAS_MASUKAN, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $i => $baris) {
        if ($i === 0 && strpos($baris, '<?php') === 0) { continue; }
        $m = json_decode($baris, true);
        if (is_array($m) && isset($m['pesan'])) { $hasil[] = $m; }
    }
    return array_slice(array_reverse($hasil), 0, $maks);
}

function jumlahMasukan(): int
{
    return count(ambilMasukan(PHP_INT_MAX));
}

function hapusSemuaMasukan(): bool
{
    return !is_file(BERKAS_MASUKAN) || @file_put_contents(BERKAS_MASUKAN, PENJAGA_MASUKAN, LOCK_EX) !== false;
}

/** Pembatas kiriman: true bila pengunjung ini masih boleh mengirim (sekaligus mencatat kiriman ini). */
function bolehKirimMasukan(): bool
{
    $berkas = sys_get_temp_dir() . '/ongkirin_masukan_batas.json';
    $kunci  = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|ongkirin-masukan');   // IP tidak disimpan apa adanya
    $sekarang = time();
    $fp = @fopen($berkas, 'c+');
    if (!$fp) { return true; }                       // tidak bisa mencatat: jangan halangi pengguna
    flock($fp, LOCK_EX);
    $data = json_decode((string) stream_get_contents($fp), true) ?: [];
    foreach ($data as $k => $daftar) {               // buang catatan yang lebih dari 1 jam
        $data[$k] = array_values(array_filter((array) $daftar, function ($t) use ($sekarang) { return $t > $sekarang - 3600; }));
        if (!$data[$k]) { unset($data[$k]); }
    }
    $boleh = count($data[$kunci] ?? []) < MASUKAN_PER_JAM;
    if ($boleh) { $data[$kunci][] = $sekarang; }
    ftruncate($fp, 0); rewind($fp);
    fwrite($fp, json_encode($data));
    flock($fp, LOCK_UN); fclose($fp);
    return $boleh;
}

/** Alamat kembali yang aman (hanya jalur di situs ini), ditambah ?masukan=STATUS#masukan */
function urlKembaliMasukan(string $kembali, string $status): string
{
    if ($kembali === '' || $kembali[0] !== '/' || (isset($kembali[1]) && ($kembali[1] === '/' || $kembali[1] === '\\'))) {
        $kembali = 'index.php';
    }
    $bagian = parse_url($kembali);
    $jalur  = $bagian['path'] ?? 'index.php';
    parse_str($bagian['query'] ?? '', $q);
    unset($q['masukan']);
    $q['masukan'] = $status;
    return $jalur . '?' . http_build_query($q) . '#masukan';
}
