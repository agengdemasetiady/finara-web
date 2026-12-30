<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';

$activeUser = $activeUser ?? current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$currentNav = $currentNav ?? '';
$topbarControl = $topbarControl ?? '';
$headerCatatPrimary = $headerCatatPrimary ?? in_array($currentNav, ['dashboard', 'transaksi', 'notifikasi'], true);
$isAdminArea = ($activeUser['peran'] ?? '') === 'ADMIN';

$unreadCount = 0;
$quickKategori = [];

if ($activeUser && !$isAdminArea) {
    $dbHdr = Database::getConnection();
    $uidHdr = $activeUser['id'];
    $notifHeader = new Notifikasi($dbHdr);
    $unreadCount = $notifHeader->hitungBelumDibaca($uidHdr);

    $katHeader = new Kategori($dbHdr);
    $quickKategori = $katHeader->getUntukPengguna($uidHdr, $activeUser['profil']);
}
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#F7F8F6">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230E5A47'/%3E%3Cpath d='M9.5 10h13M9.5 16h8.75' stroke='%23FFFFFF' stroke-width='2.6' stroke-linecap='round'/%3E%3Ccircle cx='10.8' cy='22.2' r='2.1' fill='%23A7D7C5'/%3E%3C/svg%3E">
    <title><?= e($pageTitle) ?> | FINARA</title>
    <script>try{var _r=localStorage.getItem('finara_rail_collapsed');if(window.innerWidth>=768&&(_r==='1'||(_r===null&&window.innerWidth<1024))){document.documentElement.setAttribute('data-rail','collapsed');}}catch(e){}</script>
    <?= finara_font_head_tags() ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=24')) ?>">
    <?php if (!empty($loadCharts)): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <?php endif; ?>
</head>
<body class="app-body" data-unread="<?= (int)$unreadCount ?>">
<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <div class="sidebar-brand">
            <a href="<?= e($isAdminArea ? url('admin/index.php') : url('dashboard.php')) ?>" class="brand-link" data-prefetch>
                <?= finara_logo(28) ?>
                <div class="brand-text">
                    <strong>FINARA</strong>
                    <small><?= $isAdminArea ? 'Administrator' : e(label_profil($activeUser['profil'] ?? null)) ?></small>
                </div>
            </a>
            <button type="button" class="rail-toggle-btn" id="railToggleBtn" aria-label="Perkecil atau perbesar menu" aria-expanded="true" data-tip="Perbesar menu">
                <?= finara_icon('sidebar_rail', 19) ?>
            </button>
        </div>

        <nav class="sidebar-nav" id="sidebarNav" aria-label="Menu halaman">
            <?php if ($isAdminArea): ?>
                <div class="nav-group-label">Admin</div>
                <a href="<?= e(url('admin/index.php')) ?>" class="nav-item <?= $currentNav === 'admin_dashboard' ? 'active' : '' ?>" data-prefetch data-tip="Statistik" aria-label="Statistik">
                    <span class="nav-ico"><?= finara_icon('chart_bar', 18) ?></span>
                    <span class="nav-label">Statistik</span>
                </a>
                <a href="<?= e(url('admin/pengguna.php')) ?>" class="nav-item <?= $currentNav === 'admin_pengguna' ? 'active' : '' ?>" data-prefetch data-tip="Pengguna" aria-label="Pengguna">
                    <span class="nav-ico"><?= finara_icon('users', 18) ?></span>
                    <span class="nav-label">Pengguna</span>
                </a>
                <a href="<?= e(url('admin/kategori.php')) ?>" class="nav-item <?= $currentNav === 'admin_kategori' ? 'active' : '' ?>" data-prefetch data-tip="Kategori bawaan" aria-label="Kategori bawaan">
                    <span class="nav-ico"><?= finara_icon('kategori', 18) ?></span>
                    <span class="nav-label">Kategori bawaan</span>
                </a>
            <?php else: ?>
                <div class="nav-group-label">Utama</div>
                <a href="<?= e(url('dashboard.php')) ?>" class="nav-item <?= $currentNav === 'dashboard' ? 'active' : '' ?>" data-prefetch data-tip="Dashboard" aria-label="Dashboard">
                    <span class="nav-ico"><?= finara_icon('dashboard', 18) ?></span>
                    <span class="nav-label">Dashboard</span>
                </a>
                <a href="<?= e(url('transaksi.php')) ?>" class="nav-item <?= $currentNav === 'transaksi' ? 'active' : '' ?>" data-prefetch data-tip="Transaksi" aria-label="Transaksi">
                    <span class="nav-ico"><?= finara_icon('transaksi', 18) ?></span>
                    <span class="nav-label">Transaksi</span>
                </a>
                <a href="<?= e(url('anggaran.php')) ?>" class="nav-item <?= $currentNav === 'anggaran' ? 'active' : '' ?>" data-prefetch data-tip="Anggaran" aria-label="Anggaran">
                    <span class="nav-ico"><?= finara_icon('anggaran', 18) ?></span>
                    <span class="nav-label">Anggaran</span>
                </a>
                <a href="<?= e(url('tabungan.php')) ?>" class="nav-item <?= $currentNav === 'tabungan' ? 'active' : '' ?>" data-prefetch data-tip="Tabungan" aria-label="Tabungan">
                    <span class="nav-ico"><?= finara_icon('tabungan', 18) ?></span>
                    <span class="nav-label">Tabungan</span>
                </a>
                <a href="<?= e(url('tagihan.php')) ?>" class="nav-item <?= $currentNav === 'tagihan' ? 'active' : '' ?>" data-prefetch data-tip="Tagihan" aria-label="Tagihan">
                    <span class="nav-ico"><?= finara_icon('tagihan', 18) ?></span>
                    <span class="nav-label">Tagihan</span>
                </a>

                <div class="nav-group-label">Lainnya</div>
                <a href="<?= e(url('laporan.php')) ?>" class="nav-item <?= $currentNav === 'laporan' ? 'active' : '' ?>" data-prefetch data-tip="Laporan" aria-label="Laporan">
                    <span class="nav-ico"><?= finara_icon('laporan', 18) ?></span>
                    <span class="nav-label">Laporan</span>
                </a>
                <a href="<?= e(url('kategori.php')) ?>" class="nav-item <?= $currentNav === 'kategori' ? 'active' : '' ?>" data-prefetch data-tip="Kategori" aria-label="Kategori">
                    <span class="nav-ico"><?= finara_icon('kategori', 18) ?></span>
                    <span class="nav-label">Kategori</span>
                </a>
                <a href="<?= e(url('profil.php')) ?>" class="nav-item <?= $currentNav === 'profil' ? 'active' : '' ?>" data-prefetch data-tip="Profil" aria-label="Profil">
                    <span class="nav-ico"><?= finara_icon('profil', 18) ?></span>
                    <span class="nav-label">Profil</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-mini">
                <div class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($activeUser['nama'] ?? 'U', 0, 1))) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= e($activeUser['nama'] ?? '') ?></div>
                    <div class="user-email"><?= e($activeUser['email'] ?? '') ?></div>
                </div>
                <form action="<?= e(url('logout.php')) ?>" method="post" class="user-logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="icon-btn icon-btn-subtle" title="Keluar" aria-label="Keluar dari akun" data-tip="Keluar">
                        <?= finara_icon('logout', 17) ?>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar glass-surface">
            <div class="topbar-left">
                <span class="mobile-brand-mark" aria-hidden="true"><?= finara_logo(26) ?></span>
                <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-control-slot" id="topbarControlSlot"><?= $topbarControl ?></div>
            <div class="topbar-right">
                <?php if (!$isAdminArea && $activeUser): ?>
                    <a href="<?= e(url('notifikasi.php')) ?>" class="icon-btn <?= $currentNav === 'notifikasi' ? 'is-active' : '' ?>" title="Notifikasi" aria-label="Notifikasi<?= $unreadCount > 0 ? ', ' . $unreadCount . ' belum dibaca' : '' ?>" data-no-prefetch>
                        <?= finara_icon('notifikasi', 18) ?>
                        <span class="dot-badge" data-unread-dot <?= $unreadCount > 0 ? '' : 'hidden' ?>><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                    </a>
                    <button type="button" class="btn <?= $headerCatatPrimary ? 'btn-primary' : 'btn-secondary' ?> hide-mobile-btn" data-open-modal="quickTxModal">
                        <?= finara_icon('plus', 16) ?>
                        <span>Catat</span>
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <main class="content" id="pageMainContent">
            <?php foreach ($flashes as $fl): ?>
                <?php
                $flIcon = $fl['type'] === 'success' ? 'check_circle'
                    : ($fl['type'] === 'danger' || $fl['type'] === 'warning' ? 'alert_triangle' : 'info');
                ?>
                <div class="alert alert-<?= e($fl['type']) ?>" role="alert">
                    <span class="alert-inner">
                        <?= finara_icon($flIcon, 16, 'alert-ico') ?>
                        <span><?= e($fl['message']) ?></span>
                    </span>
                    <button type="button" class="alert-close" aria-label="Tutup pesan"><?= finara_icon('x', 15) ?></button>
                </div>
            <?php endforeach; ?>
