<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

$activeUser = require_admin();
$adminModel = new Admin();
$katModel = new Kategori();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'tambah') { $res = $katModel->tambah((string)($_POST['nama'] ?? ''), (string)($_POST['jenis'] ?? ''), (string)($_POST['profil_target'] ?? 'SEMUA'), true, null); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('admin/kategori.php'); }
    if ($action === 'ubah') { $res = $katModel->ubah((string)($_POST['id'] ?? ''), (string)($_POST['nama'] ?? ''), (string)($_POST['jenis'] ?? ''), (string)($_POST['profil_target'] ?? 'SEMUA'), true, null); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('admin/kategori.php'); }
    if ($action === 'hapus') { $res = $katModel->hapus((string)($_POST['id'] ?? ''), true, null); if (is_ajax_request()) json_response($res, $res['ok'] ? 200 : 422); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('admin/kategori.php'); }
}

$filterProfil = (string)($_GET['profil'] ?? '');
$filterJenis = (string)($_GET['jenis'] ?? '');
$list = $adminModel->kelolaKategoriBawaan($filterProfil, $filterJenis);

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-admin-kat]'); if (!btn) return; e.preventDefault();
        const k = JSON.parse(btn.getAttribute('data-edit-admin-kat'));
        document.getElementById('edit_ak_id').value = k.id;
        document.getElementById('edit_ak_nama').value = k.nama;
        document.getElementById('edit_ak_jenis').value = k.jenis;
        document.getElementById('edit_ak_profil').value = k.profil_target;
        window.finaraOpenModal('editAdminKatModal', btn);
    });
});
</script>
HTML;

$pageTitle = 'Kategori bawaan';
$currentNav = 'admin_kategori';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-stack">
    <div class="toolbar-head">
        <span class="caption"><?= count($list) ?> kategori bawaan</span>
        <button type="button" class="btn btn-primary" data-open-modal="addAdminKatModal"><?= finara_icon('plus', 16) ?><span>Tambah kategori</span></button>
    </div>

    <form method="get" action="<?= e(url('admin/kategori.php')) ?>" class="filter-row-2" data-live-form>
        <div class="form-group"><label for="fp">Profil target</label><select id="fp" name="profil"><option value="">Semua profil</option><?php foreach (PROFIL_TARGET_OPTIONS as $kode => $lbl): ?><option value="<?= e($kode) ?>" <?= $filterProfil === $kode ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label for="fj">Jenis</label><select id="fj" name="jenis"><option value="">Semua jenis</option><option value="PEMASUKAN" <?= $filterJenis === 'PEMASUKAN' ? 'selected' : '' ?>>Pemasukan</option><option value="PENGELUARAN" <?= $filterJenis === 'PENGELUARAN' ? 'selected' : '' ?>>Pengeluaran</option></select></div>
        <div class="filter-actions"><a href="<?= e(url('admin/kategori.php')) ?>" class="btn btn-secondary" data-live-nav>Reset</a></div>
    </form>

    <section class="panel panel-flush" aria-label="Daftar kategori bawaan">
        <div class="empty-state" id="adminKatEmpty" <?= empty($list) ? '' : 'hidden' ?>><p>Tidak ada kategori bawaan sesuai filter.</p></div>
        <?php if (!empty($list)): ?>
            <div class="table-wrap">
                <table class="data-table resp-table">
                    <thead><tr><th>Nama kategori</th><th>Jenis</th><th>Profil target</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($list as $k): ?>
                            <?php $kp = json_encode(['id' => $k['id'], 'nama' => $k['nama'], 'jenis' => $k['jenis'], 'profil_target' => $k['profil_target']], JSON_UNESCAPED_UNICODE); ?>
                            <tr data-row-item>
                                <td class="cell-primary fw-500"><?= e($k['nama']) ?></td>
                                <td data-label="Jenis"><span class="status-tag <?= $k['jenis'] === 'PEMASUKAN' ? 'safe' : 'danger' ?>"><?= $k['jenis'] === 'PEMASUKAN' ? 'Pemasukan' : 'Pengeluaran' ?></span></td>
                                <td data-label="Profil"><span class="status-tag neutral"><?= e(label_profil_target($k['profil_target'])) ?></span></td>
                                <td class="cell-actions text-right" style="width:104px;">
                                    <div class="actions-inline">
                                        <button type="button" class="btn-action-ico" title="Ubah" aria-label="Ubah kategori <?= e($k['nama']) ?>" data-edit-admin-kat="<?= e($kp) ?>"><?= finara_icon('edit', 16) ?></button>
                                        <form method="post" data-ajax="remove-row" data-empty-show="#adminKatEmpty" data-confirm="Hapus kategori bawaan <?= e($k['nama']) ?>?" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= e($k['id']) ?>"><button type="submit" class="btn-action-ico danger" title="Hapus" aria-label="Hapus kategori <?= e($k['nama']) ?>"><?= finara_icon('trash', 16) ?></button></form>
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

<div class="modal" id="addAdminKatModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="addAkTitle" aria-modal="true">
        <div class="modal-header"><h2 id="addAkTitle">Tambah kategori bawaan</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="tambah">
            <div class="form-group"><label for="ak_nama">Nama kategori</label><input type="text" id="ak_nama" name="nama" maxlength="80" placeholder="Contoh: Fotokopi" data-autofocus="1" required></div>
            <div class="form-group"><label for="ak_jenis">Jenis</label><select id="ak_jenis" name="jenis" required><option value="PENGELUARAN">Pengeluaran</option><option value="PEMASUKAN">Pemasukan</option></select></div>
            <div class="form-group"><label for="ak_profil">Profil target</label><select id="ak_profil" name="profil_target" required><?php foreach (PROFIL_TARGET_OPTIONS as $kode => $lbl): ?><option value="<?= e($kode) ?>"><?= e($lbl) ?></option><?php endforeach; ?></select></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="editAdminKatModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="editAkTitle" aria-modal="true">
        <div class="modal-header"><h2 id="editAkTitle">Ubah kategori bawaan</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah"><input type="hidden" name="id" id="edit_ak_id">
            <div class="form-group"><label for="edit_ak_nama">Nama kategori</label><input type="text" name="nama" id="edit_ak_nama" maxlength="80" required></div>
            <div class="form-group"><label for="edit_ak_jenis">Jenis</label><select name="jenis" id="edit_ak_jenis" required><option value="PENGELUARAN">Pengeluaran</option><option value="PEMASUKAN">Pemasukan</option></select></div>
            <div class="form-group"><label for="edit_ak_profil">Profil target</label><select name="profil_target" id="edit_ak_profil" required><?php foreach (PROFIL_TARGET_OPTIONS as $kode => $lbl): ?><option value="<?= e($kode) ?>"><?= e($lbl) ?></option><?php endforeach; ?></select></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
