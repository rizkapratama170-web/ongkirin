<?php
// pilih.php - langkah 2: pilih lokasi asal dan tujuan dari hasil pencarian kata kunci.
// Murni HTML + PHP. Daftar pilihan disimpan di sesi supaya hasil.php dapat memastikan
// lokasi yang dikirim memang berasal dari daftar ini.
session_start(['cookie_httponly' => true]);
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/fungsi_lokasi.php';
require_once __DIR__ . '/inc/fungsi_fitur.php';
require_once __DIR__ . '/inc/fungsi_barang.php';

$kataAsal   = trim((string) ($_GET['asal'] ?? ''));
$kataTujuan = trim((string) ($_GET['tujuan'] ?? ''));
$berat      = filter_var($_GET['berat'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
$ukuran     = bacaUkuran($_GET);                       // [p, l, t], null, atau pesan galat
$jenisDipilih = cariJenisBarang($_GET['barang'] ?? '');  // null = tidak ditentukan
$kembali    = 'index.php?' . http_build_query(['asal' => $kataAsal, 'tujuan' => $kataTujuan, 'berat' => $_GET['berat'] ?? '',
                                               'p' => $_GET['p'] ?? '', 'l' => $_GET['l'] ?? '', 't' => $_GET['t'] ?? '',
                                               'barang' => $jenisDipilih['kode_jenis'] ?? '']);

$galat = [];
if (mb_strlen($kataAsal) < 3)   { $galat[] = 'Kata kunci lokasi asal minimal 3 huruf.'; }
if (mb_strlen($kataTujuan) < 3) { $galat[] = 'Kata kunci lokasi tujuan minimal 3 huruf.'; }
if (!$berat)                    { $galat[] = 'Berat harus berupa bilangan bulat 1 sampai 100.000 gram.'; }
if (is_string($ukuran))         { $galat[] = $ukuran; }
$infoBerat = (!$galat) ? beratTagih((int) $berat, $ukuran) : null;
if ($infoBerat && $infoBerat['tagih'] > 100000) { $galat[] = 'Berat volume paket melebihi 100.000 gram. Periksa lagi ukurannya.'; }
if ($galat) { tampilPesan('Data belum lengkap', $galat, 422, $kembali, 'Perbaiki data'); }

$sAsal   = saranLokasi($kataAsal);
$sTujuan = saranLokasi($kataTujuan);

// simpan daftar pilihan di sesi (id => label dan kode pos)
$petakan = function (array $hasil) {
    $peta = [];
    foreach ($hasil as $h) { $peta[$h['id']] = ['label' => $h['label'], 'zip' => $h['zip_code'] !== '' ? $h['zip_code'] : null]; }
    return $peta;
};
$_SESSION['pilihan'] = ['asal' => $petakan($sAsal['hasil']), 'tujuan' => $petakan($sTujuan['hasil']), 'waktu' => time()];

$bisaLanjut = $sAsal['hasil'] && $sTujuan['hasil'];

/** Satu kelompok pilihan lokasi (radio button). */
function kelompokPilihan(string $nama, string $judulKelompok, string $kata, array $saran): void
{ ?>
    <fieldset class="pilihan">
        <legend><?= e($judulKelompok) ?>: &ldquo;<?= e($kata) ?>&rdquo;</legend>
        <?php if (!$saran['hasil']): ?>
            <p class="galat-info">Tidak ada lokasi yang cocok dengan &ldquo;<?= e($kata) ?>&rdquo;. Coba kata kunci lain, misalnya nama kecamatan atau kota.</p>
        <?php else: ?>
            <?php foreach ($saran['hasil'] as $i => $h): ?>
                <label class="opsi">
                    <input type="radio" name="<?= e($nama) ?>_id" value="<?= (int) $h['id'] ?>" required<?= count($saran['hasil']) === 1 ? ' checked' : '' ?>>
                    <span><?= e($h['tampil']) ?></span>
                </label>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($saran['pesan']): ?><p class="catatan"><?= e($saran['pesan']) ?></p><?php endif; ?>
    </fieldset>
<?php }

$judul = 'Pilih lokasi';
$aktif = 'beranda';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman">
    <p class="label-kecil">Langkah 2 dari 3</p>
    <h1>Pilih lokasi yang tepat</h1>
    <p class="catatan jarak">Berat paket: <?= e(beratTampil((int) $berat)) ?><?php if ($ukuran): ?> &middot; ukuran <?= (int) $ukuran[0] ?> &times; <?= (int) $ukuran[1] ?> &times; <?= (int) $ukuran[2] ?> cm<?php endif; ?><?php if ($jenisDipilih): ?> &middot; <?= e($jenisDipilih['nama_jenis']) ?><?php endif; ?> &middot; <a href="<?= e($kembali) ?>">Ubah pencarian</a></p>
    <?php if ($infoBerat['pakai_volume']): ?>
        <p class="info-berat">Berat volume paketmu <strong><?= e(beratTampil($infoBerat['volume'])) ?></strong> lebih besar dari berat timbang,
            jadi ongkir dihitung memakai berat volume (seperti yang dilakukan ekspedisi).</p>
    <?php endif; ?>

    <form class="kartu" action="hasil.php" method="post">
        <input type="hidden" name="berat" value="<?= (int) $berat ?>">
        <?php if ($jenisDipilih): ?><input type="hidden" name="barang" value="<?= e($jenisDipilih['kode_jenis']) ?>"><?php endif; ?>
        <?php if ($ukuran): ?>
            <input type="hidden" name="p" value="<?= (int) $ukuran[0] ?>">
            <input type="hidden" name="l" value="<?= (int) $ukuran[1] ?>">
            <input type="hidden" name="t" value="<?= (int) $ukuran[2] ?>">
        <?php endif; ?>
        <?php kelompokPilihan('asal', 'Lokasi asal', $kataAsal, $sAsal); ?>
        <?php kelompokPilihan('tujuan', 'Lokasi tujuan', $kataTujuan, $sTujuan); ?>
        <div class="aksi">
            <?php if ($bisaLanjut): ?>
                <button type="submit" class="tombol tombol-besar">Bandingkan ongkir</button>
                <p class="catatan">Tarif diambil dari banyak ekspedisi sekaligus. Proses ini bisa memakan beberapa detik.</p>
            <?php else: ?>
                <a class="tombol" href="<?= e($kembali) ?>">Ubah kata kunci</a>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
