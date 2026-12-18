<?php
// hasil.php
//   POST (dari Beranda): validasi -> panggil API untuk semua kurir -> simpan ke database -> redirect ke hasil.php?id=...
//   GET  (hasil.php?id=): tampilkan tabel perbandingan DARI DATABASE (tanpa memanggil API lagi, jadi
//        refresh atau mengganti urutan/filter tidak memakai jatah hit).
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/api_ongkir.php';
require_once __DIR__ . '/inc/fungsi_db.php';
require_once __DIR__ . '/inc/pengunjung.php';
require_once __DIR__ . '/inc/fungsi_riwayat.php';
require_once __DIR__ . '/inc/data_ekspedisi.php';
require_once __DIR__ . '/inc/fungsi_fitur.php';
require_once __DIR__ . '/inc/fungsi_barang.php';

function urlHasil(int $id, array $param = []): string
{
    // jenis barang yang sedang dipilih ikut terbawa di semua tautan halaman hasil
    if (!array_key_exists('barang', $param) && !empty($GLOBALS['kodeBarangAktif'])) { $param['barang'] = $GLOBALS['kodeBarangAktif']; }
    $param = array_filter($param, function ($v) { return $v !== '' && $v !== null && $v !== false; });
    return 'hasil.php?' . http_build_query(['id' => $id] + $param);
}

//   Fitur: berat volumetrik, cache tarif hari ini (hemat API) + cadangan bila API gagal, rekomendasi "Paling pas".

// ===================== POST: proses pencarian =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_start(['cookie_httponly' => true]);
    $idAsal   = filter_var($_POST['asal_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $idTujuan = filter_var($_POST['tujuan_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $berat    = filter_var($_POST['berat'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);

    // Data lokasi (label, kode pos) diambil dari pilihan yang ditampilkan pilih.php, bukan dari form,
    // sehingga tidak bisa dipalsukan lewat kiriman form.
    $pil = $_SESSION['pilihan'] ?? null;
    $galat = [];
    if (!$pil || (int) ($pil['waktu'] ?? 0) < time() - 1800) {
        $galat[] = 'Pilihan lokasi sudah kedaluwarsa. Ulangi pencarian dari Beranda.';
    } else {
        if (!$idAsal   || !isset($pil['asal'][$idAsal]))     { $galat[] = 'Lokasi asal belum dipilih atau tidak valid.'; }
        if (!$idTujuan || !isset($pil['tujuan'][$idTujuan])) { $galat[] = 'Lokasi tujuan belum dipilih atau tidak valid.'; }
    }
    if ($idAsal && $idAsal === $idTujuan) { $galat[] = 'Lokasi asal dan tujuan tidak boleh sama.'; }
    if (!$berat)                          { $galat[] = 'Berat harus berupa bilangan bulat 1 sampai 100.000 gram.'; }
    $ukuran = bacaUkuran($_POST);
    if (is_string($ukuran))               { $galat[] = $ukuran; }
    if ($galat) { tampilPesan('Data belum lengkap', $galat, 422); }

    // 1. berat yang dipakai = yang lebih besar antara berat timbang dan berat volume
    $infoBerat = beratTagih((int) $berat, $ukuran);
    if ($infoBerat['tagih'] > 100000) { tampilPesan('Paket terlalu besar', ['Berat volume paket melebihi 100.000 gram. Periksa lagi ukurannya.'], 422); }
    $beratPakai = $infoBerat['tagih'];

    $asal   = ['id' => $idAsal,   'label' => $pil['asal'][$idAsal]['label'],     'zip_code' => $pil['asal'][$idAsal]['zip']];
    $tujuan = ['id' => $idTujuan, 'label' => $pil['tujuan'][$idTujuan]['label'], 'zip_code' => $pil['tujuan'][$idTujuan]['zip']];

    // 2. cache: rute + berat yang sama sudah dicari hari ini? salin dari database, tidak memakai jatah API
    $sumber = 'api'; $tanggalSumber = null;
    try {
        $tersimpan = cariTarifTersimpan($idAsal, $idTujuan, $beratPakai, true);
        if ($tersimpan) {
            $id = salinPencarian((int) $tersimpan['id_pencarian']);
            tandaiPencarian($id, tokenPengunjung());
            $sumber = 'cache';
            $tanggalSumber = $tersimpan['tanggal_pencarian'];
        }
    } catch (Throwable $ex) {
        error_log('Ongkirin cache gagal: ' . $ex->getMessage());   // cache gagal: lanjut ke API seperti biasa
    }

    if ($sumber === 'api') {
    $band = bandingkanGabungan($idAsal, $idTujuan, $beratPakai);     // 1 hit API untuk semua kurir
    if (!$band['hasil']) {
        // API gagal (bukan sekadar "tidak tersedia"): pakai tarif tersimpan sampai 7 hari terakhir bila ada
        $alasanApi = reset($band['gagal']);
        if ($alasanApi && $alasanApi !== 'Tidak tersedia untuk rute ini') {
            try {
                $cadangan = cariTarifTersimpan($idAsal, $idTujuan, $beratPakai, false);
                if ($cadangan) {
                    $id = salinPencarian((int) $cadangan['id_pencarian']);
                    tandaiPencarian($id, tokenPengunjung());
                    $sumber = 'cadangan';
                    $tanggalSumber = $cadangan['tanggal_pencarian'];
                }
            } catch (Throwable $ex) {
                error_log('Ongkirin cadangan gagal: ' . $ex->getMessage());
            }
        }
    }
    }

    if ($sumber === 'api' && !$band['hasil']) {
        $pesan = ['Tidak ada ekspedisi yang mengembalikan tarif untuk rute dan berat ini.'];
        $alasan = reset($band['gagal']);
        if ($alasan && $alasan !== 'Tidak tersedia untuk rute ini') { $pesan[] = 'Keterangan dari layanan tarif: ' . $alasan; }
        $pesan[] = 'Coba ubah lokasi (misalnya pilih kecamatan lain) atau berat paket.';
        tampilPesan('Tarif tidak ditemukan', $pesan);
    }

    if ($sumber === 'api') {
        try {
            $id = simpanPencarianLengkap($asal, $tujuan, $beratPakai, $band['hasil']);
            tandaiPencarian($id, tokenPengunjung());
        } catch (Throwable $ex) {
            error_log('Ongkirin simpan gagal: ' . $ex->getMessage());
            tampilPesan('Hasil gagal disimpan', ['Terjadi masalah pada database. Pastikan MySQL di XAMPP menyala dan database ongkirin sudah diimpor.'], 500);
        }
    }

    // keterangan untuk halaman hasil (berat volume, sumber tarif), disimpan di sesi
    $_SESSION['info_hasil'][$id] = ['berat' => $infoBerat, 'sumber' => $sumber, 'tanggal_sumber' => $tanggalSumber];
    $_SESSION['info_hasil'] = array_slice($_SESSION['info_hasil'], -20, null, true);
    $jenisPost = cariJenisBarang($_POST['barang'] ?? '');
    header('Location: ' . urlHasil($id, ['barang' => $jenisPost['kode_jenis'] ?? '']));     // PRG: refresh halaman tidak mengulang pencarian
    exit;
}

// ===================== GET: tampilkan hasil =====================
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { header('Location: index.php'); exit; }

try {
    $kepala = bolehLihatPencarian((int) $id) ? ambilPencarian($id) : null;
    $semuaBaris = $kepala ? ambilHasil($id) : [];
} catch (Throwable $ex) {
    error_log('Ongkirin baca gagal: ' . $ex->getMessage());
    tampilPesan('Database tidak dapat dibaca', ['Pastikan MySQL di XAMPP menyala dan database ongkirin sudah diimpor.'], 500);
}
if (!$kepala)      { tampilPesan('Hasil tidak ditemukan', ['Pencarian dengan nomor itu tidak ada. Mungkin sudah dihapus dari riwayat.'], 404); }
if (!$semuaBaris)  { tampilPesan('Hasil kosong', ['Pencarian ini tidak memiliki data tarif tersimpan.'], 404); }

$urut  = (($_GET['urut'] ?? '') === 'tercepat') ? 'tercepat' : 'termurah';
$semua = isset($_GET['semua']);

$ekspedisi = [];                                         // kode => [nama, jumlah layanan]
foreach ($semuaBaris as $b) {
    $k = $b['kode_ekspedisi'];
    if (!isset($ekspedisi[$k])) { $ekspedisi[$k] = ['nama' => $b['nama_ekspedisi'], 'jumlah' => 0]; }
    $ekspedisi[$k]['jumlah']++;
}
$kurir = (string) ($_GET['kurir'] ?? '');
if (!isset($ekspedisi[$kurir])) { $kurir = ''; }

// 4. jenis barang: ekspedisi yang tidak menerima barang itu dikeluarkan dari rekomendasi
$jenisAktif = cariJenisBarang($_GET['barang'] ?? '');
$kodeBarangAktif = $jenisAktif['kode_jenis'] ?? '';
$aturan = $jenisAktif ? aturanUntukJenis($kodeBarangAktif) : [];
$statusEks = function (string $kode) use ($aturan) { return $aturan[$kode]['status'] ?? 'belum_jelas'; };
$ditolak = function (array $b) use ($jenisAktif, $statusEks) { return $jenisAktif && $statusEks($b['kode_ekspedisi']) === 'tidak'; };
$dasar = array_values(array_filter($semuaBaris, function ($b) use ($ditolak) { return !$ditolak($b); }));
$semuaDitolak = $jenisAktif && !$dasar;
if (!$dasar) { $dasar = $semuaBaris; }               // semua menolak: kartu tetap dihitung, tapi disembunyikan

$termurah = urutkanHasil($dasar, 'termurah')[0];
$tercepat = urutkanHasil($dasar, 'tercepat')[0];
$sama = function ($a, $b) { return $a['kode_ekspedisi'] === $b['kode_ekspedisi'] && $a['kode_layanan'] === $b['kode_layanan']; };

// 3. rekomendasi "paling pas"; kartu sendiri hanya bila berbeda dari Termurah dan Tercepat
$pas = pilihPalingPas($dasar);
$pasBaris = $pas['baris'] ?? null;
$kartuPas = $pasBaris && !$sama($pasBaris, $termurah) && !$sama($pasBaris, $tercepat);
$isPas = function ($b) use ($pasBaris, $sama) { return $pasBaris && $sama($b, $pasBaris); };

// keterangan dari sesi (hanya ada di browser yang melakukan pencarian ini)
$info = null;
if (isset($_COOKIE[session_name()]) && mulaiSesiAman()) { $info = $_SESSION['info_hasil'][$id] ?? null; }

$baris = $kurir === '' ? $semuaBaris : array_values(array_filter($semuaBaris, function ($b) use ($kurir) { return $b['kode_ekspedisi'] === $kurir; }));
$baris = urutkanHasil($baris, $urut);
if ($jenisAktif) {                                    // yang menolak barang ini pindah ke bawah, urutan lain tetap
    $baris = array_merge(array_values(array_filter($baris, function ($b) use ($ditolak) { return !$ditolak($b); })),
                         array_values(array_filter($baris, $ditolak)));
}
$total = count($baris);
$tampil = $semua ? $baris : array_slice($baris, 0, 10);
$tidakMuncul = array_values(array_diff(DAFTAR_KURIR, array_keys($ekspedisi)));

$waktu = date('d/m/Y H:i', strtotime($kepala['tanggal_pencarian']));
$judul = 'Hasil perbandingan';
$aktif = 'beranda';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <p class="label-kecil">Hasil perbandingan</p>
    <h1>Ongkir dari <?= count($ekspedisi) ?> ekspedisi</h1>

    <div class="kartu rute">
        <div><span class="rute-label">Dari</span><strong><?= e(tampilLabel($kepala['asal'])) ?></strong></div>
        <form class="rute-tukar" method="post" action="cari_lagi.php" onsubmit="var b=this.querySelector('button'); setTimeout(function(){ b.disabled = true; }, 0);">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="tukar" value="1">
            <?php if ($kodeBarangAktif): ?><input type="hidden" name="barang" value="<?= e($kodeBarangAktif) ?>"><?php endif; ?>
            <button type="submit" class="rute-panah" title="Tukar arah: cek ongkir sebaliknya"
                    aria-label="Tukar arah: cek ongkir dari <?= e(tampilLabel($kepala['tujuan'])) ?> ke <?= e(tampilLabel($kepala['asal'])) ?>">
                <span class="ikon-maju" aria-hidden="true">&rarr;</span>
                <svg class="ikon-tukar" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4 3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/></svg>
            </button>
            <span class="rute-tukar-teks" aria-hidden="true">Tukar</span>
        </form>
        <div><span class="rute-label">Ke</span><strong><?= e(tampilLabel($kepala['tujuan'])) ?></strong></div>
        <div><span class="rute-label">Berat</span><strong><?= e(beratTampil((int) $kepala['berat_gram'])) ?></strong></div>
    </div>
    <p class="catatan jarak">Dicari pada <?= e($waktu) ?> &middot; <?= count($semuaBaris) ?> layanan &middot;
        <a href="index.php">Ubah pencarian</a></p>

    <?php if ($info && $info['berat']['pakai_volume']): $u = $info['berat']['ukuran']; ?>
        <p class="info-berat">Ukuran <?= (int) $u[0] ?> &times; <?= (int) $u[1] ?> &times; <?= (int) $u[2] ?> cm memberi berat volume
            <strong><?= e(beratTampil((int) $info['berat']['volume'])) ?></strong>, lebih besar dari berat timbang
            <?= e(beratTampil((int) $info['berat']['timbang'])) ?>. Tarif di bawah memakai berat volume.</p>
    <?php elseif ($info && $info['berat']['volume'] !== null): ?>
        <p class="catatan">Berat volume (<?= e(beratTampil((int) $info['berat']['volume'])) ?>) lebih kecil dari berat timbang, jadi tarif memakai berat timbang.</p>
    <?php endif; ?>
    <?php if ($info && $info['sumber'] === 'cache'): ?>
        <p class="info-sumber">Tarif diambil dari pencarian yang sama hari ini (pukul <?= e(date('H:i', strtotime($info['tanggal_sumber']))) ?>), tanpa memanggil API lagi.</p>
    <?php elseif ($info && $info['sumber'] === 'cadangan'): ?>
        <p class="info-sumber info-cadangan">Layanan tarif sedang tidak dapat dihubungi. Yang tampil adalah tarif tersimpan dari
            <?= e(date('d/m/Y H:i', strtotime($info['tanggal_sumber']))) ?>; tarif terbaru bisa sedikit berbeda.</p>
    <?php endif; ?>

    <link rel="stylesheet" href="assets/barang.css?v=<?= (int) @filemtime(__DIR__ . '/assets/barang.css') ?>">
    <?php if ($semuaDitolak): ?>
        <p class="info-sumber info-cadangan">Tidak ada ekspedisi di hasil ini yang menerima <strong><?= e(mb_strtolower($jenisAktif['nama_jenis'])) ?></strong>,
            jadi rekomendasi tidak ditampilkan. Cek <a href="barang.php?jenis=<?= e($kodeBarangAktif) ?>">panduan barang</a> untuk ekspedisi lain.</p>
    <?php else: ?>
    <div class="terbaik">
        <div class="kartu kartu-terbaik">
            <span class="pil">Termurah</span>
            <p class="harga"><?= e(rupiah((int) $termurah['tarif'])) ?></p>
            <p><strong><?= tautanEkspedisi($termurah['kode_ekspedisi'], $termurah['nama_ekspedisi']) ?></strong> &middot; <?= e($termurah['kode_layanan']) ?></p>
            <p class="catatan">Estimasi <?= e(estimasiTampil($termurah['estimasi'])) ?></p>
        </div>
        <div class="kartu kartu-terbaik">
            <span class="pil pil-biru">Tercepat</span>
            <p class="harga"><?= e(estimasiTampil($tercepat['estimasi'])) ?></p>
            <p><strong><?= tautanEkspedisi($tercepat['kode_ekspedisi'], $tercepat['nama_ekspedisi']) ?></strong> &middot; <?= e($tercepat['kode_layanan']) ?></p>
            <p class="catatan"><?= e(rupiah((int) $tercepat['tarif'])) ?></p>
        </div>
        <?php if ($kartuPas): ?>
        <div class="kartu kartu-terbaik kartu-pas">
            <span class="pil pil-pas">Paling pas</span>
            <p class="harga"><?= e(rupiah((int) $pasBaris['tarif'])) ?></p>
            <p><strong><?= tautanEkspedisi($pasBaris['kode_ekspedisi'], $pasBaris['nama_ekspedisi']) ?></strong> &middot; <?= e($pasBaris['kode_layanan']) ?></p>
            <p class="catatan">Estimasi <?= e(estimasiTampil($pasBaris['estimasi'])) ?> &middot; <?= e($pas['alasan']) ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($pasBaris && !$kartuPas): ?>
        <p class="catatan pas-catatan"><span class="pil pil-pas pil-kecil">Paling pas</span>
            <?= $sama($pasBaris, $termurah) ? 'Layanan termurah ini juga sampai maksimal ' . BATAS_HARI_PAS . ' hari, jadi itulah pilihan paling pas.' : 'Layanan tercepat ini sekaligus pilihan paling pas: ' . e(mb_strtolower($pas['alasan'])) . '.' ?></p>
    <?php endif; ?>
    <?php if ($jenisAktif): ?><p class="catatan">Rekomendasi di atas hanya dari ekspedisi yang tidak menolak <?= e(mb_strtolower($jenisAktif['nama_jenis'])) ?>.</p><?php endif; ?>
    <?php endif; ?>

    <?php if (daftarJenisBarang()):
        $hitungSt = ['bisa' => 0, 'bersyarat' => 0, 'belum_jelas' => 0, 'tidak' => 0];
        $namaTolak = [];
        foreach (array_keys($ekspedisi) as $kodeE) {
            $hitungSt[$statusEks($kodeE)]++;
            if ($statusEks($kodeE) === 'tidak') { $namaTolak[] = namaKurir($kodeE); }
        } ?>
    <div class="kartu panel-barang<?= $jenisAktif ? ' ada-jenis' : '' ?>" id="jenis-barang">
        <div class="panel-barang-atas">
            <form class="pilih-barang" method="get" action="hasil.php">
                <input type="hidden" name="id" value="<?= (int) $id ?>">
                <?php if ($urut !== 'termurah'): ?><input type="hidden" name="urut" value="<?= e($urut) ?>"><?php endif; ?>
                <label for="barang-hasil">Jenis barang</label>
                <select id="barang-hasil" name="barang" class="input" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                    <option value="">Belum dipilih</option>
                    <?php foreach (daftarJenisBarang() as $j): ?>
                        <option value="<?= e($j['kode_jenis']) ?>"<?= $kodeBarangAktif === $j['kode_jenis'] ? ' selected' : '' ?>><?= e($j['nama_jenis']) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="tombol tombol-kecil">Terapkan</button></noscript>
            </form>
            <?php if ($jenisAktif): $terimaN = $hitungSt['bisa'] + $hitungSt['bersyarat']; ?>
                <p class="ringkas-barang">
                    <strong><?= $terimaN ?> dari <?= count($ekspedisi) ?> ekspedisi</strong> di hasil ini menerima barang ini<?= $hitungSt['bersyarat'] ? ' (' . $hitungSt['bersyarat'] . ' bersyarat)' : '' ?><?= $hitungSt['belum_jelas'] ? ', ' . $hitungSt['belum_jelas'] . ' belum jelas' : '' ?>.
                    <?php if ($namaTolak): ?><span class="ringkas-tolak"><?= lencanaStatus('tidak', true) ?> <?= e(implode(', ', $namaTolak)) ?></span><?php endif; ?>
                </p>
            <?php else: ?>
                <p class="catatan">Pilih jenis barang untuk menandai ekspedisi yang tidak menerima barangmu.</p>
            <?php endif; ?>
        </div>
        <?php if ($jenisAktif): ?>
            <details class="detail-aturan"<?= $semuaDitolak ? ' open' : '' ?>>
                <summary>Lihat aturan tiap ekspedisi</summary>
                <ul class="aturan-hasil">
                    <?php foreach (['bisa', 'bersyarat', 'belum_jelas', 'tidak'] as $urutSt):
                        foreach ($ekspedisi as $kodeE => $dE): if ($statusEks($kodeE) !== $urutSt) { continue; } $a = $aturan[$kodeE] ?? null; ?>
                        <li class="<?= $urutSt === 'tidak' ? 'baris-tolak' : '' ?>">
                            <span class="aturan-nama"><?= e(namaKurir($kodeE)) ?></span>
                            <?= lencanaStatus($urutSt) ?>
                            <span class="aturan-catatan"><?= e($a['catatan'] ?? 'Belum ada data aturan untuk ekspedisi ini.') ?></span>
                            <?= $a ? tautanSumber($a) : '' ?>
                        </li>
                    <?php endforeach; endforeach; ?>
                </ul>
                <p class="catatan"><?= e(PERINGATAN_BARANG) ?> <a href="barang.php?jenis=<?= e($kodeBarangAktif) ?>#rincian">Panduan barang lengkap</a></p>
            </details>
        <?php else: ?>
            <p class="catatan panel-barang-tautan"><a href="barang.php">Lihat panduan barang</a></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="kontrol">
        <div class="kelompok">
            <span class="kontrol-judul">Urutkan</span>
            <a class="chip" href="<?= e(urlHasil($id, ['urut' => 'termurah', 'kurir' => $kurir, 'semua' => $semua ? 1 : ''])) ?>"<?= $urut === 'termurah' ? ' aria-current="true"' : '' ?>>Termurah</a>
            <a class="chip" href="<?= e(urlHasil($id, ['urut' => 'tercepat', 'kurir' => $kurir, 'semua' => $semua ? 1 : ''])) ?>"<?= $urut === 'tercepat' ? ' aria-current="true"' : '' ?>>Tercepat</a>
        </div>
        <div class="kelompok">
            <span class="kontrol-judul">Ekspedisi</span>
            <a class="chip" href="<?= e(urlHasil($id, ['urut' => $urut])) ?>"<?= $kurir === '' ? ' aria-current="true"' : '' ?>>Semua (<?= count($semuaBaris) ?>)</a>
            <?php foreach ($ekspedisi as $kode => $info): ?>
                <a class="chip" href="<?= e(urlHasil($id, ['urut' => $urut, 'kurir' => $kode])) ?>"<?= $kurir === $kode ? ' aria-current="true"' : '' ?>><?= e($info['nama']) ?> (<?= (int) $info['jumlah'] ?>)</a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bungkus-tabel">
        <table class="tabel-hasil">
            <caption class="sr-only">Perbandingan tarif dan estimasi pengiriman, diurutkan <?= e($urut) ?></caption>
            <thead><tr><th scope="col">Ekspedisi</th><th scope="col">Layanan</th><th scope="col">Estimasi</th><th scope="col" class="angka">Tarif</th><th scope="col"><span class="sr-only">Label</span></th></tr></thead>
            <tbody>
            <?php foreach ($tampil as $b): $tolak = $ditolak($b); ?>
                <tr<?= $tolak ? ' class="baris-tolak"' : '' ?>>
                    <td data-label="Ekspedisi"><?= tautanEkspedisi($b['kode_ekspedisi'], $b['nama_ekspedisi']) ?>
                        <?php if (!$semuaDitolak && $sama($b, $termurah)): ?><span class="pil pil-kecil">Termurah</span><?php endif; ?>
                        <?php if (!$semuaDitolak && $sama($b, $tercepat)): ?><span class="pil pil-biru pil-kecil">Tercepat</span><?php endif; ?>
                        <?php if (!$semuaDitolak && $isPas($b)): ?><span class="pil pil-pas pil-kecil">Paling pas</span><?php endif; ?>
                        <?php if ($jenisAktif): ?><span class="lencana-baris"><?= lencanaStatus($statusEks($b['kode_ekspedisi']), true) ?></span><?php endif; ?></td>
                    <td data-label="Layanan"><strong><?= e($b['kode_layanan']) ?></strong>
                        <?php if (!empty($b['deskripsi'])): ?><span class="sub"><?= e($b['deskripsi']) ?></span><?php endif; ?></td>
                    <td data-label="Estimasi"><?= e(estimasiTampil($b['estimasi'])) ?></td>
                    <td data-label="Tarif" class="angka"><?= e(rupiah((int) $b['tarif'])) ?></td>
                    <td data-label="Label" class="aksi-sel"><a class="tombol tombol-sekunder tombol-kecil" href="label.php?<?= e(http_build_query(['id' => $id, 'k' => $b['kode_ekspedisi'], 'l' => $b['kode_layanan']])) ?>" title="Isi alamat pengirim & penerima lalu cetak label paket">Cetak label</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total > 10): ?>
        <p class="tengah"><?php if ($semua): ?>
            <a class="tombol tombol-sekunder" href="<?= e(urlHasil($id, ['urut' => $urut, 'kurir' => $kurir])) ?>">Tampilkan 10 teratas</a>
        <?php else: ?>
            <a class="tombol tombol-sekunder" href="<?= e(urlHasil($id, ['urut' => $urut, 'kurir' => $kurir, 'semua' => 1])) ?>">Lihat semua <?= (int) $total ?> layanan</a>
        <?php endif; ?></p>
    <?php endif; ?>

    <?php if ($tidakMuncul): ?>
        <p class="catatan">Tidak tersedia untuk rute ini: <?= e(implode(', ', array_map('namaKurir', $tidakMuncul))) ?>.</p>
    <?php endif; ?>
    <p class="catatan">Tarif dan estimasi berasal dari RajaOngkir dan dapat berubah sewaktu-waktu. Layanan khusus seperti kargo atau trucking ikut ditampilkan apa adanya.</p>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
