<?php
// tentang.php - halaman Tentang (menggantikan "Cara pakai").
$judul = 'Tentang';
$aktif = 'tentang';
require __DIR__ . '/inc/_header.php';
?>
<section class="wadah halaman tentang">
    <p class="label-kecil">Tentang</p>
    <h1>Tentang Ongkirin!</h1>
    <p class="lead">Ongkirin! adalah website perbandingan ongkos kirim. Kamu cukup mengisi lokasi asal, lokasi tujuan, dan berat paket, lalu website menampilkan estimasi ongkir dari banyak ekspedisi sekaligus.</p>

    <div class="kartu tentang-blok">
        <h2>Masalah yang ingin diselesaikan</h2>
        <p>Untuk mengetahui ongkir, kita biasanya harus membuka website ekspedisi satu per satu. Ongkirin! mengumpulkan semuanya di satu halaman supaya perbandingan tarif dan estimasi jadi lebih cepat.</p>
    </div>

    <h2 class="tentang-judul">Cara pakai</h2>
    <ol class="kisi-3">
        <li class="kartu"><span class="nomor">1</span><h3>Isi data kirim</h3><p>Tulis kata kunci lokasi asal dan tujuan, lalu berat paket dalam gram.</p></li>
        <li class="kartu"><span class="nomor">2</span><h3>Pilih lokasi</h3><p>Pilih lokasi yang paling tepat dari daftar hasil pencarian.</p></li>
        <li class="kartu"><span class="nomor">3</span><h3>Lihat hasil</h3><p>Bandingkan tarif, layanan, dan estimasi. Urutkan dari yang termurah atau tercepat, atau saring per ekspedisi.</p></li>
    </ol>

    <div class="tentang-dua">
        <div class="kartu tentang-blok">
            <h2>Sumber data</h2>
            <p>Tarif, estimasi, dan daftar lokasi berasal dari API RajaOngkir. Tarif dan estimasi dapat berubah sewaktu-waktu. Setiap pencarian dicatat di database dan bisa dilihat kembali di Riwayat.</p>
        </div>
        <div class="kartu tentang-blok">
            <h2>Batasan</h2>
            <ul>
                <li>Hanya pengiriman domestik.</li>
                <li>Tidak ada pembayaran atau pemesanan kurir.</li>
                <li>Tidak ada pelacakan paket.</li>
            </ul>
        </div>
    </div>

    <div class="kartu tentang-blok" id="privasi">
        <h2>Privasi &amp; cookie</h2>
        <p>Ongkirin! tidak meminta email dan tidak memakai cookie iklan maupun pelacak. Nama, nomor HP, dan alamat yang kamu isi di halaman Cetak label hanya diproses di browser untuk mencetak label, tidak dikirim ke server dan tidak disimpan di database. Yang disimpan hanya:</p>
        <ul class="daftar-cookie">
            <li><strong>ongkirin_pengunjung</strong> (cookie, 1 tahun): kode acak agar riwayat pencarian hanya tampil di browser ini. Kode ini tidak berisi data pribadi.</li>
            <li><strong>PHPSESSID</strong> (cookie sesi, hilang saat browser ditutup): menyimpan sementara pilihan lokasi saat membandingkan ongkir, dan status login admin.</li>
            <li><strong>Pilihan tampilan</strong> (penyimpanan lokal browser, bukan cookie): mode terang/gelap dan suara klik hidup/mati.</li>
            <li><strong>ongkirin-pengirim</strong> (penyimpanan lokal browser, hanya jika kamu mencentang "Ingat data pengirim" di halaman Cetak label): nama, nomor HP, dan alamat pengirim agar tidak perlu diketik ulang. Data ini tidak dikirim ke server.</li>
        </ul>
        <p class="catatan">Jika cookie dihapus atau kamu memakai browser/perangkat lain, riwayat lama tidak tampil lagi di browser tersebut. Masukan dari Kotak masukan disimpan tanpa nama dan tanpa alamat IP.</p>
    </div>

    <div class="kartu tentang-blok">
        <h2>Mendukung SDGs 9</h2>
        <p>Industri, Inovasi, dan Infrastruktur: Ongkirin! menawarkan inovasi digital yang membantu orang memilih layanan pengiriman dengan lebih mudah.</p>
    </div>

    <p class="catatan">Dibuat oleh Kelompok 1 sebagai proyek UAS Basis Data dan Pemrograman.</p>
</section>
<?php require __DIR__ . '/inc/_footer.php'; ?>
