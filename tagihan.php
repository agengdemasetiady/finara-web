<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$tagihanModel = new PengingatTagihan();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'tambah') {
        $res = $tagihanModel->tambah($uid, (string)($_POST['nama'] ?? ''), parse_nominal($_POST['jumlah'] ?? 0), (string)($_POST['tanggal_jatuh_tempo'] ?? ''), isset($_POST['berulang']), true);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']); $tagihanModel->cekJatuhTempo($uid); redirect('tagihan.php');
    }
    if ($action === 'ubah') {
        $res = $tagihanModel->ubah((string)($_POST['id'] ?? ''), $uid, (string)($_POST['nama'] ?? ''), parse_nominal($_POST['jumlah'] ?? 0), (string)($_POST['tanggal_jatuh_tempo'] ?? ''), isset($_POST['berulang']), isset($_POST['aktif']));
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tagihan.php');
    }
    if ($action === 'lunas') {
        $id = (string)($_POST['id'] ?? '');
        $res = $tagihanModel->tandaiLunas($id, $uid);
        if (is_ajax_request()) {
            $updated = null;
            foreach ($tagihanModel->getSemua($uid) as $row) { if ($row['id'] === $id) { $updated = $row; break; } }
            $todayObj = new DateTimeImmutable(date('Y-m-d'));
            $meta = null;
            if ($updated) {
                $dueObj = new DateTimeImmutable($updated['tanggal_jatuh_tempo']);
                $diff = (int)$todayObj->diff($dueObj)->format('%r%a');
                if ((int)$updated['aktif'] === 0) $meta = ['cls' => 'neutral', 'text' => 'Selesai'];
                elseif ($diff < 0) $meta = ['cls' => 'danger', 'text' => 'Terlambat ' . abs($diff) . ' hari'];
                elseif ($diff <= 3) $meta = ['cls' => 'warn', 'text' => $diff === 0 ? 'Hari ini' : $diff . ' hari lagi'];
                else $meta = ['cls' => 'safe', 'text' => $diff . ' hari lagi'];
                $updated['tgl_label'] = format_tanggal_id($updated['tanggal_jatuh_tempo']);
            }
            json_response(['ok' => $res['ok'], 'message' => $res['message'], 'item' => $updated, 'meta' => $meta], $res['ok'] ? 200 : 404);
        }
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tagihan.php');
    }
    if ($action === 'hapus') {
        $res = $tagihanModel->hapus((string)($_POST['id'] ?? ''), $uid);
        if (is_ajax_request()) json_response($res, $res['ok'] ? 200 : 404);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('tagihan.php');
    }
}

$tagihanModel->cekJatuhTempo($uid);
$allTagihan = $tagihanModel->getSemua($uid);
$tab = (string)($_GET['tab'] ?? 'aktif') === 'riwayat' ? 'riwayat' : 'aktif';
$listAktif = array_values(array_filter($allTagihan, fn($r) => (int)$r['aktif'] === 1));
$listRiwayat = array_values(array_filter($allTagihan, fn($r) => (int)$r['aktif'] === 0));
$shownList = $tab === 'riwayat' ? $listRiwayat : $listAktif;
$todayObj = new DateTimeImmutable(date('Y-m-d'));

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-tagihan]');
        if (!btn) return;
        e.preventDefault();
        const tg = JSON.parse(btn.getAttribute('data-edit-tagihan'));
        document.getElementById('edit_tg_id').value = tg.id;
        document.getElementById('edit_tg_nama').value = tg.nama;
        document.getElementById('edit_tg_jml').value = String(Math.round(Number(tg.jumlah)));
        document.getElementById('edit_tg_tgl').value = tg.tanggal_jatuh_tempo;
        document.getElementById('edit_tg_berulang').checked = Number(tg.berulang) === 1;
        document.getElementById('edit_tg_aktif').checked = Number(tg.aktif) === 1;
        window.finaraOpenModal('editTagihanModal', btn);
    });
    window.finaraAfterAjax = (mode, data, form) => {
        if (mode === 'lunas-tagihan' && data.item && data.meta) {
            const row = form.closest('[data-row-item]'); if (!row) return;
            if (Number(data.item.aktif) === 0) {
                row.classList.add('is-leaving');
                setTimeout(() => { row.remove(); const empty = document.getElementById('tgEmptyBox'); if (empty && document.querySelectorAll('#pageMainContent [data-row-item]').length === 0) empty.hidden = false; }, 180);
                return;
            }
            const tglCell = row.querySelector('[data-tg-tgl]'), stBadge = row.querySelector('[data-tg-badge]');
            if (tglCell) tglCell.textContent = data.item.tgl_label;
            if (stBadge) { stBadge.className = 'status-tag ' + data.meta.cls; stBadge.textContent = data.meta.text; }
            const editBtn = row.querySelector('[data-edit-tagihan]');
            if (editBtn) editBtn.setAttribute('data-edit-tagihan', JSON.stringify(data.item));
        }
    };
});
</script>
HTML;

$pageTitle = 'Tagihan';
$currentNav = 'tagihan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <div class="toolbar-head">
        <div class="tab-pills" role="navigation" aria-label="Status tagihan">
            <a href="<?= e(url('tagihan.php')) ?>" class="tab-pill <?= $tab === 'aktif' ? 'active' : '' ?>" data-live-nav>Belum dibayar (<?= count($listAktif) ?>)</a>
            <a href="<?= e(url('tagihan.php?tab=riwayat')) ?>" class="tab-pill <?= $tab === 'riwayat' ? 'active' : '' ?>" data-live-nav>Riwayat / Nonaktif (<?= count($listRiwayat) ?>)</a>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="addTagihanModal"><?= finara_icon('plus', 16) ?><span>Tambah tagihan</span></button>
    </div>

    <section class="panel panel-flush" aria-label="Daftar tagihan">
        <div class="empty-state" id="tgEmptyBox" <?= empty($shownList) ? '' : 'hidden' ?>>
            <p><?= $tab === 'riwayat' ? 'Belum ada tagihan selesai atau nonaktif.' : 'Belum ada pengingat tagihan aktif.' ?></p>
            <?php if ($tab === 'aktif'): ?><button type="button" class="btn btn-primary btn-sm" data-open-modal="addTagihanModal">Tambah tagihan</button><?php endif; ?>
        </div>

        <?php if (!empty($shownList)): ?>
            <div class="table-wrap">
                <table class="data-table resp-table">
                    <thead><tr><th>Tagihan</th><th>Jatuh tempo</th><th>Status</th><th class="text-right">Nominal</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($shownList as $tg): ?>
                            <?php
                            $dueObj = new DateTimeImmutable($tg['tanggal_jatuh_tempo']);
                            $diff = (int)$todayObj->diff($dueObj)->format('%r%a');
                            if ((int)$tg['aktif'] === 0) { $stCls = 'neutral'; $sTxt = 'Nonaktif'; }
                            elseif ($diff < 0) { $stCls = 'danger'; $sTxt = 'Terlambat ' . abs($diff) . ' hari'; }
                            elseif ($diff <= 3) { $stCls = 'warn'; $sTxt = $diff === 0 ? 'Hari ini' : $diff . ' hari lagi'; }
                            else { $stCls = 'safe'; $sTxt = $diff . ' hari lagi'; }
                            $tgPayload = json_encode(['id' => $tg['id'], 'nama' => $tg['nama'], 'jumlah' => (float)$tg['jumlah'], 'tanggal_jatuh_tempo' => $tg['tanggal_jatuh_tempo'], 'berulang' => (int)$tg['berulang'], 'aktif' => (int)$tg['aktif']], JSON_UNESCAPED_UNICODE);
                            ?>
                            <tr data-row-item>
                                <td class="cell-primary"><div class="fw-500"><?= e($tg['nama']) ?></div><div class="caption"><?= (int)$tg['berulang'] === 1 ? 'Berulang bulanan' : 'Sekali bayar' ?></div></td>
                                <td data-label="Jatuh tempo" data-tg-tgl class="tabular text-secondary"><?= e(format_tanggal_id($tg['tanggal_jatuh_tempo'])) ?></td>
                                <td data-label="Status"><span class="status-tag <?= $stCls ?>" data-tg-badge><?= e($sTxt) ?></span></td>
                                <td data-label="Nominal" class="text-right amount-text"><?= e(rupiah((float)$tg['jumlah'])) ?></td>
                                <td class="cell-actions text-right">
                                    <div class="actions-inline">
                                        <?php if ((int)$tg['aktif'] === 1): ?>
                                            <form method="post" data-ajax="lunas-tagihan" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="lunas"><input type="hidden" name="id" value="<?= e($tg['id']) ?>"><button type="submit" class="btn btn-secondary btn-sm">Tandai lunas</button></form>
                                        <?php endif; ?>
                                        <button type="button" class="btn-action-ico" title="Ubah" aria-label="Ubah tagihan <?= e($tg['nama']) ?>" data-edit-tagihan="<?= e($tgPayload) ?>"><?= finara_icon('edit', 16) ?></button>
                                        <form method="post" data-ajax="remove-row" data-empty-show="#tgEmptyBox" data-confirm="Hapus pengingat tagihan <?= e($tg['nama']) ?>?" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= e($tg['id']) ?>"><button type="submit" class="btn-action-ico danger" title="Hapus" aria-label="Hapus tagihan <?= e($tg['nama']) ?>"><?= finara_icon('trash', 16) ?></button></form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="modal" id="addTagihanModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="addTgTitle" aria-modal="true">
        <div class="modal-header"><h2 id="addTgTitle">Tambah tagihan</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="tambah">
            <div class="form-group"><label for="tg_nama">Nama tagihan</label><input type="text" id="tg_nama" name="nama" maxlength="120" placeholder="Contoh: Internet kos" data-autofocus="1" required></div>
            <div class="form-row-2">
                <div class="form-group"><label for="tg_jml">Nominal (Rp)</label><input type="text" id="tg_jml" name="jumlah" inputmode="numeric" placeholder="110.000" data-rupiah="1" required></div>
                <div class="form-group"><label for="tg_tgl">Jatuh tempo</label><input type="date" id="tg_tgl" name="tanggal_jatuh_tempo" value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" required></div>
            </div>
            <label class="checkbox-row"><input type="checkbox" name="berulang" value="1" checked><span>Berulang tiap bulan</span></label>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="editTagihanModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="editTgTitle" aria-modal="true">
        <div class="modal-header"><h2 id="editTgTitle">Ubah tagihan</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah"><input type="hidden" name="id" id="edit_tg_id">
            <div class="form-group"><label for="edit_tg_nama">Nama tagihan</label><input type="text" name="nama" id="edit_tg_nama" maxlength="120" required></div>
            <div class="form-row-2">
                <div class="form-group"><label for="edit_tg_jml">Nominal (Rp)</label><input type="text" name="jumlah" id="edit_tg_jml" inputmode="numeric" data-rupiah="1" required></div>
                <div class="form-group"><label for="edit_tg_tgl">Jatuh tempo</label><input type="date" name="tanggal_jatuh_tempo" id="edit_tg_tgl" required></div>
            </div>
            <div class="form-row-2">
                <label class="checkbox-row"><input type="checkbox" name="berulang" id="edit_tg_berulang" value="1"><span>Berulang bulanan</span></label>
                <label class="checkbox-row"><input type="checkbox" name="aktif" id="edit_tg_aktif" value="1"><span>Aktif</span></label>
            </div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
