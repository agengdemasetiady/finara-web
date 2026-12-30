<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$profil = $activeUser['profil'];

$tagihanModel = new PengingatTagihan();
$tagihanModel->cekJatuhTempo($uid);

$bulan = isset($_GET['bulan']) ? max(1, min(12, (int)$_GET['bulan'])) : (int)date('n');
$tahun = isset($_GET['tahun']) ? max(2000, min(2100, (int)$_GET['tahun'])) : (int)date('Y');

$txModel = new Transaksi();
$angModel = new Anggaran();
$targetModel = new TargetTabungan();

$ringkasan = $txModel->hitungRingkasan($uid, $bulan, $tahun);
$grafik = $txModel->dataGrafik($uid, $bulan, $tahun);
$insight = $txModel->buatInsight($uid, $profil, $bulan, $tahun);
$anggaranList = $angModel->getByPeriode($uid, $bulan, $tahun);
$tabunganList = array_slice($targetModel->getSemua($uid), 0, 3);
$tagihanList = $tagihanModel->getMendatang($uid, 4);

$tglMulai = sprintf('%04d-%02d-01', $tahun, $bulan);
$tglSelesai = date('Y-m-t', strtotime($tglMulai));
$recentTx = $txModel->cari($uid, ['tgl_mulai' => $tglMulai, 'tgl_selesai' => $tglSelesai], 5);

$trenNonZero = array_values(array_filter(
    $grafik['tren'],
    fn($pt) => (float)$pt['pemasukan'] > 0 || (float)$pt['pengeluaran'] > 0
));
if (empty($trenNonZero) && !empty($grafik['tren'])) {
    $trenNonZero = [end($grafik['tren'])];
}

$nowOut = (float)$ringkasan['total_pengeluaran'];
$prevOut = (float)($insight['prev_ringkasan']['total_pengeluaran'] ?? 0);
$prevTsLabel = strtotime(sprintf('%04d-%02d-01', $tahun, $bulan) . ' -1 month');
$prevShortMonth = NAMA_BULAN_SINGKAT[(int)date('n', $prevTsLabel)] ?? '';

if ($prevOut > 0) {
    $pctDiff = round((($nowOut - $prevOut) / $prevOut) * 100, 1);
    if ($pctDiff > 0) $bandingText = 'Naik ' . format_persen(abs($pctDiff)) . ' dari ' . $prevShortMonth;
    elseif ($pctDiff < 0) $bandingText = 'Turun ' . format_persen(abs($pctDiff)) . ' dari ' . $prevShortMonth;
    else $bandingText = 'Sama dengan ' . $prevShortMonth;
} else {
    $bandingText = $ringkasan['jumlah_transaksi'] . ' transaksi';
}

if (!empty($grafik['per_kategori']) && $nowOut > 0) {
    $topRow = $grafik['per_kategori'][0];
    $topShare = round(((float)$topRow['total'] / $nowOut) * 100, 1);
    $topText = $topRow['nama'] . ' (' . format_persen($topShare) . ')';
} else {
    $topText = 'Belum ada pengeluaran';
}

if ($profil === 'UMKM') {
    $lblBal = 'Laba sederhana';
    $lblIn = 'Pendapatan usaha';
    $lblOut = 'Biaya usaha';
    $margin = $ringkasan['total_pemasukan'] > 0 ? round(($ringkasan['sisa_saldo'] / $ringkasan['total_pemasukan']) * 100, 1) : 0.0;
    $tipText = $ringkasan['sisa_saldo'] >= 0
        ? 'Margin ' . format_persen($margin) . ', pisahkan modal usaha dari laba.'
        : 'Biaya usaha melebihi pendapatan bulan ini.';
} elseif ($profil === 'PELAJAR_REMAJA') {
    $lblBal = 'Sisa uang saku';
    $lblIn = 'Uang masuk';
    $lblOut = 'Pengeluaran';
    $rasio = $ringkasan['total_pemasukan'] > 0 ? round(($ringkasan['sisa_saldo'] / $ringkasan['total_pemasukan']) * 100, 1) : 0.0;
    $tipText = $rasio >= 20
        ? 'Sisa ' . format_persen($rasio) . ' uang saku bisa disetor ke target tabungan.'
        : 'Sisihkan minimal 20% uang saku untuk tabungan.';
} else {
    $lblBal = 'Sisa dana';
    $lblIn = 'Pemasukan';
    $lblOut = 'Pengeluaran';
    $tipText = $ringkasan['sisa_saldo'] >= 0
        ? 'Amankan pos sewa kos, listrik, dan internet sebelum belanja lain.'
        : 'Pengeluaran melebihi pemasukan bulan ini. Prioritaskan pos utama.';
}

$periodeLabel = (NAMA_BULAN[$bulan] ?? '') . ' ' . $tahun;
$chartPayload = json_encode(['tren' => $trenNonZero, 'kategori' => $grafik['per_kategori']], JSON_UNESCAPED_UNICODE);

ob_start();
?>
<form method="get" action="<?= e(url('dashboard.php')) ?>" class="period-inline" data-live-form>
    <select name="bulan" aria-label="Pilih bulan">
        <?php foreach (NAMA_BULAN as $num => $nm): ?>
            <option value="<?= $num ?>" <?= $num === $bulan ? 'selected' : '' ?>><?= e($nm) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="number" name="tahun" min="2000" max="2100" value="<?= $tahun ?>" inputmode="numeric" aria-label="Tahun">
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Tampilkan</button></noscript>
</form>
<?php
$topbarControl = ob_get_clean();

$pageTitle = 'Dashboard';
$currentNav = 'dashboard';
$loadCharts = true;

$inlineScripts = <<<'HTML'
<script>
(() => {
    let chartTren = null;
    let chartKat = null;
    const initDashboardCharts = () => {
        if (typeof Chart === 'undefined') return;
        const payloadEl = document.getElementById('dashChartPayload');
        if (!payloadEl) return;
        let payload;
        try { payload = JSON.parse(payloadEl.textContent || '{}'); } catch (e) { return; }
        const trenData = payload.tren || [];
        const katData = payload.kategori || [];
        if (chartTren) { chartTren.destroy(); chartTren = null; }
        if (chartKat) { chartKat.destroy(); chartKat = null; }
        Chart.defaults.font.family = '"IBM Plex Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        Chart.defaults.color = '#5B6963';
        const animDuration = 0;

        const initTren = () => {
            const el = document.getElementById('chartTren');
            if (!el || chartTren) return;
            chartTren = new Chart(el, {
                type: 'bar',
                data: {
                    labels: trenData.map(d => d.label),
                    datasets: [
                        { label: 'Pemasukan', data: trenData.map(d => Number(d.pemasukan)), backgroundColor: '#047857', hoverBackgroundColor: '#065F46', borderRadius: 6, maxBarThickness: 36 },
                        { label: 'Pengeluaran', data: trenData.map(d => Number(d.pengeluaran)), backgroundColor: '#B4232F', hoverBackgroundColor: '#931C26', borderRadius: 6, maxBarThickness: 36 }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, layout: { padding: { left: 4, right: 8, top: 4 } },
                    animation: { duration: 280 },
                    plugins: {
                        legend: { position: 'top', align: 'end', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'rectRounded', font: { size: 12 } } },
                        tooltip: { backgroundColor: '#14201C', padding: 10, cornerRadius: 8, callbacks: { label: ctx => ctx.dataset.label + ': ' + window.formatRupiahChart(ctx.raw) } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 0, font: { size: 12 } } },
                        y: { beginAtZero: true, grid: { color: '#E3E7E4' }, border: { display: false }, ticks: { maxTicksLimit: 5, padding: 8, font: { size: 12 }, callback: val => window.formatRupiahShort(val) } }
                    }
                }
            });
        };

        const initKategori = () => {
            const el = document.getElementById('chartKategori');
            if (!el || chartKat || katData.length === 0) return;
            const palette = ['#0E5A47', '#047857', '#92580A', '#B4232F', '#2E7D6B', '#5B6963', '#C97B18', '#3F8F7D'];
            chartKat = new Chart(el, {
                type: 'doughnut',
                data: {
                    labels: katData.map(d => d.nama),
                    datasets: [{ data: katData.map(d => Number(d.total)), backgroundColor: katData.map((_, i) => palette[i % palette.length]), borderWidth: 2, borderColor: '#FFFFFF', hoverOffset: 4 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '66%', animation: { duration: 280 },
                    plugins: {
                        legend: { position: window.innerWidth < 640 ? 'bottom' : 'right', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle', padding: 12, font: { size: 12.5 } } },
                        tooltip: { backgroundColor: '#14201C', padding: 10, cornerRadius: 8, callbacks: {
                            label: ctx => {
                                const total = ctx.dataset.data.reduce((a, b) => a + Number(b || 0), 0);
                                const pct = total > 0 ? ((Number(ctx.raw) / total) * 100).toFixed(1).replace('.', ',') : '0';
                                return ctx.label + ': ' + window.formatRupiahChart(ctx.raw) + ' (' + pct + '%)';
                            }
                        } }
                    }
                }
            });
        };

        initTren();
        window.finaraOnTabShown = (group, tabId) => {
            if (group !== 'dashChart') return;
            if (tabId === 'tren') { if (chartTren) chartTren.resize(); else initTren(); }
            else if (tabId === 'kategori') { if (chartKat) chartKat.resize(); else initKategori(); }
        };
    };
    window.finaraInitPage = initDashboardCharts;
    document.addEventListener('DOMContentLoaded', initDashboardCharts);
})();
</script>
HTML;

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <script type="application/json" id="dashChartPayload"><?= $chartPayload ?></script>

    <section class="summary-strip" aria-label="Ringkasan keuangan <?= e($periodeLabel) ?>">
        <div class="summary-cell">
            <span class="summary-label"><?= e($lblBal) ?></span>
            <div class="summary-hero-val tabular"><?= e(rupiah($ringkasan['sisa_saldo'])) ?></div>
            <span class="summary-note"><?= e($periodeLabel) ?></span>
        </div>
        <div class="summary-cell">
            <span class="summary-label"><?= e($lblIn) ?></span>
            <div class="summary-val text-income tabular">+<?= e(rupiah($ringkasan['total_pemasukan'])) ?></div>
            <span class="summary-note"><?= $ringkasan['jumlah_transaksi'] ?> transaksi</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label"><?= e($lblOut) ?></span>
            <div class="summary-val text-expense tabular">-<?= e(rupiah($ringkasan['total_pengeluaran'])) ?></div>
            <span class="summary-note"><?= e($bandingText) ?></span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Batas harian</span>
            <div class="summary-val tabular"><?= e(rupiah($insight['batas_harian'])) ?></div>
            <span class="summary-note"><?= (int)$insight['sisa_hari'] ?> hari tersisa</span>
        </div>
    </section>

    <div class="insight-line">
        <span>Pos terbesar: <strong><?= e($topText) ?></strong></span>
        <span class="insight-sep" aria-hidden="true">&middot;</span>
        <span><?= e($tipText) ?></span>
    </div>

    <div class="dash-columns">
        <div class="dash-col">
            <section class="panel" aria-label="Grafik keuangan">
                <div class="section-head">
                    <h2 class="section-title">Grafik keuangan</h2>
                    <div class="tab-pills" role="tablist" data-tab-group="dashChart" aria-label="Tampilan grafik">
                        <button type="button" role="tab" class="tab-pill" data-tab-target="tren" aria-selected="true" tabindex="0">Tren</button>
                        <button type="button" role="tab" class="tab-pill" data-tab-target="kategori" aria-selected="false" tabindex="-1">Per kategori</button>
                    </div>
                </div>
                <div class="chart-pane" data-tab-pane="dashChart" data-tab-id="tren">
                    <div class="chart-box"><canvas id="chartTren"></canvas></div>
                </div>
                <div class="chart-pane" data-tab-pane="dashChart" data-tab-id="kategori" hidden>
                    <?php if (empty($grafik['per_kategori'])): ?>
                        <div class="empty-state"><p>Belum ada pengeluaran pada <?= e($periodeLabel) ?>.</p></div>
                    <?php else: ?>
                        <div class="chart-box donut-box"><canvas id="chartKategori"></canvas></div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="panel" aria-label="Transaksi terbaru">
                <div class="section-head">
                    <h2 class="section-title">Transaksi terbaru</h2>
                    <a href="<?= e(url('transaksi.php')) ?>" class="section-link" data-prefetch>Lihat semua</a>
                </div>
                <?php if (empty($recentTx)): ?>
                    <div class="empty-state">
                        <p>Belum ada transaksi pada <?= e($periodeLabel) ?>.</p>
                        <button type="button" class="btn btn-secondary btn-sm" data-open-modal="quickTxModal">Catat transaksi</button>
                    </div>
                <?php else: ?>
                    <div class="list-rows">
                        <?php foreach ($recentTx as $tx): ?>
                            <div class="list-row" data-row-item>
                                <div class="list-row-main">
                                    <div class="list-row-title"><?= e($tx['nama_kategori']) ?></div>
                                    <div class="list-row-sub"><?= e(format_tanggal_id($tx['tanggal'])) ?><?= !empty($tx['catatan']) ? ' · ' . e($tx['catatan']) : '' ?></div>
                                </div>
                                <div class="list-row-right">
                                    <span class="amount-text <?= $tx['jenis'] === 'PEMASUKAN' ? 'text-income' : 'text-expense' ?>">
                                        <?= $tx['jenis'] === 'PEMASUKAN' ? '+' : '-' ?><?= e(rupiah((float)$tx['jumlah'])) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <div class="dash-col">
            <section class="panel" aria-label="Anggaran bulan ini">
                <div class="section-head">
                    <h2 class="section-title">Anggaran</h2>
                    <a href="<?= e(url('anggaran.php?bulan=' . $bulan . '&tahun=' . $tahun)) ?>" class="section-link" data-prefetch>Kelola</a>
                </div>
                <?php if (empty($anggaranList)): ?>
                    <div class="empty-state">
                        <p>Belum ada batas anggaran bulan ini.</p>
                        <a href="<?= e(url('anggaran.php?bulan=' . $bulan . '&tahun=' . $tahun)) ?>" class="btn btn-secondary btn-sm">Atur anggaran</a>
                    </div>
                <?php else: ?>
                    <div class="list-rows">
                        <?php foreach ($anggaranList as $ang): ?>
                            <?php
                            $scale = min(1, max(0, ((float)$ang['persentase']) / 100));
                            $fillCls = $ang['status'] === 'melebihi' ? 'is-danger' : ($ang['status'] === 'hampir' ? 'is-warn' : '');
                            $stCls = $ang['status'] === 'melebihi' ? 'danger' : ($ang['status'] === 'hampir' ? 'warn' : 'safe');
                            $stTxt = $ang['status'] === 'melebihi' ? 'Melewati batas' : ($ang['status'] === 'hampir' ? 'Hampir habis' : 'Aman');
                            ?>
                            <div class="list-row" style="flex-direction:column;align-items:stretch;gap:8px;">
                                <div class="label-row">
                                    <span class="fw-500"><?= e($ang['nama_kategori']) ?></span>
                                    <span class="status-tag <?= $stCls ?>"><?= e($stTxt) ?></span>
                                </div>
                                <div class="progress-track has-threshold" title="Penanda batas 80%">
                                    <div class="progress-fill <?= $fillCls ?>" data-scale="<?= $scale ?>" style="--p:<?= $scale ?>"></div>
                                </div>
                                <div class="label-row caption tabular">
                                    <span><?= e(rupiah($ang['terpakai'])) ?> / <?= e(rupiah((float)$ang['batas_jumlah'])) ?></span>
                                    <span><?= e(format_persen((float)$ang['persentase'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel" aria-label="Tagihan terdekat">
                <div class="section-head">
                    <h2 class="section-title">Tagihan terdekat</h2>
                    <a href="<?= e(url('tagihan.php')) ?>" class="section-link" data-prefetch>Kelola</a>
                </div>
                <?php if (empty($tagihanList)): ?>
                    <div class="empty-state">
                        <p>Tidak ada tagihan aktif saat ini.</p>
                        <a href="<?= e(url('tagihan.php')) ?>" class="btn btn-secondary btn-sm">Tambah tagihan</a>
                    </div>
                <?php else: ?>
                    <?php $todayObj = new DateTimeImmutable(date('Y-m-d')); ?>
                    <div class="list-rows">
                        <?php foreach ($tagihanList as $tg): ?>
                            <?php
                            $dueObj = new DateTimeImmutable($tg['tanggal_jatuh_tempo']);
                            $diffDays = (int)$todayObj->diff($dueObj)->format('%r%a');
                            if ($diffDays < 0) { $tCls = 'danger'; $tTxt = 'Terlambat ' . abs($diffDays) . ' hari'; }
                            elseif ($diffDays === 0) { $tCls = 'warn'; $tTxt = 'Hari ini'; }
                            elseif ($diffDays <= 3) { $tCls = 'warn'; $tTxt = $diffDays . ' hari lagi'; }
                            else { $tCls = 'neutral'; $tTxt = format_tanggal_id($tg['tanggal_jatuh_tempo']); }
                            ?>
                            <div class="list-row">
                                <div class="list-row-main">
                                    <div class="list-row-title"><?= e($tg['nama']) ?></div>
                                    <div class="list-row-sub"><span class="status-tag <?= $tCls ?>"><?= e($tTxt) ?></span></div>
                                </div>
                                <div class="list-row-right"><span class="amount-text"><?= e(rupiah((float)$tg['jumlah'])) ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel" aria-label="Target tabungan">
                <div class="section-head">
                    <h2 class="section-title">Target tabungan</h2>
                    <a href="<?= e(url('tabungan.php')) ?>" class="section-link" data-prefetch>Kelola</a>
                </div>
                <?php if (empty($tabunganList)): ?>
                    <div class="empty-state">
                        <p>Belum ada target tabungan.</p>
                        <a href="<?= e(url('tabungan.php')) ?>" class="btn btn-secondary btn-sm">Buat target</a>
                    </div>
                <?php else: ?>
                    <div class="list-rows">
                        <?php foreach ($tabunganList as $tb): ?>
                            <?php $scaleTb = min(1, max(0, ((float)$tb['progres']) / 100)); ?>
                            <div class="list-row" style="flex-direction:column;align-items:stretch;gap:8px;">
                                <div class="label-row">
                                    <span class="fw-500"><?= e($tb['nama']) ?></span>
                                    <span class="caption tabular"><?= e(format_persen((float)$tb['progres'])) ?></span>
                                </div>
                                <div class="progress-track"><div class="progress-fill" data-scale="<?= $scaleTb ?>" style="--p:<?= $scaleTb ?>"></div></div>
                                <div class="label-row caption tabular">
                                    <span><?= e(rupiah($tb['terkumpul'])) ?></span>
                                    <span>Target <?= e(rupiah((float)$tb['target_jumlah'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
