<?php
// fungsi_barang.php - fitur "Jenis barang": ekspedisi mana yang menerima barang apa.
// Tabel: jenis_barang, sumber_aturan, aturan_kiriman (lihat tambah_jenis_barang.sql).
// Bila tabel belum diimpor, semua fungsi baca mengembalikan data kosong sehingga web tetap jalan
// (fitur hanya tidak tampil).
require_once __DIR__ . '/koneksi.php';

// kode status => [label, kelas CSS, ikon]
const STATUS_BARANG = [
    'bisa'        => ['Bisa dikirim',   'st-bisa',   '✓'],
    'bersyarat'   => ['Bersyarat',      'st-syarat', '!'],
    'tidak'       => ['Tidak menerima', 'st-tidak',  '✕'],
    'belum_jelas' => ['Belum jelas',    'st-ragu',   '?'],
];
const JENIS_SUMBER = ['resmi' => 'Resmi ekspedisi', 'marketplace' => 'S&K kurir di Tokopedia'];
const PERINGATAN_BARANG = 'Aturan dihimpun dari sumber resmi ekspedisi dan S&K kurir di Tokopedia. Ketentuan bisa berubah, jadi pastikan kembali ke ekspedisi sebelum mengirim.';

function labelStatus(string $s): string { return STATUS_BARANG[$s][0] ?? 'Belum jelas'; }

/** Lencana status kecil, mis. "✓ Bisa dikirim". */
function lencanaStatus(string $s, bool $ringkas = false): string
{
    [$label, $kelas, $ikon] = STATUS_BARANG[$s] ?? STATUS_BARANG['belum_jelas'];
    if ($ringkas) { $label = ['bisa' => 'Bisa', 'bersyarat' => 'Syarat', 'tidak' => 'Tidak', 'belum_jelas' => 'Belum'][$s] ?? 'Belum'; }
    return '<span class="st ' . $kelas . '"><span class="st-ikon" aria-hidden="true">' . $ikon . '</span>' . e($label) . '</span>';
}

/** Tautan sumber aturan (tab baru), dengan jenis sumber dan tanggal dicek. */
function tautanSumber(array $a, bool $lengkap = false): string
{
    if (empty($a['url_sumber'])) { return ''; }
    $html = '<a class="tautan-sumber" href="' . e($a['url_sumber']) . '" target="_blank" rel="noopener noreferrer" title="'
          . e($a['nama_sumber'] ?? 'Sumber') . '">Sumber<span aria-hidden="true"> &#8599;</span></a>';
    if ($lengkap) {
        $html .= ' <span class="sub">' . e($a['nama_sumber'] ?? '') . ' &middot; '
               . e(JENIS_SUMBER[$a['jenis_sumber'] ?? ''] ?? '') . ' &middot; dicek ' . e(tanggalPendek($a['tanggal_dicek'] ?? null)) . '</span>';
    }
    return $html;
}

function tanggalPendek(?string $tgl): string
{
    if (!$tgl) { return '-'; }
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** Semua jenis barang urut tampil: [ ['id_jenis','kode_jenis','nama_jenis','keterangan'], ... ]. */
function daftarJenisBarang(): array
{
    static $cache = null;
    if ($cache !== null) { return $cache; }
    try {
        $cache = db()->query('SELECT id_jenis, kode_jenis, nama_jenis, keterangan FROM jenis_barang ORDER BY urutan, nama_jenis')->fetchAll();
    } catch (Throwable $e) {
        $cache = [];                                   // tabel belum ada: fitur dimatikan diam-diam
    }
    return $cache;
}

/** Jenis barang dengan kode itu, atau null. */
function cariJenisBarang(?string $kode): ?array
{
    $kode = (string) $kode;
    if ($kode === '' || !preg_match('/^[a-z_]{2,30}$/', $kode)) { return null; }
    foreach (daftarJenisBarang() as $j) {
        if ($j['kode_jenis'] === $kode) { return $j; }
    }
    return null;
}

// Q22: aturan satu jenis barang untuk semua ekspedisi, lengkap dengan sumbernya (JOIN 3 tabel)
/** kode_ekspedisi => baris aturan (status, catatan, sumber). */
function aturanUntukJenis(string $kodeJenis): array
{
    try {
        $st = db()->prepare(
            'SELECT e.kode_ekspedisi, e.nama_ekspedisi, a.status, a.catatan,
                    s.nama_sumber, s.url_sumber, s.jenis_sumber, s.tanggal_dicek
             FROM aturan_kiriman a
             JOIN ekspedisi     e ON e.id_ekspedisi = a.id_ekspedisi
             JOIN jenis_barang  j ON j.id_jenis     = a.id_jenis
             JOIN sumber_aturan s ON s.id_sumber    = a.id_sumber
             WHERE j.kode_jenis = :k
             ORDER BY FIELD(a.status, "bisa", "bersyarat", "belum_jelas", "tidak"), e.nama_ekspedisi');
        $st->execute([':k' => $kodeJenis]);
        $hasil = [];
        foreach ($st->fetchAll() as $r) { $hasil[$r['kode_ekspedisi']] = $r; }
        return $hasil;
    } catch (Throwable $e) {
        return [];
    }
}

// Q23: semua aturan, untuk matriks Panduan Barang dan kartu di halaman Ekspedisi
/** ['jenis' => [...], 'ekspedisi' => [kode => nama], 'sel' => [kode_jenis][kode_ekspedisi] => aturan] */
function matriksAturan(): array
{
    $hasil = ['jenis' => daftarJenisBarang(), 'ekspedisi' => [], 'sel' => []];
    if (!$hasil['jenis']) { return $hasil; }
    try {
        $rows = db()->query(
            'SELECT j.kode_jenis, e.kode_ekspedisi, e.nama_ekspedisi, a.status, a.catatan,
                    s.nama_sumber, s.url_sumber, s.jenis_sumber, s.tanggal_dicek
             FROM aturan_kiriman a
             JOIN ekspedisi     e ON e.id_ekspedisi = a.id_ekspedisi
             JOIN jenis_barang  j ON j.id_jenis     = a.id_jenis
             JOIN sumber_aturan s ON s.id_sumber    = a.id_sumber
             ORDER BY e.nama_ekspedisi')->fetchAll();
    } catch (Throwable $e) {
        return $hasil;
    }
    foreach ($rows as $r) {
        $hasil['ekspedisi'][$r['kode_ekspedisi']] = $r['nama_ekspedisi'];
        $hasil['sel'][$r['kode_jenis']][$r['kode_ekspedisi']] = $r;
    }
    return $hasil;
}

// Q24: daftar sumber + berapa aturan yang memakainya (LEFT JOIN + GROUP BY)
function daftarSumberAturan(): array
{
    try {
        return db()->query(
            'SELECT s.id_sumber, s.nama_sumber, s.url_sumber, s.jenis_sumber, s.tanggal_dicek, COUNT(a.id_aturan) AS dipakai
             FROM sumber_aturan s
             LEFT JOIN aturan_kiriman a ON a.id_sumber = s.id_sumber
             GROUP BY s.id_sumber, s.nama_sumber, s.url_sumber, s.jenis_sumber, s.tanggal_dicek
             ORDER BY s.jenis_sumber DESC, s.nama_sumber')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** Semua aturan untuk halaman admin (bisa disaring per ekspedisi atau jenis). */
function semuaAturanAdmin(string $kodeEks = '', string $kodeJenis = ''): array
{
    $sql = 'SELECT a.id_aturan, a.status, a.catatan, a.id_sumber, a.diperbarui,
                   e.kode_ekspedisi, e.nama_ekspedisi, j.kode_jenis, j.nama_jenis
            FROM aturan_kiriman a
            JOIN ekspedisi    e ON e.id_ekspedisi = a.id_ekspedisi
            JOIN jenis_barang j ON j.id_jenis     = a.id_jenis
            WHERE (:e1 = "" OR e.kode_ekspedisi = :e2) AND (:j1 = "" OR j.kode_jenis = :j2)
            ORDER BY j.urutan, e.nama_ekspedisi';
    try {
        $st = db()->prepare($sql);
        $st->execute([':e1' => $kodeEks, ':e2' => $kodeEks, ':j1' => $kodeJenis, ':j2' => $kodeJenis]);
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** Ubah satu aturan. Mengembalikan pesan galat atau null bila berhasil. */
function ubahAturan(int $idAturan, string $status, string $catatan, int $idSumber): ?string
{
    if (!isset(STATUS_BARANG[$status]))  { return 'Status tidak dikenal.'; }
    $catatan = trim(preg_replace('/\s+/u', ' ', $catatan));
    if (mb_strlen($catatan) > 255)      { return 'Catatan maksimal 255 karakter.'; }
    $st = db()->prepare('UPDATE aturan_kiriman SET status = :s, catatan = :c, id_sumber = :sb WHERE id_aturan = :id');
    try {
        $st->execute([':s' => $status, ':c' => $catatan === '' ? null : $catatan, ':sb' => $idSumber, ':id' => $idAturan]);
    } catch (PDOException $e) {
        return 'Sumber yang dipilih tidak ada.';
    }
    return null;
}

/** Ubah data satu sumber (nama, alamat, jenis, tanggal dicek). */
function ubahSumberAturan(int $idSumber, string $nama, string $url, string $jenis, string $tanggal): ?string
{
    $nama = trim($nama); $url = trim($url);
    if ($nama === '' || mb_strlen($nama) > 100)                         { return 'Nama sumber 1-100 karakter.'; }
    if (!preg_match('~^https://[^\s"<>]{4,250}$~', $url))               { return 'Alamat sumber harus diawali https://.'; }
    if (!isset(JENIS_SUMBER[$jenis]))                                  { return 'Jenis sumber tidak dikenal.'; }
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal || $d > new DateTime('tomorrow')) { return 'Tanggal dicek tidak valid.'; }
    try {
        db()->prepare('UPDATE sumber_aturan SET nama_sumber = :n, url_sumber = :u, jenis_sumber = :j, tanggal_dicek = :t WHERE id_sumber = :id')
            ->execute([':n' => $nama, ':u' => $url, ':j' => $jenis, ':t' => $tanggal, ':id' => $idSumber]);
    } catch (PDOException $e) {
        return 'Alamat itu sudah dipakai sumber lain.';
    }
    return null;
}
