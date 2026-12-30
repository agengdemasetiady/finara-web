<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$profil = $activeUser['profil'];
$angModel = new Anggaran();
$katModel = new Kategori();

$bulan = isset($_GET['bulan']) ? max(1, min(12, (int)$_GET['bulan'])) : (int)date('n');
$tahun = isset($_GET['tahun']) ? max(2000, min(2100, (int)$_GET['tahun'])) : (int)date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $pBulan = max(1, min(12, (int)($_POST['bulan'] ?? $bulan)));
    $pTahun = max(2000, min(2100, (int)($_POST['tahun'] ?? $tahun)));

    if ($action === 'tambah') {
        $res = $angModel->tambah($uid, (string)($_POST['id_kategori'] ?? ''), $pBulan, $pTahun, parse_nominal($_POST['batas_jumlah'] ?? 0), $profil);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('anggaran.php?bulan=' . $pBulan . '&tahun=' . $pTahun);
    }
    if ($action === 'ubah') {
        $id = (string)($_POST['id'] ?? '');
        $res = $angModel->ubah($id, $uid, parse_nominal($_POST['batas_jumlah'] ?? 0));
        if (is_ajax_request()) {
            $updatedList = $angModel->getByPeriode($uid, $pBulan, $pTahun);
            $item = null;
            foreach ($updatedList as $row) { if ($row['id'] === $id) { $item = $row; break; } }
            json_response(['ok' => $res['ok'], 'message' => $res['message'], 'item' => $item, 'total_batas' => array_sum(array_map(fn($r) => (float)$r['batas_jumlah'], $updatedList)), 'total_pakai' => array_sum(array_map(fn($r) => (float)$r['terpakai'], $updatedList))], $res['ok'] ? 200 : 422);
        }
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('anggaran.php?bulan=' . $pBulan . '&tahun=' . $pTahun);
    }
    if ($action === 'hapus') {
        $res = $angModel->hapus((string)($_POST['id'] ?? ''), $uid);
        if (is_ajax_request()) {
            $updatedList = $angModel->getByPeriode($uid, $pBulan, $pTahun);
            json_response(['ok' => $res['ok'], 'message' => $res['message'], 'total_batas' => array_sum(array_map(fn($r) => (float)$r['batas_jumlah'], $updatedList)), 'total_pakai' => array_sum(array_map(fn($r) => (float)$r['terpakai'], $updatedList))], $res['ok'] ? 200 : 404);
        }
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('anggaran.php?bulan=' . $pBulan . '&tahun=' . $pTahun);
    }
}

$katPengeluaran = $katModel->getUntukPengguna($uid, $profil, 'PENGELUARAN');
$anggaranList = $angModel->getByPeriode($uid, $bulan, $tahun);
$totalBatas = array_sum(array_map(fn($r) => (float)$r['batas_jumlah'], $anggaranList));
$totalPakai = array_sum(array_map(fn($r) => (float)$r['terpakai'], $anggaranList));

ob_start();
?>
<form method="get" action="<?= e(url('anggaran.php')) ?>" class="period-inline" data-live-form>
    <select name="bulan" aria-label="Pilih bulan"><?php foreach (NAMA_BULAN as $num => $nm): ?><option value="<?= $num ?>" <?= $num === $bulan ? 'selected' : '' ?>><?= e($nm) ?></option><?php endforeach; ?></select>
    <input type="number" name="tahun" min="2000" max="2100" value="<?= $tahun ?>" inputmode="numeric" aria-label="Tahun">
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Tampilkan</button></noscript>
</form>
<?php
$topbarControl = ob_get_clean();

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-ang]');
        if (!btn) return;
        e.preventDefault();
        const a = JSON.parse(btn.getAttribute('data-edit-ang'));
        document.getElementById('edit_ang_id').value = a.id;
        document.getElementById('edit_ang_kat_lbl').textContent = a.nama_kategori;
        document.getElementById('edit_ang_batas').value = String(Math.round(Number(a.batas_jumlah)));
        window.finaraOpenModal('editAnggaranModal', btn);
    });
    window.finaraAfterAjax = (mode, data) => {
        if (typeof data.total_batas === 'number') { const tb = document.getElementById('angTotalBatas'); if (tb) tb.textContent = window.formatRupiahChart(data.total_batas); }
        if (typeof data.total_pakai === 'number') { const tp = document.getElementById('angTotalPakai'); if (tp) tp.textContent = window.formatRupiahChart(data.total_pakai); }
    };
});
</script>
HTML;

$pageTitle = 'Anggaran';
$currentNav = 'anggaran';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <div class="toolbar-head">
        <div class="caption">Peringatan aktif saat pemakaian mencapai 80%.</div>
        <button type="button" class="btn btn-primary" data-open-modal="addAnggaranModal"><?= finara_icon('plus', 16) ?><span>Tambah anggaran</span></button>
    </div>

    <section class="summary-strip cols-2" aria-label="Total anggaran">
        <div class="summary-cell"><span class="summary-label">Total terpakai</span><div class="summary-val tabular" id="angTotalPakai"><?= e(rupiah($totalPakai)) ?></div></div>
        <div class="summary-cell"><span class="summary-label">Total batas</span><div class="summary-val tabular" id="angTotalBatas"><?= e(rupiah($totalBatas)) ?></div></div>
    </section>

    <section class="panel panel-flush" aria-label="Daftar anggaran per kategori">
        <div class="empty-state" id="angEmptyBox" <?= empty($anggaranList) ? '' : 'hidden' ?>>
            <p>Belum ada anggaran untuk <?= e(NAMA_BULAN[$bulan] . ' ' . $tahun) ?>.</p>
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="addAnggaranModal">Tambah anggaran</button>
        </div>

        <?php if (!empty($anggaranList)): ?>
            <?php foreach ($anggaranList as $a): ?>
                <?php
                $scale = min(1, max(0, ((float)$a['persentase']) / 100));
                $fillCls = $a['status'] === 'melebihi' ? 'is-danger' : ($a['status'] === 'hampir' ? 'is-warn' : '');
                $stCls = $a['status'] === 'melebihi' ? 'danger' : ($a['status'] === 'hampir' ? 'warn' : 'safe');
                $stLbl = $a['status'] === 'melebihi' ? 'Melewati batas' : ($a['status'] === 'hampir' ? 'Hampir habis' : 'Aman');
                $aPayload = json_encode(['id' => $a['id'], 'nama_kategori' => $a['nama_kategori'], 'batas_jumlah' => (float)$a['batas_jumlah']], JSON_UNESCAPED_UNICODE);
                ?>
                <div class="budget-row" data-row-item>
                    <div class="budget-row-top">
                        <div class="budget-name-wrap">
                            <span class="budget-name"><?= e($a['nama_kategori']) ?></span>
                            <span class="status-tag <?= $stCls ?>"><?= e($stLbl) ?> · <?= e(format_persen((float)$a['persentase'])) ?></span>
                        </div>
                        <div class="actions-inline">
                            <button type="button" class="btn-action-ico" title="Ubah batas" aria-label="Ubah anggaran <?= e($a['nama_kategori']) ?>" data-edit-ang="<?= e($aPayload) ?>"><?= finara_icon('edit', 16) ?></button>
                            <form method="post" data-ajax="remove-row" data-empty-show="#angEmptyBox" data-confirm="Hapus anggaran <?= e($a['nama_kategori']) ?>?" style="display:inline;">
                                <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= e($a['id']) ?>"><input type="hidden" name="bulan" value="<?= $bulan ?>"><input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <button type="submit" class="btn-action-ico danger" title="Hapus" aria-label="Hapus anggaran <?= e($a['nama_kategori']) ?>"><?= finara_icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </div>
                    <div class="progress-track has-threshold" title="Penanda batas 80%"><div class="progress-fill <?= $fillCls ?>" data-scale="<?= $scale ?>" style="--p:<?= $scale ?>"></div></div>
                    <div class="budget-row-meta tabular">
                        <span><strong><?= e(rupiah($a['terpakai'])) ?></strong> / <?= e(rupiah((float)$a['batas_jumlah'])) ?></span>
                        <span><?= $a['sisa'] >= 0 ? 'Sisa ' . e(rupiah($a['sisa'])) : 'Lebih ' . e(rupiah(abs($a['sisa']))) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<div class="modal" id="addAnggaranModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="addAngTitle" aria-modal="true">
        <div class="modal-header"><h2 id="addAngTitle">Tambah anggaran</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="tambah"><input type="hidden" name="bulan" value="<?= $bulan ?>"><input type="hidden" name="tahun" value="<?= $tahun ?>">
            <div class="form-group"><label for="ang_kat">Kategori pengeluaran</label><select id="ang_kat" name="id_kategori" required><option value="">Pilih kategori</option><?php foreach ($katPengeluaran as $kp): ?><option value="<?= e($kp['id']) ?>"><?= e($kp['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="ang_batas">Batas bulanan (Rp)</label><input type="text" id="ang_batas" name="batas_jumlah" inputmode="numeric" placeholder="800.000" data-rupiah="1" data-autofocus="1" required></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="editAnggaranModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="editAngTitle" aria-modal="true">
        <div class="modal-header"><h2 id="editAngTitle">Ubah batas anggaran</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah"><input type="hidden" name="id" id="edit_ang_id"><input type="hidden" name="bulan" value="<?= $bulan ?>"><input type="hidden" name="tahun" value="<?= $tahun ?>">
            <div class="caption">Kategori: <strong id="edit_ang_kat_lbl" style="color:var(--text);"></strong></div>
            <div class="form-group"><label for="edit_ang_batas">Batas bulanan (Rp)</label><input type="text" id="edit_ang_batas" name="batas_jumlah" inputmode="numeric" data-rupiah="1" data-autofocus="1" required></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
