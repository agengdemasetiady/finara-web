<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

$activeUser = require_admin();
$adminModel = new Admin();
$stats = $adminModel->lihatStatistik();

$pageTitle = 'Statistik';
$currentNav = 'admin_dashboard';
$loadCharts = true;

$chartPayload = json_encode([
    'profil' => [
        ['label' => 'Pelajar / Remaja', 'val' => $stats['per_profil']['PELAJAR_REMAJA']],
        ['label' => 'Mahasiswa / Anak Kos', 'val' => $stats['per_profil']['MAHASISWA_KOS']],
        ['label' => 'Pelaku UMKM', 'val' => $stats['per_profil']['UMKM']],
    ],
    'tren' => $stats['tren_transaksi'],
], JSON_UNESCAPED_UNICODE);

$inlineScripts = <<<'HTML'
<script>
(() => {
    let chartTren = null, chartProfil = null;
    const initAdminCharts = () => {
        if (typeof Chart === 'undefined') return;
        const payloadEl = document.getElementById('adminChartPayload'); if (!payloadEl) return;
        let payload; try { payload = JSON.parse(payloadEl.textContent || '{}'); } catch (e) { return; }
        const tData = payload.tren || [], pData = payload.profil || [];
        if (chartTren) { chartTren.destroy(); chartTren = null; }
        if (chartProfil) { chartProfil.destroy(); chartProfil = null; }
        Chart.defaults.font.family = '"IBM Plex Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        Chart.defaults.color = '#5B6963';
        const initTren = () => {
            const el = document.getElementById('chartAdminTren'); if (!el || chartTren) return;
            chartTren = new Chart(el, { type: 'bar', data: { labels: tData.map(d => d.label), datasets: [{ label: 'Transaksi', data: tData.map(d => d.jumlah), backgroundColor: '#0E5A47', borderRadius: 6, maxBarThickness: 36 }] }, options: { responsive: true, maintainAspectRatio: false, animation: { duration: 280 }, plugins: { legend: { display: false }, tooltip: { backgroundColor: '#14201C', padding: 10, cornerRadius: 8 } }, scales: { x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 0 } }, y: { beginAtZero: true, grid: { color: '#E3E7E4' }, border: { display: false }, ticks: { precision: 0 } } } } });
        };
        const initProfil = () => {
            const el = document.getElementById('chartProfil'); if (!el || chartProfil) return;
            chartProfil = new Chart(el, { type: 'doughnut', data: { labels: pData.map(d => d.label), datasets: [{ data: pData.map(d => d.val), backgroundColor: ['#0E5A47', '#047857', '#92580A'], borderColor: '#FFFFFF', borderWidth: 2 }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '66%', animation: { duration: 280 }, plugins: { legend: { position: window.innerWidth < 640 ? 'bottom' : 'right', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle', padding: 12 } }, tooltip: { backgroundColor: '#14201C', padding: 10, cornerRadius: 8 } } } });
        };
        initTren();
        window.finaraOnTabShown = (group, tabId) => {
            if (group !== 'adminChart') return;
            if (tabId === 'tren') { if (chartTren) chartTren.resize(); else initTren(); }
            else if (tabId === 'profil') { if (chartProfil) chartProfil.resize(); else initProfil(); }
        };
    };
    window.finaraInitPage = initAdminCharts;
    document.addEventListener('DOMContentLoaded', initAdminCharts);
})();
</script>
HTML;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-stack">
    <script type="application/json" id="adminChartPayload"><?= $chartPayload ?></script>
    <section class="summary-strip cols-4-even" aria-label="Statistik sistem">
        <div class="summary-cell"><span class="summary-label">Pengguna</span><div class="summary-val tabular"><?= $stats['total_pengguna'] ?></div><span class="summary-note"><?= $stats['pengguna_aktif'] ?> aktif · <?= $stats['pengguna_nonaktif'] ?> nonaktif</span></div>
        <div class="summary-cell"><span class="summary-label">Transaksi</span><div class="summary-val tabular"><?= $stats['total_transaksi'] ?></div><span class="summary-note">Total tercatat</span></div>
        <div class="summary-cell"><span class="summary-label">Akumulasi nominal</span><div class="summary-val tabular"><?= e(rupiah($stats['nominal_transaksi'])) ?></div><span class="summary-note">Seluruh pengguna</span></div>
        <div class="summary-cell"><span class="summary-label">Kategori bawaan</span><div class="summary-val tabular"><?= $stats['total_kategori_bawaan'] ?></div><span class="summary-note"><?= $stats['total_anggaran'] ?> anggaran · <?= $stats['total_target'] ?> target</span></div>
    </section>

    <section class="panel" aria-label="Visualisasi sistem">
        <div class="section-head">
            <h2 class="section-title">Aktivitas sistem</h2>
            <div class="tab-pills" role="tablist" data-tab-group="adminChart" aria-label="Pilih grafik">
                <button type="button" role="tab" class="tab-pill" data-tab-target="tren" aria-selected="true" tabindex="0">Transaksi 6 bulan</button>
                <button type="button" role="tab" class="tab-pill" data-tab-target="profil" aria-selected="false" tabindex="-1">Pengguna per profil</button>
            </div>
        </div>
        <div data-tab-pane="adminChart" data-tab-id="tren"><div class="chart-box"><canvas id="chartAdminTren"></canvas></div></div>
        <div data-tab-pane="adminChart" data-tab-id="profil" hidden><div class="chart-box donut-box"><canvas id="chartProfil"></canvas></div></div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
