<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

$activeUser = require_admin();
$adminModel = new Admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $targetId = (string)($_POST['id'] ?? '');
    if ($action === 'aktifkan') {
        $res = $adminModel->aktifkanAkun($targetId);
        if (is_ajax_request()) json_response(array_merge($res, ['aktif' => $res['ok'] ? 1 : 0]), $res['ok'] ? 200 : 404);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
    } elseif ($action === 'nonaktifkan') {
        $res = $adminModel->nonaktifkanAkun($targetId);
        if (is_ajax_request()) json_response(array_merge($res, ['aktif' => $res['ok'] ? 0 : 1]), $res['ok'] ? 200 : 404);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
    }
    redirect('admin/pengguna.php');
}

$search = (string)($_GET['q'] ?? '');
$profilFilter = (string)($_GET['profil'] ?? '');
$users = $adminModel->kelolaAkunPengguna($search, $profilFilter);

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.finaraAfterAjax = (mode, data, form) => {
        if (mode !== 'toggle-user') return;
        const row = form.closest('[data-row-item]');
        if (!row) return;
        const active = Number(data.aktif) === 1;
        const userName = form.getAttribute('data-user-name') || 'pengguna ini';
        const badge = row.querySelector('[data-user-badge]');
        const actionInput = form.querySelector('input[name="action"]');
        const btn = form.querySelector('button[type="submit"]');
        if (badge) {
            badge.className = 'status-tag ' + (active ? 'safe' : 'danger');
            badge.textContent = active ? 'Aktif' : 'Nonaktif';
        }
        if (actionInput) {
            actionInput.value = active ? 'nonaktifkan' : 'aktifkan';
        }
        form.setAttribute('data-confirm', active ? 'Nonaktifkan akun ' + userName + '?' : 'Aktifkan kembali akun ' + userName + '?');
        form.setAttribute('data-confirm-ok', active ? 'Nonaktifkan' : 'Aktifkan');
        if (btn) {
            btn.className = 'btn btn-sm ' + (active ? 'btn-danger-outline' : 'btn-primary-outline');
            btn.textContent = active ? 'Nonaktifkan' : 'Aktifkan';
            btn.dataset.origHtml = btn.innerHTML;
        }
    };
});
</script>
HTML;

$pageTitle = 'Pengguna';
$currentNav = 'admin_pengguna';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-stack">
    <form method="get" action="<?= e(url('admin/pengguna.php')) ?>" class="filter-row-admin" data-live-form>
        <div class="form-group">
            <label for="q">Cari</label>
            <div class="input-icon-wrap">
                <span class="input-leading"><?= finara_icon('search', 16) ?></span>
                <input type="search" id="q" name="q" class="has-leading" value="<?= e($search) ?>" placeholder="Nama atau email" data-live-search enterkeyhint="search">
            </div>
        </div>
        <div class="form-group">
            <label for="profil">Profil</label>
            <select id="profil" name="profil">
                <option value="">Semua profil</option>
                <?php foreach (PROFIL_OPTIONS as $kode => $lbl): ?>
                    <option value="<?= e($kode) ?>" <?= $profilFilter === $kode ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <a href="<?= e(url('admin/pengguna.php')) ?>" class="btn btn-secondary" data-live-nav>Reset</a>
        </div>
    </form>

    <section class="panel panel-flush" aria-label="Daftar pengguna">
        <?php if (empty($users)): ?>
            <div class="empty-state">
                <p>Tidak ada pengguna yang cocok dengan filter.</p>
                <a href="<?= e(url('admin/pengguna.php')) ?>" class="btn btn-secondary btn-sm" data-live-nav>Reset filter</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table resp-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Profil</th>
                            <th class="text-right">Transaksi</th>
                            <th>Terdaftar</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <?php $isAct = (int)$u['aktif'] === 1; ?>
                            <tr data-row-item>
                                <td class="cell-primary fw-500"><?= e($u['nama']) ?></td>
                                <td data-label="Email" class="text-secondary"><?= e($u['email']) ?></td>
                                <td data-label="Profil"><span class="status-tag neutral"><?= e(label_profil($u['profil'])) ?></span></td>
                                <td data-label="Transaksi" class="text-right tabular"><?= (int)$u['total_transaksi'] ?></td>
                                <td data-label="Terdaftar" class="tabular text-secondary"><?= e(format_tanggal_id($u['dibuat_pada'])) ?></td>
                                <td data-label="Status">
                                    <span class="status-tag <?= $isAct ? 'safe' : 'danger' ?>" data-user-badge>
                                        <?= $isAct ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="cell-actions text-right">
                                    <form method="post" data-ajax="toggle-user" data-loading-text="Memproses..." data-user-name="<?= e($u['nama']) ?>" data-confirm="<?= $isAct ? 'Nonaktifkan akun ' . e($u['nama']) . '?' : 'Aktifkan kembali akun ' . e($u['nama']) . '?' ?>" data-confirm-ok="<?= $isAct ? 'Nonaktifkan' : 'Aktifkan' ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                        <input type="hidden" name="action" value="<?= $isAct ? 'nonaktifkan' : 'aktifkan' ?>">
                                        <button type="submit" class="btn btn-sm <?= $isAct ? 'btn-danger-outline' : 'btn-primary-outline' ?>">
                                            <?= $isAct ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
