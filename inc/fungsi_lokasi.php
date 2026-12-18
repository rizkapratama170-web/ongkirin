<?php
// fungsi_lokasi.php - saran lokasi untuk satu kata kunci.
// Hemat jatah hit API (100/hari): database dulu, hasil API disimpan di sesi 1 jam,
// dan tiap pengunjung dibatasi jumlah pencarian API per jam.
// Pemanggil harus sudah menjalankan session_start().
require_once __DIR__ . '/api_ongkir.php';
require_once __DIR__ . '/fungsi_db.php';

/** Mengembalikan ['hasil' => [[id, label, zip_code, tampil], ...], 'pesan' => string] */
function saranLokasi(string $kata, int $maks = 10): array
{
    $q = mb_substr(trim($kata), 0, 60);
    if (mb_strlen($q) < 3) {
        return ['hasil' => [], 'pesan' => 'Kata kunci minimal 3 huruf.'];
    }
    $kunci    = mb_strtolower($q);
    $batas    = defined('BATAS_CARI_LOKASI_PER_JAM') ? (int) BATAS_CARI_LOKASI_PER_JAM : 30;
    $sekarang = time();
    $_SESSION['lokasi_api'] = array_values(array_filter($_SESSION['lokasi_api'] ?? [], function ($t) use ($sekarang) {
        return $t > $sekarang - 3600;
    }));

    $hasil = [];
    $pesan = '';

    // 1) lokasi yang pernah dipilih (database, tanpa API)
    try {
        foreach (cariLokasiTersimpan($q, 5) as $r) {
            $hasil[(int) $r['id_lokasi']] = ['id' => (int) $r['id_lokasi'], 'label' => $r['label'], 'zip_code' => (string) $r['kode_pos']];
        }
    } catch (Throwable $e) {
        // database bermasalah: lanjut ke API saja
    }

    // 2) dari API bila belum cukup
    if (count($hasil) < 5) {
        $cache = $_SESSION['cache_lokasi'][$kunci] ?? null;
        if ($cache && $cache['t'] > $sekarang - 3600) {
            $dariApi = $cache['data'];
        } elseif (count($_SESSION['lokasi_api']) >= $batas) {
            $dariApi = [];
            $pesan = 'Batas pencarian lokasi sementara tercapai. Coba lagi nanti.';
        } else {
            $_SESSION['lokasi_api'][] = $sekarang;
            $dariApi = cariLokasi($q, 10);
            if ($dariApi) {                                      // jangan simpan hasil kosong/gagal
                $_SESSION['cache_lokasi'][$kunci] = ['t' => $sekarang, 'data' => $dariApi];
                $_SESSION['cache_lokasi'] = array_slice($_SESSION['cache_lokasi'], -50, null, true);
            }
        }
        foreach ($dariApi as $r) {
            if (isset($r['id'], $r['label']) && !isset($hasil[(int) $r['id']])) {
                $hasil[(int) $r['id']] = ['id' => (int) $r['id'], 'label' => (string) $r['label'], 'zip_code' => (string) ($r['zip_code'] ?? '')];
            }
        }
    }

    $hasil = array_slice(array_values($hasil), 0, $maks);
    foreach ($hasil as &$h) { $h['tampil'] = tampilLabel($h['label']); }
    unset($h);
    return ['hasil' => $hasil, 'pesan' => $pesan];
}
