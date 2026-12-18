<?php
// api_ongkir.php - semua komunikasi dengan API RajaOngkir ada di sini.
// API key hanya dipakai di sisi server (PHP), tidak pernah dikirim ke browser.
require_once __DIR__ . '/config.php';

/**
 * Panggil satu endpoint API.
 * Mengembalikan: ['ok'=>bool, 'pesan'=>string, 'data'=>array, 'http'=>int, 'mentah'=>array]
 */
function panggilApi(string $metode, string $endpoint, array $data = []): array
{
    $url = RAJAONGKIR_BASE . $endpoint;
    $opsi = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => ['key: ' . RAJAONGKIR_KEY],
    ];
    if ($metode === 'GET') {
        if ($data) { $url .= '?' . http_build_query($data); }
    } else {                                   // POST, form-urlencoded
        $opsi[CURLOPT_POST]       = true;
        $opsi[CURLOPT_POSTFIELDS] = http_build_query($data);
    }
    $opsi[CURLOPT_URL] = $url;

    $ch = curl_init();
    curl_setopt_array($ch, $opsi);
    $isi  = curl_exec($ch);
    $err  = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($isi === false) {
        return ['ok' => false, 'pesan' => 'Gagal terhubung ke API: ' . $err, 'data' => [], 'http' => 0, 'mentah' => []];
    }
    $json = json_decode($isi, true);
    if (!is_array($json)) {
        return ['ok' => false, 'pesan' => 'Respons API bukan JSON', 'data' => [], 'http' => $http, 'mentah' => []];
    }
    $kode = (int) ($json['meta']['code'] ?? $http);
    return [
        'ok'     => ($kode === 200),
        'pesan'  => (string) ($json['meta']['message'] ?? ''),
        'data'   => is_array($json['data'] ?? null) ? $json['data'] : [],
        'http'   => $http,
        'mentah' => $json,
    ];
}

/** Cari lokasi (kota/kecamatan/kelurahan/kode pos). Hasil: id, label, zip_code, dst. */
function cariLokasi(string $kata, int $batas = 10): array
{
    if (mb_strlen(trim($kata)) < 3) { return []; }   // hemat panggilan API
    $h = panggilApi('GET', 'destination/domestic-destination',
        ['search' => trim($kata), 'limit' => $batas, 'offset' => 0]);
    return $h['ok'] ? $h['data'] : [];
}

/** Hitung tarif untuk SATU kurir. */
function hitungTarif(int $idAsal, int $idTujuan, int $beratGram, string $kurir): array
{
    // Parameter 'price' sengaja tidak dikirim agar semua layanan kurir tampil.
    return panggilApi('POST', 'calculate/domestic-cost', [
        'origin'      => $idAsal,
        'destination' => $idTujuan,
        'weight'      => $beratGram,
        'courier'     => $kurir,
    ]);
}

/**
 * Hitung tarif untuk semua kurir di DAFTAR_KURIR.
 * Kurir yang gagal (mis. rute tidak didukung) dicatat di 'gagal', tidak menghentikan yang lain.
 */
function bandingkanSemuaKurir(int $idAsal, int $idTujuan, int $beratGram): array
{
    $hasil = [];
    $gagal = [];
    foreach (DAFTAR_KURIR as $kurir) {
        $h = hitungTarif($idAsal, $idTujuan, $beratGram, $kurir);
        if ($h['ok'] && $h['data']) {
            foreach ($h['data'] as $baris) { $hasil[] = $baris; }
        } else {
            $gagal[$kurir] = $h['pesan'] ?: 'Tidak ada layanan';
        }
    }
    return ['hasil' => $hasil, 'gagal' => $gagal];
}

/**
 * Satu permintaan untuk SEMUA kurir di DAFTAR_KURIR (kode digabung dengan tanda titik dua,
 * mis. "jne:sicepat:jnt"). Lebih hemat jatah hit API dan lebih cepat daripada satu kurir per permintaan.
 * Kurir yang tidak muncul di hasil dicatat di 'gagal'.
 */
function bandingkanGabungan(int $idAsal, int $idTujuan, int $beratGram): array
{
    $h = hitungTarif($idAsal, $idTujuan, $beratGram, implode(':', DAFTAR_KURIR));
    $hasil = $h['ok'] ? $h['data'] : [];
    $ada = array_unique(array_column($hasil, 'code'));
    $gagal = [];
    foreach (DAFTAR_KURIR as $k) {
        if (!in_array($k, $ada, true)) {
            $gagal[$k] = $h['ok'] ? 'Tidak tersedia untuk rute ini' : ($h['pesan'] ?: 'Gagal');
        }
    }
    return ['hasil' => $hasil, 'gagal' => $gagal];
}
