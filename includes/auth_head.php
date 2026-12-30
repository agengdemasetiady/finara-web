<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';

$authTitle = $authTitle ?? 'FINARA';
$authBenefit = $authBenefit ?? 'Catat pemasukan, jaga batas anggaran 80%, dan unduh laporan bulanan dari satu layar.';
$authWide = !empty($authWide);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#F7F8F6">
    <title><?= e($authTitle) ?> | FINARA</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230E5A47'/%3E%3Cpath d='M9.5 10h13M9.5 16h8.75' stroke='%23FFFFFF' stroke-width='2.6' stroke-linecap='round'/%3E%3Ccircle cx='10.8' cy='22.2' r='2.1' fill='%23A7D7C5'/%3E%3C/svg%3E">
    <?= finara_font_head_tags() ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=24')) ?>">
</head>
<body class="auth-body">
<div class="auth-split">
    <aside class="auth-aside">
        <a href="<?= e(url('index.php')) ?>" class="auth-aside-brand">
            <svg width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <rect width="32" height="32" rx="8" fill="rgba(255,255,255,0.14)"/>
                <path d="M9.5 10h13" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>
                <path d="M9.5 16h8.75" stroke="#FFFFFF" stroke-opacity="0.92" stroke-width="2.6" stroke-linecap="round"/>
                <circle cx="10.8" cy="22.2" r="2.1" fill="#A7D7C5"/>
            </svg>
            <span>FINARA</span>
        </a>

        <div class="auth-aside-body">
            <h2 class="auth-aside-title"><?= e($authBenefit) ?></h2>

            <div class="auth-summary-snippet" aria-hidden="true">
                <div class="auth-snippet-top">
                    <span class="auth-snippet-kicker">Sisa dana · Des 2026</span>
                    <div class="auth-snippet-val tabular">Rp975.000</div>
                </div>
                <div class="auth-snippet-grid">
                    <div>
                        <span class="auth-snippet-label">Pemasukan</span>
                        <strong class="auth-snippet-num tabular">+Rp2.650.000</strong>
                    </div>
                    <div>
                        <span class="auth-snippet-label">Pengeluaran</span>
                        <strong class="auth-snippet-num tabular">-Rp1.675.000</strong>
                    </div>
                    <div>
                        <span class="auth-snippet-label">Batas harian</span>
                        <strong class="auth-snippet-num tabular">Rp97.500</strong>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-glow-wrap">
            <div class="auth-glow" aria-hidden="true"></div>
            <div class="auth-box <?= $authWide ? 'wide' : '' ?>">
                <a href="<?= e(url('index.php')) ?>" class="auth-back">
                    <?= finara_icon('arrow_left', 15) ?>
                    <span>Beranda</span>
                </a>
                <div class="auth-mobile-brand">
                    <?= finara_logo(26) ?>
                    <span>FINARA</span>
                </div>
                <div class="auth-card glass-surface">
