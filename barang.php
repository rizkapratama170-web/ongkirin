<?php
// barang.php - Panduan Barang: ekspedisi mana yang menerima jenis barang apa, lengkap dengan sumbernya.
// Data dari database: jenis_barang (1) -> (N) aturan_kiriman (N) <- (1) ekspedisi, aturan_kiriman (N) -> (1) sumber_aturan.
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/fungsi_barang.php';

$m = matriksAturan();
$jenisPilih = cariJenisBarang($_GET['jenis'] ?? '');
$sumber = daftarSumberAturan();
$jumlahEks = count($m['ekspedisi']);

// kelompok tampilan (hanya untuk mengelompokkan kartu; jenis baru otomatis masuk "Barang lain")
const KELOMPOK_BARANG = [
    'Dokumen & barang berharga' => ['dokumen', 'dokumen_penting', 'identitas', 'berharga'],
    'Elektronik & cairan'       => ['elektronik', 'cairan', 'parfum'],
    'Makanan & obat'            => ['makanan_kering', 'makanan_basah', 'obat'],
    'Barang lain'               => ['umum', 'pecah_belah', 'hewan', 'tanaman'],
];
// ikon garis sederhana per jenis (SVG 24x24)
const IKON_BARANG = [
    'umum'            => '<path d="M8 3 4 6v4h3v11h10V10h3V6l-4-3a4 4 0 0 1-8 0Z"/>',
    'dokumen'         => '<path d="M14 3H6v18h12V7Z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
    'dokumen_penting' => '<path d="M14 3H6v18h12V7Z"/><path d="M14 3v4h4"/><circle cx="12" cy="13" r="2.5"/><path d="m10.5 15.2-.8 3.3 2.3-1 2.3 1-.8-3.3"/>',
    'identitas'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.6-2 3-2s2.5.5 3 2M14 10h4M14 14h3"/>',
    'berharga'        => '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v6c0 1.7 3.1 3 7 3s7-1.3 7-3V6M5 12v6c0 1.7 3.1 3 7 3s7-1.3 7-3v-6"/>',
    'elektronik'      => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2M12.5 7 10.5 11h3l-2 4"/>',
    'cairan'          => '<path d="M12 3s-6 6.5-6 11a6 6 0 0 0 12 0c0-4.5-6-11-6-11Z"/>',
    'parfum'          => '<rect x="6" y="9" width="12" height="12" rx="3"/><path d="M10 9V6h4v3M12 6V3M14.5 3.5 16 3"/>',
    'makanan_kering'  => '<path d="M3 8 12 3l9 5v8l-9 5-9-5Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
    'makanan_basah'   => '<path d="M12 2v20M4.9 7l14.2 10M4.9 17 19.1 7"/><path d="m9 4 3 2 3-2M9 20l3-2 3 2"/>',
    'pecah_belah'     => '<path d="M7 3h10l-1 8a4 4 0 0 1-8 0Z"/><path d="M12 15v6M8 21h8M11 6l1.5 2-1 2"/>',
    'obat'            => '<rect x="3" y="9" width="18" height="6" rx="3" transform="rotate(-45 12 12)"/><path d="m8.5 8.5 7 7"/>',
    'hewan'           => '<circle cx="6" cy="10" r="1.8"/><circle cx="10" cy="6" r="1.8"/><circle cx="14" cy="6" r="1.8"/><circle cx="18" cy="10" r="1.8"/><path d="M8 17c0-2.5 1.8-5 4-5s4 2.5 4 5c0 1.7-1.3 3-3 2.4a3 3 0 0 0-2 0C9.3 20 8 18.7 8 17Z"/>',
    'tanaman'         => '<path d="M7 14h10l-1.5 7h-7Z"/><path d="M12 14V9M12 9c0-3 2-5 6-5 0 3-2 5-6 5ZM12 11c0-2.5-1.7-4-5-4 0 2.5 1.7 4 5 4Z"/>',
];
function ikonBarang(string $kode): string
{
    $isi = IKON_BARANG[$kode] ?? '<rect x="4" y="4" width="16" height="16" rx="3"/>';
    return '<svg class="ikon-barang" viewBox="0 0 24 24" aria-hidden="true">' . $isi . '</svg>';
}

// hitung per jenis & per ekspedisi
$hitungJenis = [];   // kode_jenis => status => n
$hitungEks = [];     // kode_eks   => status => n
foreach ($m['sel'] as $kodeJ => $perEks) {
    foreach ($perEks as $kodeE => $a) {
        $hitungJenis[$kodeJ][$a['status']] = ($hitungJenis[$kodeJ][$a['status']] ?? 0) + 1;
        $hitungEks[$kodeE][$a['status']]   = ($hitungEks[$kodeE][$a['status']] ?? 0) + 1;
    }
}
$jenisPerKode = array_column($m['jenis'], null, 'kode_jenis');
$kelompok = [];
$sudah = [];
foreach (KELOMPOK_BARANG as $namaK => $daftarKode) {
    foreach ($daftarKode as $k) { if (isset($jenisPerKode[$k])) { $kelompok[$namaK][] = $jenisPerKode[$k]; $sudah[$k] = true; } }
}
foreach ($m['jenis'] as $j) { if (empty($sudah[$j['kode_jenis']])) { $kelompok['Barang lain'][] = $j; } }

// urutkan ekspedisi: paling banyak menerima (bisa dihitung 2, bersyarat 1) di depan
$urutEks = array_keys($m['ekspedisi']);
usort($urutEks, function ($a, $b) use ($hitungEks) {
    $nA = ($hitungEks[$a]['bisa'] ?? 0) * 2 + ($hitungEks[$a]['bersyarat'] ?? 0);
    $nB = ($hitungEks[$b]['bisa'] ?? 0) * 2 + ($hitungEks[$b]['bersyarat'] ?? 0);
    return $nB <=> $nA ?: strcmp($a, $b);
});
$jumlahJenis = count($m['jenis']);
$urutanStatus = ['bisa', 'bersyarat', 'belum_jelas', 'tidak'];

$judul = $jenisPilih ? 'Panduan barang: ' . $jenisPilih['nama_jenis'] : 'Panduan barang';
$aktif = 'ekspedisi';
require __DIR__ . '/inc/_header.php';
?>
<link rel="stylesheet" href="assets/barang.css?v=<?= (int) @filemtime(__DIR__ . '/assets/barang.css') ?>">
<section class="wadah halaman panduan-barang">
    <p class="label-kecil">Panduan barang</p>
    <h1>Barangmu bisa dikirim lewat ekspedisi mana?</h1>
    <p class="lead">Tidak semua ekspedisi menerima semua barang. Pilih jenis barangmu untuk melihat ekspedisi yang menerima, yang bersyarat, dan yang menolak, lengkap dengan sumber aturannya.</p>

    <?php if (!$m['jenis'] || !$m['sel']): ?>
        <div class="kartu kosong-riwayat">
            <h2>Data aturan barang belum tersedia</h2>
            <p class="catatan">Admin perlu mengimpor tambah_jenis_barang.sql ke database terlebih dahulu.</p>
        </div>
    <?php else: ?>

    <ul class="pb-angka">
        <li><strong><?= $jumlahJenis ?></strong> jenis barang</li>
        <li><strong><?= $jumlahEks ?></strong> ekspedisi</li>
        <li><strong><?= count($sumber) ?></strong> sumber aturan</li>
    </ul>

    <!-- 1. pilih barang -->
    <div class="pb-langkah"><span class="pb-nomor">1</span><div><h2>Pilih jenis barangmu</h2><p class="catatan">Bilah warna di tiap kartu menunjukkan berapa ekspedisi yang menerima barang itu.</p></div></div>
    <div class="pb-semua-kelompok">
    <?php foreach ($kelompok as $namaK => $daftar): ?>
        <div class="pb-blok">
            <h3 class="pb-kelompok"><?= e($namaK) ?></h3>
            <ul class="pb-pilihan">
                <?php foreach ($daftar as $j):
                    $h = $hitungJenis[$j['kode_jenis']] ?? [];
                    $terima = ($h['bisa'] ?? 0) + ($h['bersyarat'] ?? 0);
                    $aktifIni = ($jenisPilih['kode_jenis'] ?? '') === $j['kode_jenis']; ?>
                    <li>
                        <a class="pb-kartu<?= $aktifIni ? ' terpilih' : '' ?>" href="barang.php?jenis=<?= e($j['kode_jenis']) ?>#rincian"<?= $aktifIni ? ' aria-current="true"' : '' ?>>
                            <span class="pb-ikon"><?= ikonBarang($j['kode_jenis']) ?></span>
                            <span class="pb-kartu-teks">
                                <span class="pb-kartu-nama"><?= e($j['nama_jenis']) ?></span>
                                <span class="pb-kartu-info"><?= $terima ?>/<?= $jumlahEks ?> ekspedisi menerima</span>
                                <span class="pb-bilah" aria-hidden="true">
                                    <?php foreach ($urutanStatus as $st): if (!empty($h[$st])): ?>
                                        <span class="<?= STATUS_BARANG[$st][1] ?>" style="flex: <?= (int) $h[$st] ?>"></span>
                                    <?php endif; endforeach; ?>
                                </span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
    </div>
    <ul class="legenda-status">
        <?php foreach ($urutanStatus as $s): ?><li><span class="pb-titik <?= STATUS_BARANG[$s][1] ?>" aria-hidden="true"><?= STATUS_BARANG[$s][2] ?></span> <?= e(labelStatus($s)) ?></li><?php endforeach; ?>
    </ul>

    <!-- 2. hasil untuk barang yang dipilih -->
    <div class="pb-langkah" id="rincian"><span class="pb-nomor">2</span><div><h2>Ekspedisi untuk barang ini</h2></div></div>
    <?php if (!$jenisPilih): ?>
        <div class="kartu pb-kosong">
            <p>Klik salah satu jenis barang di atas. Hasilnya muncul di sini, dikelompokkan menjadi
                <?= lencanaStatus('bisa') ?> <?= lencanaStatus('bersyarat') ?> <?= lencanaStatus('belum_jelas') ?> dan <?= lencanaStatus('tidak') ?></p>
        </div>
    <?php else: $sel = $m['sel'][$jenisPilih['kode_jenis']] ?? []; $h = $hitungJenis[$jenisPilih['kode_jenis']] ?? [];
        $terima = ($h['bisa'] ?? 0) + ($h['bersyarat'] ?? 0); ?>
        <div class="kartu pb-rincian">
            <div class="pb-rincian-kepala">
                <span class="pb-ikon pb-ikon-besar"><?= ikonBarang($jenisPilih['kode_jenis']) ?></span>
                <div class="pb-rincian-judul">
                    <h3><?= e($jenisPilih['nama_jenis']) ?></h3>
                    <?php if (!empty($jenisPilih['keterangan'])): ?><p class="catatan"><?= e($jenisPilih['keterangan']) ?></p><?php endif; ?>
                </div>
                <a class="tombol" href="index.php?barang=<?= e($jenisPilih['kode_jenis']) ?>#asal">Cek ongkir barang ini</a>
            </div>
            <p class="pb-simpulan">
                <?php if ($terima === 0): ?>
                    Belum ada ekspedisi yang jelas menerima barang ini. Tanyakan langsung ke agen sebelum mengirim.
                <?php else: ?>
                    <strong><?= $terima ?> dari <?= $jumlahEks ?> ekspedisi</strong> menerima barang ini<?= !empty($h['bersyarat']) ? ' (' . (int) $h['bersyarat'] . ' dengan syarat)' : '' ?><?= !empty($h['tidak']) ? ', ' . (int) $h['tidak'] . ' menolak' : '' ?>.
                <?php endif; ?>
            </p>
            <div class="pb-kolom-status">
                <?php foreach ($urutanStatus as $st):
                    $isi = array_filter($sel, fn($a) => $a['status'] === $st);
                    if (!$isi) { continue; } ?>
                    <section class="pb-grup pb-grup-<?= $st ?>">
                        <h4><?= lencanaStatus($st) ?> <span class="pb-grup-jumlah"><?= count($isi) ?> ekspedisi</span></h4>
                        <ul>
                            <?php foreach ($isi as $kodeE => $a): ?>
                                <li>
                                    <strong><?= e(namaKurir($kodeE)) ?></strong>
                                    <?php if (!empty($a['catatan'])): ?><p><?= e($a['catatan']) ?></p><?php endif; ?>
                                    <a class="tautan-sumber" href="<?= e($a['url_sumber']) ?>" target="_blank" rel="noopener noreferrer">Sumber: <?= e($a['nama_sumber']) ?><span aria-hidden="true"> &#8599;</span></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endforeach; ?>
            </div>
            <p class="catatan pb-peringatan"><?= e(PERINGATAN_BARANG) ?></p>
        </div>
    <?php endif; ?>

    <!-- 3. tabel lengkap -->
    <div class="pb-langkah"><span class="pb-nomor">3</span><div><h2>Tabel lengkap semua ekspedisi</h2><p class="catatan">Ekspedisi diurutkan dari yang paling banyak menerima. Arahkan kursor ke simbol untuk membaca catatannya.</p></div></div>
    <div class="bungkus-matriks" tabindex="0" role="region" aria-label="Tabel aturan barang per ekspedisi">
        <table class="matriks-barang">
            <thead>
                <tr>
                    <th scope="col">Jenis barang</th>
                    <?php foreach ($urutEks as $kodeE): ?><th scope="col"><?= e(namaKurir($kodeE)) ?></th><?php endforeach; ?>
                </tr>
            </thead>
            <?php foreach ($kelompok as $namaK => $daftar): ?>
            <tbody>
                <tr class="baris-kelompok"><th colspan="<?= $jumlahEks + 1 ?>" scope="colgroup"><?= e($namaK) ?></th></tr>
                <?php foreach ($daftar as $j): ?>
                    <tr<?= ($jenisPilih['kode_jenis'] ?? '') === $j['kode_jenis'] ? ' class="baris-aktif"' : '' ?>>
                        <th scope="row"><a href="barang.php?jenis=<?= e($j['kode_jenis']) ?>#rincian"><?= e($j['nama_jenis']) ?></a></th>
                        <?php foreach ($urutEks as $kodeE): $a = $m['sel'][$j['kode_jenis']][$kodeE] ?? null; $st = $a['status'] ?? 'belum_jelas'; ?>
                            <td title="<?= e(namaKurir($kodeE) . ': ' . labelStatus($st) . ($a && $a['catatan'] ? ' - ' . $a['catatan'] : '')) ?>">
                                <span class="pb-titik <?= STATUS_BARANG[$st][1] ?>" role="img" aria-label="<?= e(labelStatus($st)) ?>"><?= STATUS_BARANG[$st][2] ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- 4. ringkasan ekspedisi -->
    <div class="pb-langkah"><span class="pb-nomor">4</span><div><h2>Ekspedisi paling longgar</h2><p class="catatan">Jumlah jenis barang (dari <?= $jumlahJenis ?>) per status di tiap ekspedisi.</p></div></div>
    <div class="kartu pb-peringkat">
        <?php foreach ($urutEks as $i => $kodeE): $r = $hitungEks[$kodeE] ?? []; ?>
            <div class="pb-peringkat-baris">
                <span class="pb-peringkat-nama"><span class="pb-peringkat-no"><?= $i + 1 ?></span><?= e(namaKurir($kodeE)) ?></span>
                <span class="pb-bilah pb-bilah-besar" role="img" aria-label="<?= e(namaKurir($kodeE) . ': ' . (int) ($r['bisa'] ?? 0) . ' bisa, ' . (int) ($r['bersyarat'] ?? 0) . ' bersyarat, ' . (int) ($r['belum_jelas'] ?? 0) . ' belum jelas, ' . (int) ($r['tidak'] ?? 0) . ' tidak') ?>">
                    <?php foreach ($urutanStatus as $st): if (!empty($r[$st])): ?>
                        <span class="<?= STATUS_BARANG[$st][1] ?>" style="flex: <?= (int) $r[$st] ?>" title="<?= e(labelStatus($st) . ': ' . $r[$st]) ?>"><?= (int) $r[$st] ?></span>
                    <?php endif; endforeach; ?>
                </span>
            </div>
        <?php endforeach; ?>
        <ul class="legenda-status legenda-kecil">
            <?php foreach ($urutanStatus as $s): ?><li><span class="pb-kotak <?= STATUS_BARANG[$s][1] ?>" aria-hidden="true"></span> <?= e(labelStatus($s)) ?></li><?php endforeach; ?>
        </ul>
    </div>

    <!-- 5. sumber -->
    <div class="pb-langkah" id="sumber"><span class="pb-nomor">5</span><div><h2>Sumber data</h2><p class="catatan">Semua aturan di halaman ini diambil dari sumber berikut. Klik untuk membaca aslinya.</p></div></div>
    <ul class="pb-sumber">
        <?php foreach ($sumber as $s): ?>
            <li class="kartu">
                <span class="pb-sumber-jenis pb-sumber-<?= e($s['jenis_sumber']) ?>"><?= e(JENIS_SUMBER[$s['jenis_sumber']] ?? '') ?></span>
                <a href="<?= e($s['url_sumber']) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['nama_sumber']) ?><span aria-hidden="true"> &#8599;</span></a>
                <span class="sub">Dicek <?= e(tanggalPendek($s['tanggal_dicek'])) ?> &middot; dipakai <?= (int) $s['dipakai'] ?> aturan</span>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="catatan"><?= e(PERINGATAN_BARANG) ?> &ldquo;Belum jelas&rdquo; berarti sumber tidak menyebut barang itu secara tegas, jadi tanyakan langsung ke agen.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
