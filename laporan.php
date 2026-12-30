<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$bulan = isset($_GET['bulan']) ? max(1, min(12, (int)$_GET['bulan'])) : (int)date('n');
$tahun = isset($_GET['tahun']) ? max(2000, min(2100, (int)$_GET['tahun'])) : (int)date('Y');
$export = (string)($_GET['export'] ?? '');

$txModel = new Transaksi();
$laporan = $txModel->getLaporanBulanan($uid, $bulan, $tahun);
$slug = sprintf('finara-laporan-%04d-%02d', $tahun, $bulan);

if ($export === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $slug . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "ï»¿");
    fputcsv($out, ['FINARA - Laporan Keuangan Bulanan']);
    fputcsv($out, ['Periode', NAMA_BULAN[$bulan] . ' ' . $tahun]);
    fputcsv($out, ['Pengguna', $activeUser['nama'], 'Profil', label_profil($activeUser['profil'])]);
    fputcsv($out, ['Total Pemasukan', $laporan['ringkasan']['total_pemasukan']]);
    fputcsv($out, ['Total Pengeluaran', $laporan['ringkasan']['total_pengeluaran']]);
    fputcsv($out, ['Sisa Saldo', $laporan['ringkasan']['sisa_saldo']]);
    fputcsv($out, []);
    fputcsv($out, ['Tanggal', 'Kategori', 'Jenis', 'Nominal', 'Catatan']);
    foreach ($laporan['transaksi'] as $row) {
        fputcsv($out, [$row['tanggal'], $row['nama_kategori'], $row['jenis'], (float)$row['jumlah'], (string)($row['catatan'] ?? '')]);
    }
    fclose($out); exit;
}

if ($export === 'pdf') {
    $pdfGen = new SimplePdfReport();
    $pdfBytes = $pdfGen->buildMonthlyReport($activeUser, $bulan, $tahun, $laporan);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $slug . '.pdf"');
    header('Content-Length: ' . strlen($pdfBytes));
    echo $pdfBytes; exit;
}

$ringkasan = $laporan['ringkasan'];
$transaksi = $laporan['transaksi'];
$perKategori = $laporan['grafik']['per_kategori'];
$periodeLabel = NAMA_BULAN[$bulan] . ' ' . $tahun;

ob_start();
?>
<form method="get" action="<?= e(url('laporan.php')) ?>" class="period-inline no-print" data-live-form>
    <select name="bulan" aria-label="Pilih bulan"><?php foreach (NAMA_BULAN as $num => $nm): ?><option value="<?= $num ?>" <?= $num === $bulan ? 'selected' : '' ?>><?= e($nm) ?></option><?php endforeach; ?></select>
    <input type="number" name="tahun" min="2000" max="2100" value="<?= $tahun ?>" inputmode="numeric" aria-label="Tahun">
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Tampilkan</button></noscript>
</form>
<?php
$topbarControl = ob_get_clean();

$pageTitle = 'Laporan';
$currentNav = 'laporan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <div class="toolbar-head no-print">
        <div class="caption"><?= e($periodeLabel) ?> · <?= e($activeUser['nama']) ?> (<?= e(label_profil($activeUser['profil'])) ?>)</div>
        <div class="actions-inline" style="gap:8px;flex-wrap:wrap;">
            <a href="<?= e(url('laporan.php?bulan=' . $bulan . '&tahun=' . $tahun . '&export=pdf')) ?>" class="btn btn-primary" data-no-prefetch><?= finara_icon('download', 16) ?><span>Unduh PDF</span></a>
            <a href="<?= e(url('laporan.php?bulan=' . $bulan . '&tahun=' . $tahun . '&export=csv')) ?>" class="btn btn-secondary" data-no-prefetch><span>CSV</span></a>
            <button type="button" class="btn btn-secondary" onclick="window.print()"><?= finara_icon('printer', 16) ?><span>Cetak</span></button>
        </div>
    </div>

    <section class="summary-strip cols-3" aria-label="Ringkasan laporan <?= e($periodeLabel) ?>">
        <div class="summary-cell"><span class="summary-label">Pemasukan</span><div class="summary-val text-income tabular">+<?= e(rupiah($ringkasan['total_pemasukan'])) ?></div></div>
        <div class="summary-cell"><span class="summary-label">Pengeluaran</span><div class="summary-val text-expense tabular">-<?= e(rupiah($ringkasan['total_pengeluaran'])) ?></div></div>
        <div class="summary-cell"><span class="summary-label">Sisa saldo</span><div class="summary-val tabular"><?= e(rupiah($ringkasan['sisa_saldo'])) ?></div></div>
    </section>

    <section class="panel" aria-label="Pengeluaran per kategori">
        <div class="section-head"><h2 class="section-title">Pengeluaran per kategori</h2></div>
        <?php if (empty($perKategori)): ?>
            <p class="caption mb-0">Tidak ada pengeluaran pada <?= e($periodeLabel) ?>.</p>
        <?php else: ?>
            <div class="list-rows">
                <?php foreach ($perKategori as $pk): ?>
                    <?php $pct = $ringkasan['total_pengeluaran'] > 0 ? round(((float)$pk['total'] / $ringkasan['total_pengeluaran']) * 100, 1) : 0.0; $scale = min(1, max(0, $pct / 100)); ?>
                    <div class="list-row" style="flex-direction:column;align-items:stretch;gap:8px;">
                        <div class="label-row"><span class="fw-500"><?= e($pk['nama']) ?></span><span class="caption tabular"><strong><?= e(rupiah((float)$pk['total'])) ?></strong> · <?= e(format_persen($pct)) ?></span></div>
                        <div class="progress-track"><div class="progress-fill" data-scale="<?= $scale ?>" style="--p:<?= $scale ?>"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel panel-flush" aria-label="Rincian transaksi">
        <div class="section-head" style="padding:20px 24px 0;"><h2 class="section-title">Rincian transaksi (<?= count($transaksi) ?>)</h2></div>
        <?php if (empty($transaksi)): ?>
            <div class="empty-state"><p>Tidak ada transaksi pada <?= e($periodeLabel) ?>.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table resp-table">
                    <thead><tr><th>Tanggal</th><th>Kategori</th><th>Jenis</th><th>Catatan</th><th class="text-right">Nominal</th></tr></thead>
                    <tbody>
                        <?php foreach ($transaksi as $row): ?>
                            <tr>
                                <td data-label="Tanggal" class="tabular text-secondary"><?= e(format_tanggal_id($row['tanggal'])) ?></td>
                                <td class="cell-primary fw-500"><?= e($row['nama_kategori']) ?></td>
                                <td data-label="Jenis"><span class="status-tag <?= $row['jenis'] === 'PEMASUKAN' ? 'safe' : 'danger' ?>"><?= $row['jenis'] === 'PEMASUKAN' ? 'Pemasukan' : 'Pengeluaran' ?></span></td>
                                <td data-label="Catatan" class="text-secondary cell-hide-empty"><?= e($row['catatan'] ?: '-') ?></td>
                                <td data-label="Nominal" class="text-right amount-text <?= $row['jenis'] === 'PEMASUKAN' ? 'text-income' : 'text-expense' ?>"><?= $row['jenis'] === 'PEMASUKAN' ? '+' : '-' ?><?= e(rupiah((float)$row['jumlah'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
