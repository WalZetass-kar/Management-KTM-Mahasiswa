<?php

require_once __DIR__ . '/includes/bootstrap.php';

$nim = trim((string) ($_GET['nim'] ?? ''));
if ($nim !== '') {
    redirect('ktm-detail.php?nim=' . urlencode($nim));
}

render_header('Cek E-KTM Mahasiswa', 'home', true, 'public-home-page');
?>

<section class="public-hero public-home-hero" id="cek-ktm">
    <div class="public-home-inner">
        <div class="public-hero-content">
            <span class="public-kicker">Politeknik LP3I Pekanbaru</span>
            <h1><span>Sistem Informasi</span><span>KTM Mahasiswa</span></h1>
            <p>Validasi data mahasiswa aktif dan unduh kartu tanda mahasiswa digital dari satu halaman resmi kampus.</p>

            <form method="get" action="<?= e(url('ktm-detail.php')) ?>" class="public-search-card public-search-wide">
                <div class="field">
                    <label for="nim">NIM Mahasiswa</label>
                    <input id="nim" name="nim" inputmode="text" autocomplete="off" placeholder="Contoh: 202522008" required>
                </div>
                <button class="btn primary-action" type="submit">Cari KTM</button>
            </form>

            <div class="public-hero-stats" aria-label="Informasi sistem KTM">
                <div>
                    <strong>Aktif</strong>
                    <span>Data mahasiswa tervalidasi</span>
                </div>
                <div>
                    <strong>PDF</strong>
                    <span>Siap cetak dan disimpan</span>
                </div>
                <div>
                    <strong>LP3I</strong>
                    <span>Identitas kampus resmi</span>
                </div>
            </div>
        </div>

        <aside class="public-hero-visual" aria-label="Ringkasan layanan">
            <div class="public-visual-logo">
                <img src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                <span>E-KTM</span>
            </div>
            <div class="public-visual-card">
                <span>Validasi NIM</span>
                <strong>Masukkan NIM mahasiswa aktif</strong>
            </div>
            <div class="public-visual-card accent">
                <span>Preview Kartu</span>
                <strong>Data tampil di halaman detail</strong>
            </div>
            <div class="public-visual-card">
                <span>Download</span>
                <strong>KTM rapi untuk cetak dan arsip</strong>
            </div>
        </aside>
    </div>
</section>

<section class="public-flow-band" id="layanan">
    <div class="public-section-inner">
        <div class="public-section-heading">
            <span class="public-kicker dark">Layanan KTM</span>
            <h2>Cepat dicek, rapi saat diunduh.</h2>
            <p>Halaman publik tetap langsung ke pencarian NIM, sementara detail kartu ditampilkan terpisah agar tampilan awal tidak penuh data.</p>
        </div>
        <div class="public-flow-grid">
            <div class="public-flow-item">
                <span>01</span>
                <strong>Input NIM</strong>
                <p>Mahasiswa cukup memasukkan NIM yang terdaftar sebagai aktif.</p>
            </div>
            <div class="public-flow-item">
                <span>02</span>
                <strong>Validasi Data</strong>
                <p>Sistem mencocokkan NIM dengan data mahasiswa dan status aktif.</p>
            </div>
            <div class="public-flow-item">
                <span>03</span>
                <strong>Detail KTM</strong>
                <p>Nama, prodi, alamat, angkatan, dan masa berlaku ditampilkan rapi.</p>
            </div>
            <div class="public-flow-item">
                <span>04</span>
                <strong>Download</strong>
                <p>KTM dapat diunduh setelah data dan pas foto tersedia.</p>
            </div>
        </div>
    </div>
</section>

<section class="public-campus-band">
    <div class="public-section-inner public-campus-grid">
        <div class="public-campus-image" aria-label="Kampus Politeknik LP3I Pekanbaru"></div>
        <div class="public-campus-copy">
            <span class="public-kicker dark">Identitas Kampus</span>
            <h2>Politeknik LP3I Pekanbaru</h2>
            <p>KTM digital memakai identitas visual LP3I dan informasi akademik mahasiswa agar mudah diverifikasi oleh kampus.</p>
            <div class="public-program-grid">
                <span>Administrasi Bisnis</span>
                <span>Hubungan Masyarakat</span>
                <span>Komputerisasi Akuntansi</span>
                <span>Manajemen Informatika</span>
            </div>
        </div>
    </div>
</section>

<section class="public-cta-band">
    <div class="public-section-inner public-cta-inner">
        <div>
            <span class="public-kicker light">Siap Cek KTM?</span>
            <h2>Gunakan NIM mahasiswa untuk membuka halaman detail kartu.</h2>
        </div>
        <a class="btn primary-action" href="<?= e(url('index.php#cek-ktm')) ?>">Cari KTM Sekarang</a>
    </div>
</section>

<?php render_footer(true); ?>
