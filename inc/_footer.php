</main>
<?php
// _footer.php - bagian bawah semua halaman: kolom merek, menu, ekspedisi, status data,
// kotak masukan, bilah hak cipta, dan logo besar Ongkirin! di paling bawah.
require_once __DIR__ . '/data_ekspedisi.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/fungsi_masukan.php';

$bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tanggalId = function (int $ts) use ($bulanId): string {
    return date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};

// "Terakhir diperbarui" = waktu file website (halaman, inc, assets) terakhir diubah
$waktuUbah = 0;
foreach (array_merge(glob(__DIR__ . '/../*.php') ?: [], glob(__DIR__ . '/*.php') ?: [],
                     glob(__DIR__ . '/../assets/*.css') ?: [], glob(__DIR__ . '/../assets/*.js') ?: []) as $berkas) {
    if (in_array(basename($berkas), ['masukan_data.php', 'admin_kredensial.php'], true)) { continue; }
    $waktuUbah = max($waktuUbah, (int) @filemtime($berkas));
}
if (!$waktuUbah) { $waktuUbah = time(); }

// status data dari database (jika database mati, footer tetap tampil)
$statusData = null;
try {
    $statusData = db()->query(
        'SELECT (SELECT MAX(tanggal_pencarian) FROM pencarian) AS terakhir,
                (SELECT COUNT(*) FROM pencarian WHERE DATE(tanggal_pencarian) = CURDATE()) AS hari_ini,
                (SELECT COUNT(*) FROM ekspedisi) AS ekspedisi')->fetch();
} catch (Throwable $ex) {
    $statusData = null;
}
$waktuLalu = function (?string $waktu): string {
    if (!$waktu) { return 'belum ada'; }
    $detik = max(0, time() - strtotime($waktu));
    if ($detik < 60)    { return 'baru saja'; }
    if ($detik < 3600)  { return floor($detik / 60) . ' menit lalu'; }
    if ($detik < 86400) { return floor($detik / 3600) . ' jam lalu'; }
    return floor($detik / 86400) . ' hari lalu';
};

$menuKaki  = $menu ?? ['beranda' => ['index.php', 'Beranda'], 'riwayat' => ['riwayat.php', 'Riwayat'], 'tentang' => ['tentang.php', 'Tentang']];
// daftar ekspedisi = yang benar-benar tercatat di database (sama dengan halaman Ekspedisi & logo di Beranda)
try {
    $kurirKaki = db()->query('SELECT kode_ekspedisi FROM ekspedisi ORDER BY nama_ekspedisi')->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) { $kurirKaki = []; }
if (!$kurirKaki) { $kurirKaki = defined('DAFTAR_KURIR') ? DAFTAR_KURIR : array_keys(SITUS_EKSPEDISI); }   // database masih kosong
if (isset($menuKaki['admin'])) { $menuKaki['admin_masukan'] = ['admin_masukan.php', 'Masukan (admin)']; }

// kotak masukan: status setelah dikirim (?masukan=...) dan alamat halaman ini untuk kembali
$statusMasukan = (string) ($_GET['masukan'] ?? '');
$pesanMasukan = [
    'terkirim' => ['ok', 'Terima kasih! Masukanmu sudah kami terima.'],
    'pendek'   => ['galat', 'Pesan minimal ' . MASUKAN_MIN . ' dan maksimal ' . MASUKAN_MAKS . ' karakter.'],
    'batas'    => ['galat', 'Kamu sudah mengirim beberapa masukan. Coba lagi sekitar satu jam lagi.'],
    'gagal'    => ['galat', 'Masukan gagal disimpan. Coba lagi nanti.'],
][$statusMasukan] ?? null;
$alamatIni = (string) ($_SERVER['REQUEST_URI'] ?? '/');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { $alamatIni = 'index.php'; }
?>
<footer class="kaki">
    <div class="kaki-rute" aria-hidden="true"><span class="kaki-truk"></span></div>

    <div class="wadah kaki-kisi">
        <div class="kaki-merek">
            <a class="merek" href="index.php">Ongkirin<span>!</span></a>
            <p class="kaki-slogan">Website untuk memudahkan mencari tarif ongkir dari berbagai ekspedisi dengan hasil perbandingan. Gak bikin emosi!</p>
            <ul class="kaki-lencana">
                <li><span class="lencana-titik" aria-hidden="true"></span>Mendukung SDG 9</li>
                <li>Data tarif: RajaOngkir</li>
                <li>Pengiriman domestik</li>
            </ul>
        </div>

        <nav class="kaki-kolom" aria-label="Menu bawah">
            <h2 class="kaki-judul">Menu</h2>
            <ul>
                <?php foreach ($menuKaki as $kode => [$url, $nama]): ?>
                    <li><a href="<?= e($url) ?>"<?= ($aktif ?? '') === $kode ? ' aria-current="page"' : '' ?>><?= e($nama) ?></a></li>
                <?php endforeach; ?>
                <li><a href="index.php#asal">Cek ongkir sekarang</a></li>
                <li><a href="barang.php">Panduan barang</a></li>
            </ul>
        </nav>

        <div class="kaki-kolom">
            <h2 class="kaki-judul">Ekspedisi</h2>
            <ul class="kaki-ekspedisi">
                <?php foreach ($kurirKaki as $kode): $situs = situsEkspedisi($kode); $nama = NAMA_SINGKAT_EKSPEDISI[$kode] ?? strtoupper($kode); ?>
                    <li><?php if ($situs): ?><a href="<?= e($situs) ?>" target="_blank" rel="noopener noreferrer"><?= e($nama) ?><span class="ikon-luar" aria-hidden="true">&#8599;</span><span class="sr-only"> (tab baru)</span></a><?php else: ?><?= e($nama) ?><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="kaki-kolom">
            <h2 class="kaki-judul">Status</h2>
            <dl class="kaki-status">
                <div><dt>Terakhir diperbarui</dt><dd><time datetime="<?= e(date('Y-m-d', $waktuUbah)) ?>"><?= e($tanggalId($waktuUbah)) ?></time></dd></div>
                <?php if ($statusData): ?>
                    <div><dt>Tarif terakhir dicek</dt><dd><span class="titik-hidup" aria-hidden="true"></span><?= e($waktuLalu($statusData['terakhir'])) ?></dd></div>
                    <div><dt>Pencarian hari ini</dt><dd><?= (int) $statusData['hari_ini'] ?></dd></div>
                    <div><dt>Ekspedisi tercatat</dt><dd><?= (int) $statusData['ekspedisi'] ?></dd></div>
                <?php else: ?>
                    <div><dt>Database</dt><dd>sedang tidak terhubung</dd></div>
                <?php endif; ?>
            </dl>
        </div>
    </div>

    <section class="wadah kaki-masukan" id="masukan" aria-labelledby="judul-masukan">
        <div class="masukan-teks">
            <h2 class="kaki-judul" id="judul-masukan">Kotak masukan</h2>
            <p class="masukan-ajak">Ada saran, nemu error, atau sekadar mau bilang makasih?</p>
            <p class="masukan-catatan">Tanpa login, tanpa email. Masukanmu dibaca langsung oleh tim Ongkirin!</p>
        </div>
        <form class="masukan-form" action="masukan.php" method="post">
            <input type="hidden" name="kembali" value="<?= e($alamatIni) ?>">
            <div class="masukan-jebakan" aria-hidden="true"><label>Situs <input type="text" name="situs" tabindex="-1" autocomplete="off"></label></div>
            <fieldset class="masukan-jenis">
                <legend class="sr-only">Jenis masukan</legend>
                <?php foreach (JENIS_MASUKAN as $kode => $nama): ?>
                    <label><input type="radio" name="jenis" value="<?= e($kode) ?>"<?= $kode === 'saran' ? ' checked' : '' ?>><span><?= e($nama) ?></span></label>
                <?php endforeach; ?>
            </fieldset>
            <label class="sr-only" for="pesan-masukan">Isi masukan</label>
            <div class="masukan-baris">
                <textarea id="pesan-masukan" name="pesan" class="input" rows="2" required minlength="<?= MASUKAN_MIN ?>" maxlength="<?= MASUKAN_MAKS ?>"
                          placeholder="Tulis masukanmu di sini..."></textarea>
                <button type="submit" class="tombol">Kirim</button>
            </div>
            <?php if ($pesanMasukan): ?>
                <p class="masukan-status masukan-<?= e($pesanMasukan[0]) ?>" role="status"><?= e($pesanMasukan[1]) ?></p>
            <?php endif; ?>
        </form>
    </section>

        <div class="wadah kaki-bawah">
        <div class="kaki-hak">
            <p>&copy; <?= date('Y') ?> Ongkirin! &middot; Tugas Besar Basis Data dan Pemrograman &middot; 2LA &middot; Design by : Rizki, Syifa, Alya, & Fidela</p>
            <img class="kaki-kampus" src="assets/ikon/logo-logistics.png" width="230" height="58"
                 alt="Logistics Management, Universitas Logistik dan Bisnis Internasional" loading="lazy">
        </div>
        <p class="kaki-doa">Emosi mengembang, Ongkirin! datang</p>
        <a class="kaki-atas" href="#">Kembali ke atas <span aria-hidden="true">&uarr;</span></a>
    </div>
    <a class="kaki-logo" href="index.php" aria-label="Ongkirin!, ke Beranda">
        <span class="kaki-logo-truk" aria-hidden="true"></span><span class="kaki-logo-teks" aria-hidden="true">Ongkirin<em>!</em></span>
    </a>
</footer>
<script src="assets/suara.js?v=<?= filemtime(__DIR__ . '/../assets/suara.js') ?>" defer></script>
<!-- tampilan: rute-malam -->
<script src="assets/tema.js?v=<?= filemtime(__DIR__ . '/../assets/tema.js') ?>" defer></script>
<script src="assets/animasi.js?v=<?= filemtime(__DIR__ . '/../assets/animasi.js') ?>" defer></script>
<script src="assets/gemercik.js?v=<?= filemtime(__DIR__ . '/../assets/gemercik.js') ?>" defer></script>
</body>
</html>
