<?php
// label.php - cetak label pengiriman (alamat pengirim & penerima) dari satu layanan di hasil perbandingan.
// Lokasi asal/tujuan, ekspedisi, layanan, berat, dan ongkir diisi otomatis dari pencarian.
// Nama, nomor HP, dan alamat TIDAK dikirim ke server dan TIDAK disimpan di database:
// semuanya diproses di browser (assets/label.js) lalu dicetak lewat fitur cetak browser.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/fungsi_db.php';
require_once __DIR__ . '/inc/pengunjung.php';
require_once __DIR__ . '/inc/fungsi_riwayat.php';
require_once __DIR__ . '/inc/data_ekspedisi.php';

$id      = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$kodeEks = (string) ($_GET['k'] ?? '');
$kodeLay = (string) ($_GET['l'] ?? '');
if (!$id) { header('Location: index.php'); exit; }

try {
    $kepala = null; $pilihan = null;
    if (bolehLihatPencarian((int) $id)) {
        // Q21: rute + kode pos asal & tujuan untuk label (lokasi dipakai dua kali: asal dan tujuan)
        $st = db()->prepare(
            'SELECT p.id_pencarian, p.berat_gram, la.label AS asal, la.kode_pos AS pos_asal,
                    lt.label AS tujuan, lt.kode_pos AS pos_tujuan
             FROM pencarian p
             JOIN lokasi la ON la.id_lokasi = p.id_lokasi_asal
             JOIN lokasi lt ON lt.id_lokasi = p.id_lokasi_tujuan
             WHERE p.id_pencarian = :id');
        $st->execute([':id' => $id]);
        $kepala = $st->fetch() ?: null;
        if ($kepala) {
            foreach (ambilHasil($id) as $b) {
                if ($b['kode_ekspedisi'] === $kodeEks && $b['kode_layanan'] === $kodeLay) { $pilihan = $b; break; }
            }
        }
    }
} catch (Throwable $ex) {
    error_log('Ongkirin label gagal: ' . $ex->getMessage());
    tampilPesan('Database tidak dapat dibaca', ['Coba lagi beberapa saat lagi.'], 500);
}
if (!$kepala)  { tampilPesan('Hasil tidak ditemukan', ['Pencarian itu tidak ada, sudah dihapus, atau bukan milik browser ini.'], 404); }
if (!$pilihan) { tampilPesan('Layanan tidak ditemukan', ['Pilih layanan dari tabel hasil perbandingan, lalu klik "Cetak label".'], 404, 'hasil.php?id=' . (int) $id, 'Kembali ke hasil'); }

// label lokasi dari API: "KELURAHAN, KECAMATAN, KOTA, PROVINSI, KODEPOS" -> tanpa kode pos di ujung
$wilayah = function (string $label, ?string $pos): string {
    $label = tampilLabel($label);
    if ($pos) { $label = preg_replace('/,\s*' . preg_quote($pos, '/') . '\s*$/', '', $label); }
    return $label;
};
$data = [
    'ekspedisi'   => $pilihan['nama_ekspedisi'],
    'kodeEks'     => $pilihan['kode_ekspedisi'],
    'layanan'     => $pilihan['kode_layanan'],
    'deskripsi'   => (string) ($pilihan['deskripsi'] ?? ''),
    'estimasi'    => estimasiTampil($pilihan['estimasi']),
    'ongkir'      => rupiah((int) $pilihan['tarif']),
    'berat'       => rtrim(rtrim(number_format((int) $kepala['berat_gram'] / 1000, 2, ',', '.'), '0'), ',') . ' kg',
    'asal'        => $wilayah($kepala['asal'], $kepala['pos_asal']),
    'posAsal'     => (string) $kepala['pos_asal'],
    'tujuan'      => $wilayah($kepala['tujuan'], $kepala['pos_tujuan']),
    'posTujuan'   => (string) $kepala['pos_tujuan'],
];
$logo = logoEkspedisi($pilihan['kode_ekspedisi']);

$judul = 'Cetak label pengiriman';
$aktif = 'beranda';
require __DIR__ . '/inc/_header.php';
?>
<link rel="stylesheet" href="assets/label.css?v=<?= filemtime(__DIR__ . '/assets/label.css') ?>">
<section class="wadah halaman halaman-label">
    <p class="label-kecil">Label pengiriman</p>
    <h1>Cetak label paket</h1>
    <p class="lead">Isi data pengirim dan penerima, lalu cetak dan tempel di paket. Tidak perlu menulis alamat dengan tangan.</p>
    <p class="catatan">Data di halaman ini <strong>tidak dikirim ke server dan tidak disimpan</strong> di database Ongkirin!.
        Nomor resi resmi tetap diberikan petugas ekspedisi saat paket diserahkan.
        <a href="hasil.php?id=<?= (int) $id ?>">Kembali ke hasil</a></p>

    <noscript><p class="galat-info">Fitur ini membutuhkan JavaScript. Aktifkan JavaScript di browser lalu muat ulang halaman.</p></noscript>

    <div class="label-tata">
        <!-- Sengaja TANPA <form>: isian tidak mungkin terkirim ke server -->
        <div class="kartu label-isian" id="isian-label">
            <div class="label-pilihan">
                <span class="pil"><?= e($data['ekspedisi']) ?> &middot; <?= e($data['layanan']) ?></span>
                <span class="catatan"><?= e($data['ongkir']) ?> &middot; <?= e($data['estimasi']) ?> &middot; <?= e($data['berat']) ?></span>
            </div>

            <fieldset>
                <legend>Pengirim</legend>
                <div class="kolom"><label for="kirim-nama">Nama pengirim</label>
                    <input class="input" id="kirim-nama" data-isi="kirimNama" maxlength="60" autocomplete="name" required></div>
                <div class="kolom"><label for="kirim-hp">No. HP pengirim</label>
                    <input class="input" id="kirim-hp" data-isi="kirimHp" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="08xx-xxxx-xxxx" required></div>
                <div class="kolom"><label for="kirim-alamat">Alamat pengirim</label>
                    <textarea class="input" id="kirim-alamat" data-isi="kirimAlamat" rows="2" maxlength="160" placeholder="Nama jalan, nomor rumah, RT/RW" required></textarea>
                    <span class="sub">Wilayah: <?= e($data['asal']) ?> <?= e($data['posAsal']) ?></span></div>
                <label class="centang"><input type="checkbox" id="ingat-pengirim"> Ingat data pengirim di browser ini</label>
            </fieldset>

            <fieldset>
                <legend>Penerima</legend>
                <div class="kolom"><label for="terima-nama">Nama penerima</label>
                    <input class="input" id="terima-nama" data-isi="terimaNama" maxlength="60" required></div>
                <div class="kolom"><label for="terima-hp">No. HP penerima</label>
                    <input class="input" id="terima-hp" data-isi="terimaHp" maxlength="20" inputmode="tel" placeholder="08xx-xxxx-xxxx" required></div>
                <div class="kolom"><label for="terima-alamat">Alamat penerima</label>
                    <textarea class="input" id="terima-alamat" data-isi="terimaAlamat" rows="2" maxlength="160" placeholder="Nama jalan, nomor rumah, RT/RW" required></textarea>
                    <span class="sub">Wilayah: <?= e($data['tujuan']) ?> <?= e($data['posTujuan']) ?></span></div>
                <div class="kolom"><label for="terima-patokan">Patokan <span class="sub">(opsional)</span></label>
                    <input class="input" id="terima-patokan" data-isi="patokan" maxlength="80" placeholder="Contoh: depan masjid, pagar hijau"></div>
            </fieldset>

            <fieldset>
                <legend>Paket</legend>
                <div class="label-dua">
                    <div class="kolom"><label for="isi-paket">Isi paket</label>
                        <input class="input" id="isi-paket" data-isi="isiPaket" maxlength="60" placeholder="Contoh: Baju, 2 pcs"></div>
                    <div class="kolom"><label for="jumlah-koli">Jumlah koli</label>
                        <input class="input" id="jumlah-koli" data-isi="koli" type="number" min="1" max="99" value="1"></div>
                </div>
                <div class="kolom"><label for="catatan-paket">Catatan <span class="sub">(opsional)</span></label>
                    <input class="input" id="catatan-paket" data-isi="catatan" maxlength="60" placeholder="Contoh: Mudah pecah, jangan dibanting"></div>
                <label class="centang"><input type="checkbox" id="tampil-ongkir" checked> Tampilkan perkiraan ongkir di label</label>
            </fieldset>

            <fieldset>
                <legend>Kertas</legend>
                <label class="centang"><input type="radio" name="kertas" value="label" checked> Label 10 &times; 15 cm (printer label/thermal)</label>
                <label class="centang"><input type="radio" name="kertas" value="a4"> Kertas A4 (label di pojok kiri atas, lalu digunting)</label>
            </fieldset>

            <p class="galat-info" id="galat-label" role="alert" hidden></p>
            <div class="baris-aksi">
                <button type="button" class="tombol" id="tombol-cetak">Cetak label</button>
                <button type="button" class="tombol tombol-sekunder" id="tombol-kosongkan">Kosongkan</button>
            </div>
        </div>

        <!-- Pratinjau = yang dicetak -->
        <div class="label-pratinjau">
            <p class="kontrol-judul">Pratinjau</p>
            <div class="label-cetak" id="label-cetak" aria-label="Pratinjau label pengiriman">
                <div class="lb-kepala">
                    <div class="lb-eks">
                        <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" width="40" height="40"><?php endif; ?>
                        <div><strong><?= e($data['ekspedisi']) ?></strong><span><?= e(preg_match('/\p{L}/u', $data['deskripsi']) ? $data['deskripsi'] : 'Estimasi ' . $data['estimasi']) ?></span></div>
                    </div>
                    <div class="lb-layanan"><?= e($data['layanan']) ?></div>
                </div>

                <div class="lb-blok lb-penerima">
                    <div class="lb-judul">PENERIMA</div>
                    <div class="lb-nama" data-tampil="terimaNama">Nama penerima</div>
                    <div class="lb-hp" data-tampil="terimaHp">No. HP</div>
                    <div data-tampil="terimaAlamat">Alamat penerima</div>
                    <div class="lb-patokan" data-tampil="patokan" data-awalan="Patokan: "></div>
                    <div class="lb-wilayah"><?= e($data['tujuan']) ?></div>
                    <div class="lb-pos"><span>KODE POS</span> <?= e($data['posTujuan']) ?></div>
                </div>

                <div class="lb-blok lb-pengirim">
                    <div class="lb-judul">PENGIRIM</div>
                    <div><strong data-tampil="kirimNama">Nama pengirim</strong> &middot; <span data-tampil="kirimHp">No. HP</span></div>
                    <div data-tampil="kirimAlamat">Alamat pengirim</div>
                    <div class="lb-wilayah"><?= e($data['asal']) ?> <?= e($data['posAsal']) ?></div>
                </div>

                <div class="lb-paket">
                    <div><span>Berat</span><strong><?= e($data['berat']) ?></strong></div>
                    <div><span>Koli</span><strong data-tampil="koli">1</strong></div>
                    <div class="lb-ongkir"><span>Ongkir (perkiraan)</span><strong><?= e($data['ongkir']) ?></strong></div>
                </div>
                <div class="lb-baris"><span>Isi:</span> <span data-tampil="isiPaket">-</span></div>
                <div class="lb-baris lb-catatan" data-tampil="catatan" data-awalan="Catatan: "></div>

                <div class="lb-kaki">
                    <div>No. resi: <span class="lb-garis"></span></div>
                    <div class="lb-tanggal"><span id="lb-tanggal"></span> &middot; dibuat di Ongkirin!</div>
                </div>
            </div>
        </div>
    </div>
</section>
<script src="assets/label.js?v=<?= filemtime(__DIR__ . '/assets/label.js') ?>" defer></script>
<?php require __DIR__ . '/inc/_footer.php'; ?>
