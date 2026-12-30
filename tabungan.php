<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$targetModel = new TargetTabungan();
$setoranModel = new SetoranTabungan();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'tambah_target') { $res = $targetModel->tambah($uid, (string)($_POST['nama'] ?? ''), parse_nominal($_POST['target_jumlah'] ?? 0), (string)($_POST['tanggal_target'] ?? '')); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tabungan.php'); }
    if ($action === 'ubah_target') { $res = $targetModel->ubah((string)($_POST['id'] ?? ''), $uid, (string)($_POST['nama'] ?? ''), parse_nominal($_POST['target_jumlah'] ?? 0), (string)($_POST['tanggal_target'] ?? '')); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tabungan.php'); }
    if ($action === 'hapus_target') { $res = $targetModel->hapus((string)($_POST['id'] ?? ''), $uid); if (is_ajax_request()) json_response($res, $res['ok'] ? 200 : 404); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tabungan.php'); }
    if ($action === 'catat_setoran') { $res = $targetModel->catatSetoran((string)($_POST['id_target'] ?? ''), $uid, parse_nominal($_POST['jumlah'] ?? 0), (string)($_POST['tanggal'] ?? date('Y-m-d'))); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tabungan.php'); }
    if ($action === 'hapus_setoran') {
        $targetId = (string)($_POST['id_target'] ?? '');
        $res = $setoranModel->hapus((string)($_POST['id_setoran'] ?? ''), $uid);
        if (is_ajax_request()) {
            $targetRow = null;
            foreach ($targetModel->getSemua($uid) as $tr) { if ($tr['id'] === $targetId) { $targetRow = $tr; break; } }
            json_response(['ok' => $res['ok'], 'message' => $res['message'], 'target' => $targetRow ? ['terkumpul' => $targetRow['terkumpul'], 'target_jumlah' => (float)$targetRow['target_jumlah'], 'sisa' => $targetRow['sisa'], 'progres' => $targetRow['progres'], 'count_setoran' => count($targetRow['riwayat_setoran'])] : null], $res['ok'] ? 200 : 404);
        }
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tabungan.php');
    }
}

$targets = $targetModel->getSemua($uid);
$todayTb = new DateTimeImmutable(date('Y-m-d'));
$totalTerkumpul = array_sum(array_map(fn($r) => (float)$r['terkumpul'], $targets));

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
        const setorBtn = e.target.closest('[data-setor-target]');
        if (setorBtn) {
            e.preventDefault();
            const t = JSON.parse(setorBtn.getAttribute('data-setor-target'));
            document.getElementById('setor_tb_id').value = t.id;
            document.getElementById('setor_tb_title').textContent = 'Setor: ' + t.nama;
            const jmlEl = document.getElementById('setor_tb_jml'); if (jmlEl) jmlEl.value = '';
            window.finaraOpenModal('setorTargetModal', setorBtn);
            return;
        }
        const editBtn = e.target.closest('[data-edit-target]');
        if (editBtn) {
            e.preventDefault();
            const t = JSON.parse(editBtn.getAttribute('data-edit-target'));
            document.getElementById('edit_tb_id').value = t.id;
            document.getElementById('edit_tb_nama').value = t.nama;
            document.getElementById('edit_tb_nominal').value = String(Math.round(Number(t.target_jumlah)));
            document.getElementById('edit_tb_tgl').value = t.tanggal_target;
            window.finaraOpenModal('editTargetModal', editBtn);
        }
    });
    window.finaraAfterAjax = (mode, data, form) => {
        if (mode === 'remove-row' && data.target) {
            const box = form.closest('[data-target-box]'); if (!box) return;
            const t = data.target;
            const badge = box.querySelector('[data-tb-badge]'), summary = box.querySelector('[data-tb-terkumpul]'), sisa = box.querySelector('[data-tb-sisa]'), fill = box.querySelector('.progress-fill'), sumLbl = box.querySelector('[data-tb-count]');
            const pctStr = String(t.progres).replace('.', ',') + '%';
            if (badge) { badge.className = 'status-tag ' + (t.progres >= 100 ? 'safe' : 'neutral'); badge.textContent = t.progres >= 100 ? 'Tercapai' : pctStr; }
            if (summary) summary.textContent = window.formatRupiahChart(t.terkumpul);
            if (sisa) sisa.textContent = t.sisa > 0 ? 'Kurang ' + window.formatRupiahChart(t.sisa) : 'Target tercapai';
            if (fill) fill.style.setProperty('--p', String(Math.min(1, Number(t.progres) / 100)));
            if (sumLbl) sumLbl.textContent = 'Riwayat setoran (' + t.count_setoran + ')';
        }
    };
});
</script>
HTML;

$pageTitle = 'Tabungan';
$currentNav = 'tabungan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <div class="toolbar-head">
        <div class="caption tabular">Total terkumpul: <strong style="color:var(--text);"><?= e(rupiah($totalTerkumpul)) ?></strong></div>
        <button type="button" class="btn btn-primary" data-open-modal="addTargetModal"><?= finara_icon('plus', 16) ?><span>Tambah target</span></button>
    </div>

    <section class="panel panel-flush" aria-label="Daftar target tabungan">
        <div class="empty-state" id="tbEmptyBox" <?= empty($targets) ? '' : 'hidden' ?>>
            <p>Belum ada target tabungan yang dibuat.</p>
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="addTargetModal">Tambah target</button>
        </div>

        <?php if (!empty($targets)): ?>
            <?php foreach ($targets as $t): ?>
                <?php
                $tPayload = json_encode(['id' => $t['id'], 'nama' => $t['nama'], 'target_jumlah' => (float)$t['target_jumlah'], 'tanggal_target' => $t['tanggal_target']], JSON_UNESCAPED_UNICODE);
                $tbDiff = (int)$todayTb->diff(new DateTimeImmutable($t['tanggal_target']))->format('%r%a');
                $dueText = $tbDiff < 0 ? 'Lewat ' . abs($tbDiff) . ' hari' : ($tbDiff === 0 ? 'Hari ini' : $tbDiff . ' hari lagi');
                $scaleTb = min(1, max(0, ((float)$t['progres']) / 100));
                ?>
                <div class="goal-row" data-row-item data-target-box>
                    <div class="goal-top">
                        <div><h2 class="goal-title"><?= e($t['nama']) ?></h2><div class="caption">Tenggat <?= e(format_tanggal_id($t['tanggal_target'])) ?> · <?= e($dueText) ?></div></div>
                        <span class="status-tag <?= $t['progres'] >= 100 ? 'safe' : 'neutral' ?> tabular" data-tb-badge><?= $t['progres'] >= 100 ? 'Tercapai' : e(format_persen((float)$t['progres'])) ?></span>
                    </div>
                    <div class="goal-amounts tabular">
                        <div><span class="goal-collected text-income" data-tb-terkumpul><?= e(rupiah($t['terkumpul'])) ?></span><span class="caption"> / <?= e(rupiah((float)$t['target_jumlah'])) ?></span></div>
                        <span class="caption" data-tb-sisa><?= $t['sisa'] > 0 ? 'Kurang ' . e(rupiah($t['sisa'])) : 'Target tercapai' ?></span>
                    </div>
                    <div class="progress-track"><div class="progress-fill" data-scale="<?= $scaleTb ?>" style="--p:<?= $scaleTb ?>"></div></div>
                    <div class="goal-foot">
                        <button type="button" class="btn btn-secondary btn-sm" data-setor-target="<?= e($tPayload) ?>"><?= finara_icon('plus', 14) ?><span>Setor</span></button>
                        <div class="actions-inline">
                            <button type="button" class="btn-action-ico" title="Ubah target" aria-label="Ubah target <?= e($t['nama']) ?>" data-edit-target="<?= e($tPayload) ?>"><?= finara_icon('edit', 16) ?></button>
                            <form method="post" data-ajax="remove-row" data-empty-show="#tbEmptyBox" data-confirm="Hapus target tabungan <?= e($t['nama']) ?> beserta setorannya?" style="display:inline;">
                                <?= csrf_field() ?><input type="hidden" name="action" value="hapus_target"><input type="hidden" name="id" value="<?= e($t['id']) ?>">
                                <button type="submit" class="btn-action-ico danger" title="Hapus target" aria-label="Hapus target <?= e($t['nama']) ?>"><?= finara_icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </div>
                    <?php if (!empty($t['riwayat_setoran'])): ?>
                        <details class="goal-history">
                            <summary data-tb-count>Riwayat setoran (<?= count($t['riwayat_setoran']) ?>)</summary>
                            <div class="list-rows mt-8">
                                <?php foreach ($t['riwayat_setoran'] as $s): ?>
                                    <div class="list-row" style="padding:8px 0;" data-row-item>
                                        <span class="caption tabular"><?= e(format_tanggal_id($s['tanggal'])) ?></span>
                                        <div class="actions-inline" style="gap:10px;">
                                            <span class="amount-text text-income">+<?= e(rupiah((float)$s['jumlah'])) ?></span>
                                            <form method="post" data-ajax="remove-row" data-confirm="Hapus setoran ini?" style="display:inline;">
                                                <?= csrf_field() ?><input type="hidden" name="action" value="hapus_setoran"><input type="hidden" name="id_target" value="<?= e($t['id']) ?>"><input type="hidden" name="id_setoran" value="<?= e($s['id']) ?>">
                                                <button type="submit" class="btn-action-ico danger" title="Hapus setoran" aria-label="Hapus setoran tanggal <?= e(format_tanggal_id($s['tanggal'])) ?>"><?= finara_icon('trash', 14) ?></button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<div class="modal" id="addTargetModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="addTargetTitle" aria-modal="true">
        <div class="modal-header"><h2 id="addTargetTitle">Tambah target tabungan</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="tambah_target">
            <div class="form-group"><label for="tb_nama">Nama target</label><input type="text" id="tb_nama" name="nama" maxlength="120" placeholder="Contoh: Laptop kuliah" data-autofocus="1" required></div>
            <div class="form-group"><label for="tb_nominal">Target (Rp)</label><input type="text" id="tb_nominal" name="target_jumlah" inputmode="numeric" placeholder="5.000.000" data-rupiah="1" required></div>
            <div class="form-group"><label for="tb_tgl">Tenggat</label><input type="date" id="tb_tgl" name="tanggal_target" value="<?= e(date('Y-m-d', strtotime('+90 days'))) ?>" required></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="setorTargetModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="setor_tb_title" aria-modal="true">
        <div class="modal-header"><h2 id="setor_tb_title">Catat setoran</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="catat_setoran"><input type="hidden" name="id_target" id="setor_tb_id">
            <div class="form-group"><label for="setor_tb_jml">Nominal setoran (Rp)</label><input type="text" name="jumlah" id="setor_tb_jml" inputmode="numeric" placeholder="100.000" data-rupiah="1" data-autofocus="1" required></div>
            <div class="form-group"><label for="setor_tb_tgl">Tanggal</label><input type="date" name="tanggal" id="setor_tb_tgl" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="editTargetModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="editTargetTitle" aria-modal="true">
        <div class="modal-header"><h2 id="editTargetTitle">Ubah target</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah_target"><input type="hidden" name="id" id="edit_tb_id">
            <div class="form-group"><label for="edit_tb_nama">Nama target</label><input type="text" name="nama" id="edit_tb_nama" maxlength="120" required></div>
            <div class="form-group"><label for="edit_tb_nominal">Target (Rp)</label><input type="text" name="target_jumlah" id="edit_tb_nominal" inputmode="numeric" data-rupiah="1" required></div>
            <div class="form-group"><label for="edit_tb_tgl">Tenggat</label><input type="date" name="tanggal_target" id="edit_tb_tgl" required></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
