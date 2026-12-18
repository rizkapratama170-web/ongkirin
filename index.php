<?php
// index.php - Beranda: kata kunci lokasi asal, kata kunci lokasi tujuan, dan berat paket.
// Murni HTML + PHP (tanpa JavaScript). Validasi memakai atribut HTML5 (required, minlength, min, max)
// dan diperiksa ulang oleh PHP di pilih.php.
$judul = 'Bandingkan ongkir';
$aktif = 'beranda';
require __DIR__ . '/inc/_header.php';
require_once __DIR__ . '/inc/fungsi_barang.php';

$asal   = trim((string) ($_GET['asal'] ?? ''));
$tujuan = trim((string) ($_GET['tujuan'] ?? ''));
$berat  = (string) ($_GET['berat'] ?? '');
$ukP    = (string) ($_GET['p'] ?? '');
$ukL    = (string) ($_GET['l'] ?? '');
$ukT    = (string) ($_GET['t'] ?? '');
$bukaUkuran = ($ukP . $ukL . $ukT) !== '';
$barang = (string) ($_GET['barang'] ?? '');
$jenisBarang = daftarJenisBarang();                 // kosong bila tabel belum diimpor  
?>
<section class="hero">
    <div class="wadah">
        <p class="label-kecil">Perbandingan ongkos kirim</p>
        <h1>Bingung pilih ekspedisi? Bandingkan semuanya di Ongkirin!</h1>
        <p class="lead">Temukan pilihan pengiriman yang sesuai dengan kebutuhan dan anggaranmu. Lebih mudah, transparan, dan praktis.</p>
    </div>
</section>

<section class="wadah">
    <form class="kartu form-cari" action="pilih.php" method="get">
        <div class="baris-lokasi dua">
            <div class="kolom">
                <label for="asal">Lokasi asal</label>
                <input type="text" id="asal" name="asal" class="input" required minlength="3" maxlength="60"
                       autocomplete="off" placeholder="Ketik kelurahan, kecamatan, atau kota"
                       value="<?= e($asal) ?>" aria-describedby="petunjuk-lokasi">
            </div>
            <div class="kolom">
                <label for="tujuan">Lokasi tujuan</label>
                <input type="text" id="tujuan" name="tujuan" class="input" required minlength="3" maxlength="60"
                       autocomplete="off" placeholder="Ketik kelurahan, kecamatan, atau kota"
                       value="<?= e($tujuan) ?>" aria-describedby="petunjuk-lokasi">
            </div>
        </div>
        <p class="petunjuk" id="petunjuk-lokasi">Minimal 3 huruf, misalnya &ldquo;Batununggal&rdquo; atau &ldquo;Grogol Jakarta&rdquo;. Di langkah berikutnya kamu memilih lokasi yang tepat dari daftar.</p>

        <link rel="stylesheet" href="assets/barang.css?v=<?= (int) @filemtime(__DIR__ . '/assets/barang.css') ?>">
        <div class="baris-lokasi dua baris-paket<?= $jenisBarang ? '' : ' satu' ?>">
        <div class="kolom kolom-berat">
            <label for="berat">Berat paket (gram)</label>
            <input type="number" id="berat" name="berat" class="input" required min="1" max="100000" step="1"
                   inputmode="numeric" placeholder="Contoh: 1000" list="pilihan-berat" value="<?= e($berat) ?>">
            <datalist id="pilihan-berat">
                <option value="500">500 g</option>
                <option value="1000">1 kg</option>
                <option value="2000">2 kg</option>
                <option value="5000">5 kg</option>
            </datalist>
            <p class="petunjuk">1.000 gram = 1 kg. Maksimal 100.000 gram.</p>
        </div>

        <?php if ($jenisBarang): ?>
        <div class="kolom kolom-barang">
            <label for="barang">Jenis barang <span class="sub-ringkas">(opsional)</span></label>
            <select id="barang" name="barang" class="input" aria-describedby="petunjuk-barang">
                <option value="">Belum dipilih (tampilkan semua)</option>
                <?php foreach ($jenisBarang as $j): ?>
                    <option value="<?= e($j['kode_jenis']) ?>"<?= $barang === $j['kode_jenis'] ? ' selected' : '' ?>><?= e($j['nama_jenis']) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="petunjuk" id="petunjuk-barang">Ekspedisi yang menolak barangmu akan ditandai. <a href="barang.php">Lihat panduan barang</a></p>
        </div>
        <?php endif; ?>
        </div>

        <details class="ukuran-paket"<?= $bukaUkuran ? ' open' : '' ?>>
            <summary>Ukuran paket <span class="sub-ringkas">(opsional, untuk paket besar tapi ringan)</span></summary>
            <p class="petunjuk">Ekspedisi menagih berat yang lebih besar antara berat timbang dan berat volume
                (panjang &times; lebar &times; tinggi &divide; 6.000). Isi ketiganya dalam cm, atau kosongkan semua.</p>
            <div class="baris-ukuran">
                <div class="kolom"><label for="p">Panjang (cm)</label>
                    <input type="number" id="p" name="p" class="input" min="1" max="300" step="1" inputmode="numeric" placeholder="30" value="<?= e($ukP) ?>"></div>
                <div class="kolom"><label for="l">Lebar (cm)</label>
                    <input type="number" id="l" name="l" class="input" min="1" max="300" step="1" inputmode="numeric" placeholder="20" value="<?= e($ukL) ?>"></div>
                <div class="kolom"><label for="t">Tinggi (cm)</label>
                    <input type="number" id="t" name="t" class="input" min="1" max="300" step="1" inputmode="numeric" placeholder="15" value="<?= e($ukT) ?>"></div>
            </div>
        </details>

        <div class="aksi">
            <button type="submit" class="tombol tombol-besar">Cari lokasi</button>
            <p class="catatan">Pengiriman domestik. Tarif dari RajaOngkir.</p>
        </div>
    </form>
</section>

<section class="wadah langkah">
    <h2>Cara kerjanya</h2>
    <ol class="kisi-3">
        <li class="kartu"><span class="nomor">1</span><h3>Isi data kirim</h3><p>Tulis kata kunci lokasi asal dan tujuan, lalu berat paket.</p></li>
        <li class="kartu"><span class="nomor">2</span><h3>Pilih lokasi</h3><p>Pilih lokasi yang paling tepat dari daftar hasil pencarian.</p></li>
        <li class="kartu"><span class="nomor">3</span><h3>Lihat hasil</h3><p>Bandingkan tarif, layanan, dan estimasi dari banyak ekspedisi, lalu urutkan sesuai kebutuhan.</p></li>
    </ol>
</section>

<?php require __DIR__ . '/inc/_logo_ekspedisi.php';
require __DIR__ . '/inc/_footer.php'; ?>
