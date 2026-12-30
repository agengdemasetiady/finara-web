<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
$user = current_user();
if ($user) {
    if ($user['peran'] === 'ADMIN') redirect('admin/index.php');
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#F7F8F6">
    <title>FINARA | Catatan Keuangan Bulanan</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230E5A47'/%3E%3Cpath d='M9.5 10h13M9.5 16h8.75' stroke='%23FFFFFF' stroke-width='2.6' stroke-linecap='round'/%3E%3Ccircle cx='10.8' cy='22.2' r='2.1' fill='%23A7D7C5'/%3E%3C/svg%3E">
    <?= finara_font_head_tags() ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/landing.css?v=24')) ?>">
</head>
<body class="lp-body">
<a href="#utama" class="lp-skip">Langsung ke konten utama</a>

<header class="lp-header" id="lpHeader">
    <div class="lp-wrap lp-nav">
        <a href="<?= e(url('index.php')) ?>" class="lp-brand"><svg class="lp-brand-mark" width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#0E5A47"/><path d="M9.5 10h13" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/><path d="M9.5 16h8.75" stroke="#FFFFFF" stroke-opacity="0.92" stroke-width="2.6" stroke-linecap="round"/><circle cx="10.8" cy="22.2" r="2.1" fill="#A7D7C5"/></svg><span>FINARA</span></a>
        <nav class="lp-nav-links" aria-label="Navigasi utama"><a href="#fitur">Fitur</a><a href="#cara-pakai">Cara pakai</a></nav>
        <div class="lp-nav-actions">
            <a href="<?= e(url('login.php')) ?>" class="lp-btn lp-btn-ghost">Masuk</a>
            <a href="<?= e(url('register.php')) ?>" class="lp-btn lp-btn-primary">Daftar</a>
        </div>
        <button type="button" class="lp-menu-toggle" id="lpMenuBtn" aria-expanded="false" aria-controls="lpMobileDrawer" aria-label="Buka menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>
    <nav id="lpMobileDrawer" class="lp-mobile-drawer" aria-label="Navigasi mobile">
        <a href="#fitur">Fitur</a>
        <a href="#cara-pakai">Cara pakai</a>
        <div class="lp-mobile-drawer-actions">
            <a href="<?= e(url('login.php')) ?>" class="lp-btn lp-btn-secondary">Masuk</a>
            <a href="<?= e(url('register.php')) ?>" class="lp-btn lp-btn-primary">Daftar</a>
        </div>
    </nav>
</header>

<main id="utama">
    <section class="lp-hero">
        <div class="lp-wrap">
            <div class="lp-hero-copy">
                <h1 class="lp-h1">Tahu ke mana uangmu pergi setiap bulan.</h1>
                <p class="lp-lead">Catat pemasukan dan pengeluaran harian, jaga batas anggaran dengan peringatan 80%, lalu unduh laporan bulanan untuk pelajar, mahasiswa kos, atau UMKM.</p>
                <div class="lp-hero-actions">
                    <a href="<?= e(url('register.php')) ?>" class="lp-btn lp-btn-primary lp-btn-lg">Daftar gratis</a>
                    <a href="<?= e(url('login.php')) ?>" class="lp-btn lp-btn-secondary lp-btn-lg">Masuk</a>
                </div>
            </div>
            <div class="lp-hero-stage">
                <div class="lp-hero-glow" aria-hidden="true"></div>
                <figure class="lp-shot-frame lp-hero-shot">
                    <img src="<?= e(url('assets/images/hero-dashboard.png?v=20')) ?>" alt="Tampilan dashboard FINARA menunjukkan sisa dana, pemasukan, pengeluaran, batas harian, grafik tren, anggaran, dan tagihan terdekat" width="1440" height="662">
                </figure>
            </div>
        </div>
    </section>

    <section class="lp-section lp-surface-white" id="fitur">
        <div class="lp-wrap">
            <div class="lp-feature-row">
                <div class="lp-feature-copy">
                    <h2>Catat transaksi dalam hitungan detik</h2>
                    <p>Pilih pengeluaran atau pemasukan, ketik nominal dengan format ribuan otomatis, lalu saring riwayat per tanggal, kategori, atau kata kunci kapan saja.</p>
                </div>
                <figure class="lp-shot-frame"><img src="<?= e(url('assets/images/fitur-transaksi.png?v=20')) ?>" alt="Tampilan daftar transaksi FINARA yang dikelompokkan per tanggal dengan filter pencarian" width="1200" height="655" loading="lazy"></figure>
            </div>
            <div class="lp-feature-row is-reverse">
                <div class="lp-feature-copy">
                    <h2>Batas anggaran dengan peringatan 80%</h2>
                    <p>Pasang batas bulanan untuk setiap kategori pengeluaran. Saat pemakaian menyentuh 80%, status berubah menjadi hampir habis dan notifikasi langsung muncul.</p>
                </div>
                <figure class="lp-shot-frame"><img src="<?= e(url('assets/images/fitur-anggaran.png')) ?>" alt="Tampilan halaman anggaran FINARA dengan penanda batas 80 persen dan status tiap kategori" width="750" height="469" loading="lazy"></figure>
            </div>
            <div class="lp-feature-row">
                <div class="lp-feature-copy">
                    <h2>Pengingat tagihan rutin dan laporan siap cetak</h2>
                    <p>Pantau tagihan yang jatuh tempo dalam 3 hari, tandai lunas dalam satu klik, lalu unduh rekap bulanan dalam format PDF atau CSV kapan saja diperlukan.</p>
                </div>
                <figure class="lp-shot-frame"><img src="<?= e(url('assets/images/fitur-tagihan-laporan.png')) ?>" alt="Tampilan pengingat tagihan jatuh tempo dan ringkasan laporan bulanan FINARA" width="750" height="469" loading="lazy"></figure>
            </div>
        </div>
    </section>

    <section class="lp-section" id="cara-pakai">
        <div class="lp-wrap">
            <h2 class="lp-h2">Cara pakai</h2>
            <ol class="lp-steps">
                <li><span class="lp-step-num">1</span><h3>Daftar dan pilih profil</h3><p>Pilih Pelajar, Mahasiswa / Anak Kos, atau UMKM agar kategori bawaan langsung tersedia.</p></li>
                <li><span class="lp-step-num">2</span><h3>Catat transaksi dan pasang batas</h3><p>Masukkan uang masuk dan keluar harian, atur batas anggaran bulanan, target tabungan, serta jadwal tagihan.</p></li>
                <li><span class="lp-step-num">3</span><h3>Pantau saldo dan unduh laporan</h3><p>Cek sisa dana serta batas harian di dashboard, lalu simpan rekap bulanan dalam format PDF atau CSV.</p></li>
            </ol>
        </div>
    </section>

    <section class="lp-cta">
        <div class="lp-wrap lp-cta-box">
            <div><h2>Mulai catat keuangan bulan ini.</h2><p>Buat akun baru sesuai profilmu dan lihat ke mana uangmu mengalir setiap bulan.</p></div>
            <a href="<?= e(url('register.php')) ?>" class="lp-btn lp-btn-primary lp-btn-lg">Daftar gratis</a>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-wrap lp-footer-row">
        <a href="<?= e(url('index.php')) ?>" class="lp-brand"><svg class="lp-brand-mark" width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#0E5A47"/><path d="M9.5 10h13" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/><path d="M9.5 16h8.75" stroke="#FFFFFF" stroke-opacity="0.92" stroke-width="2.6" stroke-linecap="round"/><circle cx="10.8" cy="22.2" r="2.1" fill="#A7D7C5"/></svg><span>FINARA</span></a>
        <div class="lp-footer-links"><a href="#fitur">Fitur</a><a href="#cara-pakai">Cara pakai</a><a href="<?= e(url('login.php')) ?>">Masuk</a><a href="<?= e(url('register.php')) ?>">Daftar</a></div>
    </div>
</footer>

<script src="<?= e(url('assets/js/landing.js?v=24')) ?>" defer></script>
</body>
</html>
