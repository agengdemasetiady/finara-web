<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$profil = $activeUser['profil'];

$txModel = new Transaksi();
$katModel = new Kategori();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'tambah') {
        $res = $txModel->tambah($_POST, $uid, $profil);
        if (is_ajax_request()) {
            $notifHeader = new Notifikasi();
            json_response(['ok' => $res['ok'], 'message' => $res['message'], 'peringatan' => $res['peringatan'] ?? null, 'unread' => $notifHeader->hitungBelumDibaca($uid)], $res['ok'] ? 200 : 422);
        }
        if ($res['ok']) {
            set_flash('success', $res['message']);
            if (!empty($res['peringatan'])) set_flash($res['peringatan']['level'], $res['peringatan']['pesan']);
        } else {
            set_flash('danger', $res['message']);
        }
        $redir = trim((string)($_POST['redirect_to'] ?? ''));
        if ($redir !== '' && substr($redir, 0, 1) === '/' && substr($redir, 0, 2) !== '//') { header('Location: ' . $redir); exit; }
        redirect('transaksi.php');
    }

    if ($action === 'ubah') {
        $id = trim((string)($_POST['id'] ?? ''));
        $res = $txModel->ubah($id, $_POST, $uid, $profil);
        if (is_ajax_request()) {
            $notifHeader = new Notifikasi();
            json_response(['ok' => $res['ok'], 'message' => $res['message'], 'peringatan' => $res['peringatan'] ?? null, 'unread' => $notifHeader->hitungBelumDibaca($uid)], $res['ok'] ? 200 : 422);
        }
        if ($res['ok']) {
            set_flash('success', $res['message']);
            if (!empty($res['peringatan'])) set_flash($res['peringatan']['level'], $res['peringatan']['pesan']);
        } else {
            set_flash('danger', $res['message']);
        }
        $redir = trim((string)($_POST['redirect_to'] ?? ''));
        if ($redir !== '' && substr($redir, 0, 1) === '/' && substr($redir, 0, 2) !== '//') { header('Location: ' . $redir); exit; }
        redirect('transaksi.php');
    }

    if ($action === 'hapus') {
        $id = trim((string)($_POST['id'] ?? ''));
        $res = $txModel->hapus($id, $uid);
        if (is_ajax_request()) json_response($res, $res['ok'] ? 200 : 404);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('transaksi.php');
    }
}

$kategoriAll = $katModel->getUntukPengguna($uid, $profil);
$editItem = null;
if (isset($_GET['edit']) && is_valid_uuid((string)$_GET['edit'])) $editItem = $txModel->getById((string)$_GET['edit'], $uid);

$filter = [
    'tgl_mulai' => (string)($_GET['tgl_mulai'] ?? ''), 'tgl_selesai' => (string)($_GET['tgl_selesai'] ?? ''),
    'jenis' => (string)($_GET['jenis'] ?? ''), 'id_kategori' => (string)($_GET['id_kategori'] ?? ''), 'q' => (string)($_GET['q'] ?? ''),
];
$hasActiveFilter = $filter['tgl_mulai'] !== '' || $filter['tgl_selesai'] !== '' || $filter['jenis'] !== '' || $filter['id_kategori'] !== '' || $filter['q'] !== '';

if ($filter['tgl_mulai'] !== '' && $filter['tgl_selesai'] !== '') $periodeKeterangan = format_tanggal_id($filter['tgl_mulai']) . ' - ' . format_tanggal_id($filter['tgl_selesai']);
elseif ($filter['tgl_mulai'] !== '') $periodeKeterangan = 'Mulai ' . format_tanggal_id($filter['tgl_mulai']);
elseif ($filter['tgl_selesai'] !== '') $periodeKeterangan = 'Sampai ' . format_tanggal_id($filter['tgl_selesai']);
else $periodeKeterangan = 'Semua periode';

$listTx = $txModel->cari($uid, $filter, 500);
$totalMasuk = 0.0; $totalKeluar = 0.0; $groupedTx = [];
foreach ($listTx as $t) {
    if ($t['jenis'] === 'PEMASUKAN') $totalMasuk += (float)$t['jumlah'];
    else $totalKeluar += (float)$t['jumlah'];
    $groupedTx[$t['tanggal']][] = $t;
}
$selisih = $totalMasuk - $totalKeluar;

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    const recalcTxTotals = () => {
        let masuk = 0, keluar = 0;
        document.querySelectorAll('[data-tx-row]').forEach((row) => {
            if (row.classList.contains('is-leaving')) return;
            const nom = Number(row.getAttribute('data-jumlah') || 0);
            if (row.getAttribute('data-jenis') === 'PEMASUKAN') masuk += nom;
            else keluar += nom;
        });
        const mEl = document.getElementById('txTotalMasuk'), kEl = document.getElementById('txTotalKeluar'), sEl = document.getElementById('txTotalSelisih');
        const diff = masuk - keluar;
        if (mEl) mEl.textContent = '+' + window.formatRupiahChart(masuk);
        if (kEl) kEl.textContent = '-' + window.formatRupiahChart(keluar);
        if (sEl) sEl.textContent = (diff < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(diff)).toLocaleString('id-ID');
    };
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-tx]');
        if (!btn) return;
        e.preventDefault();
        const item = JSON.parse(btn.getAttribute('data-edit-tx'));
        document.getElementById('edit_tx_id').value = item.id;
        document.getElementById('edit_tx_jenis').value = item.jenis;
        if (typeof window.finaraApplyCatFilter === 'function') window.finaraApplyCatFilter('txedit', item.id_kategori);
        document.getElementById('edit_tx_jumlah').value = String(Math.round(Number(item.jumlah)));
        document.getElementById('edit_tx_tanggal').value = item.tanggal;
        document.getElementById('edit_tx_catatan').value = item.catatan || '';
        window.finaraOpenModal('editTxModal', btn);
    });
    window.finaraAfterAjax = (mode) => { if (mode === 'remove-row') recalcTxTotals(); };
});
</script>
HTML;

$pageTitle = 'Transaksi';
$currentNav = 'transaksi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <section class="summary-strip cols-3" aria-label="Ringkasan transaksi">
        <div class="summary-cell"><span class="summary-label">Pemasukan</span><div class="summary-val text-income tabular" id="txTotalMasuk">+<?= e(rupiah($totalMasuk)) ?></div><span class="summary-note"><?= e($periodeKeterangan) ?></span></div>
        <div class="summary-cell"><span class="summary-label">Pengeluaran</span><div class="summary-val text-expense tabular" id="txTotalKeluar">-<?= e(rupiah($totalKeluar)) ?></div><span class="summary-note"><?= count($listTx) ?> transaksi</span></div>
        <div class="summary-cell"><span class="summary-label">Selisih</span><div class="summary-val tabular" id="txTotalSelisih"><?= e(rupiah($selisih)) ?></div><span class="summary-note"><?= $selisih >= 0 ? 'Surplus' : 'Defisit' ?></span></div>
    </section>

    <div>
        <button type="button" class="btn btn-secondary filter-toggle-mobile" data-toggle-filters="txFilterWrap" aria-expanded="<?= $hasActiveFilter ? 'true' : 'false' ?>">
            <?= finara_icon('filter', 16) ?><span>Filter<?= $hasActiveFilter ? ' aktif' : '' ?></span>
        </button>
        <div class="filter-collapsible <?= $hasActiveFilter ? 'is-open' : '' ?>" id="txFilterWrap">
            <form method="get" action="<?= e(url('transaksi.php')) ?>" class="filter-row-tx" data-live-form>
                <div class="form-group"><label for="f_q">Cari</label><div class="input-icon-wrap"><span class="input-leading"><?= finara_icon('search', 16) ?></span><input type="search" id="f_q" name="q" class="has-leading" value="<?= e($filter['q']) ?>" placeholder="Cari catatan atau kategori" data-live-search enterkeyhint="search"></div></div>
                <div class="form-group"><label for="f_jenis">Jenis</label><select id="f_jenis" name="jenis"><option value="">Semua</option><option value="PEMASUKAN" <?= $filter['jenis'] === 'PEMASUKAN' ? 'selected' : '' ?>>Pemasukan</option><option value="PENGELUARAN" <?= $filter['jenis'] === 'PENGELUARAN' ? 'selected' : '' ?>>Pengeluaran</option></select></div>
                <div class="form-group"><label for="f_kat">Kategori</label><select id="f_kat" name="id_kategori"><option value="">Semua</option><?php foreach ($kategoriAll as $kat): ?><option value="<?= e($kat['id']) ?>" <?= $filter['id_kategori'] === $kat['id'] ? 'selected' : '' ?>><?= e($kat['nama']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="f_mulai">Dari</label><input type="date" id="f_mulai" name="tgl_mulai" value="<?= e($filter['tgl_mulai']) ?>"></div>
                <div class="form-group"><label for="f_selesai">Sampai</label><input type="date" id="f_selesai" name="tgl_selesai" value="<?= e($filter['tgl_selesai']) ?>"></div>
                <div class="filter-actions"><a href="<?= e(url('transaksi.php')) ?>" class="btn btn-secondary" data-live-nav>Reset</a></div>
            </form>
        </div>
    </div>

    <section class="panel panel-flush" aria-label="Daftar transaksi">
        <div class="empty-state" id="txEmptyBox" <?= empty($listTx) ? '' : 'hidden' ?>>
            <p><?= $hasActiveFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Belum ada transaksi tercatat.' ?></p>
            <?php if ($hasActiveFilter): ?>
                <a href="<?= e(url('transaksi.php')) ?>" class="btn btn-secondary btn-sm" data-live-nav>Reset filter</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary btn-sm" data-open-modal="quickTxModal">Catat transaksi</button>
            <?php endif; ?>
        </div>

        <?php if (!empty($groupedTx)): ?>
            <?php foreach ($groupedTx as $tglKey => $rows): ?>
                <?php $dayNet = 0.0; foreach ($rows as $r) { $dayNet += $r['jenis'] === 'PEMASUKAN' ? (float)$r['jumlah'] : -(float)$r['jumlah']; } ?>
                <div class="date-group">
                    <div class="date-group-header"><span><?= e(format_hari_grup($tglKey)) ?></span><span class="tabular"><?= ($dayNet > 0 ? '+' : '') . e(rupiah($dayNet)) ?></span></div>
                    <div class="table-wrap">
                        <table class="data-table resp-table">
                            <thead class="sr-only"><tr><th>Kategori</th><th>Catatan</th><th class="text-right">Nominal</th><th class="text-right">Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows as $tx): ?>
                                    <?php $payload = json_encode(['id' => $tx['id'], 'id_kategori' => $tx['id_kategori'], 'jenis' => $tx['jenis'], 'jumlah' => (float)$tx['jumlah'], 'tanggal' => $tx['tanggal'], 'catatan' => (string)($tx['catatan'] ?? '')], JSON_UNESCAPED_UNICODE); ?>
                                    <tr data-row-item data-tx-row data-jenis="<?= e($tx['jenis']) ?>" data-jumlah="<?= e((string)(float)$tx['jumlah']) ?>">
                                        <td class="cell-primary fw-500" style="width:28%;"><?= e($tx['nama_kategori']) ?></td>
                                        <td data-label="Catatan" class="text-secondary cell-hide-empty"><?= e($tx['catatan'] ?: '') ?></td>
                                        <td data-label="Nominal" class="text-right amount-text <?= $tx['jenis'] === 'PEMASUKAN' ? 'text-income' : 'text-expense' ?>" style="width:22%;"><?= $tx['jenis'] === 'PEMASUKAN' ? '+' : '-' ?><?= e(rupiah((float)$tx['jumlah'])) ?></td>
                                        <td class="cell-actions text-right" style="width:104px;">
                                            <div class="actions-inline">
                                                <button type="button" class="btn-action-ico" title="Ubah" aria-label="Ubah transaksi <?= e($tx['nama_kategori']) ?>" data-edit-tx="<?= e($payload) ?>"><?= finara_icon('edit', 16) ?></button>
                                                <form method="post" data-ajax="remove-row" data-empty-show="#txEmptyBox" data-confirm="Hapus transaksi ini?" style="display:inline;">
                                                    <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= e($tx['id']) ?>">
                                                    <button type="submit" class="btn-action-ico danger" title="Hapus" aria-label="Hapus transaksi <?= e($tx['nama_kategori']) ?>"><?= finara_icon('trash', 16) ?></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<div class="modal <?= $editItem ? 'open' : '' ?>" id="editTxModal" aria-hidden="<?= $editItem ? 'false' : 'true' ?>">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog glass-surface" role="dialog" aria-labelledby="editTxTitle" aria-modal="true">
        <div class="modal-header"><h2 id="editTxTitle">Ubah transaksi</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah"><input type="hidden" name="id" id="edit_tx_id" value="<?= e($editItem['id'] ?? '') ?>"><input type="hidden" name="redirect_to" value="<?= e($_SERVER['REQUEST_URI'] ?? url('transaksi.php')) ?>">
            <div class="form-row-2">
                <div class="form-group"><label for="edit_tx_jenis">Jenis</label><select name="jenis" id="edit_tx_jenis" data-jenis-select="txedit" required><?php $ej = $editItem['jenis'] ?? 'PENGELUARAN'; ?><option value="PENGELUARAN" <?= $ej === 'PENGELUARAN' ? 'selected' : '' ?>>Pengeluaran</option><option value="PEMASUKAN" <?= $ej === 'PEMASUKAN' ? 'selected' : '' ?>>Pemasukan</option></select></div>
                <div class="form-group"><label for="edit_tx_tanggal">Tanggal</label><input type="date" name="tanggal" id="edit_tx_tanggal" value="<?= e($editItem['tanggal'] ?? date('Y-m-d')) ?>" required></div>
            </div>
            <div class="form-group"><label for="edit_tx_kategori">Kategori</label><select name="id_kategori" id="edit_tx_kategori" data-kat-target="txedit" required><option value="">Pilih kategori</option><?php foreach ($kategoriAll as $kat): ?><option value="<?= e($kat['id']) ?>" data-jenis="<?= e($kat['jenis']) ?>" <?= ($editItem['id_kategori'] ?? '') === $kat['id'] ? 'selected' : '' ?>><?= e($kat['nama']) ?><?= (int)$kat['is_bawaan'] === 0 ? ' (Pribadi)' : '' ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="edit_tx_jumlah">Nominal (Rp)</label><input type="text" id="edit_tx_jumlah" name="jumlah" inputmode="numeric" data-rupiah="1" value="<?= $editItem ? e(number_format((float)$editItem['jumlah'], 0, ',', '.')) : '' ?>" required></div>
            <div class="form-group"><label for="edit_tx_catatan">Catatan (opsional)</label><input type="text" id="edit_tx_catatan" name="catatan" maxlength="500" value="<?= e($editItem['catatan'] ?? '') ?>" placeholder="Keterangan singkat"></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
