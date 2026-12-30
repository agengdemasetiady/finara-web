<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$profil = $activeUser['profil'];
$katModel = new Kategori();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'tambah') {
        $jenis = (string)($_POST['jenis'] ?? 'PENGELUARAN');
        $res = $katModel->tambah((string)($_POST['nama'] ?? ''), $jenis, 'SEMUA', false, $uid);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('kategori.php?jenis=' . ($jenis === 'PEMASUKAN' ? 'PEMASUKAN' : 'PENGELUARAN'));
    }
    if ($action === 'ubah') {
        $jenis = (string)($_POST['jenis'] ?? 'PENGELUARAN');
        $res = $katModel->ubah((string)($_POST['id'] ?? ''), (string)($_POST['nama'] ?? ''), $jenis, 'SEMUA', false, $uid);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('kategori.php?jenis=' . ($jenis === 'PEMASUKAN' ? 'PEMASUKAN' : 'PENGELUARAN'));
    }
    if ($action === 'hapus') {
        $res = $katModel->hapus((string)($_POST['id'] ?? ''), false, $uid);
        if (is_ajax_request()) json_response($res, $res['ok'] ? 200 : 422);
        set_flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('kategori.php');
    }
}

$activeJenis = (string)($_GET['jenis'] ?? 'PENGELUARAN') === 'PEMASUKAN' ? 'PEMASUKAN' : 'PENGELUARAN';
$allPribadi = $katModel->getMilikPengguna($uid);
$allBawaan = $katModel->getBawaanUntukProfil($profil);

$pribadi = array_values(array_filter($allPribadi, fn($k) => $k['jenis'] === $activeJenis));
$bawaan = array_values(array_filter($allBawaan, fn($k) => $k['jenis'] === $activeJenis));

$countOut = count(array_filter($allPribadi, fn($k) => $k['jenis'] === 'PENGELUARAN')) + count(array_filter($allBawaan, fn($k) => $k['jenis'] === 'PENGELUARAN'));
$countIn = count(array_filter($allPribadi, fn($k) => $k['jenis'] === 'PEMASUKAN')) + count(array_filter($allBawaan, fn($k) => $k['jenis'] === 'PEMASUKAN'));

// Read-only usage stats per category for this user (count & total nominal)
$dbKat = Database::getConnection();
$stUsage = $dbKat->prepare(
    'SELECT id_kategori, COUNT(*) AS jml_tx, COALESCE(SUM(jumlah), 0) AS total_nom
     FROM transaksi
     WHERE id_pengguna = :uid AND jenis = :jenis
     GROUP BY id_kategori'
);
$stUsage->execute([':uid' => $uid, ':jenis' => $activeJenis]);
$usageMap = [];
foreach ($stUsage->fetchAll() as $uRow) {
    $usageMap[$uRow['id_kategori']] = [
        'count' => (int)$uRow['jml_tx'],
        'total' => (float)$uRow['total_nom'],
    ];
}

$totalAktifDipakai = 0;
foreach (array_merge($pribadi, $bawaan) as $catRow) {
    if (!empty($usageMap[$catRow['id']]['count'])) {
        $totalAktifDipakai++;
    }
}
$totalTabKat = count($pribadi) + count($bawaan);

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-kat]');
        if (!btn) return;
        e.preventDefault();
        const k = JSON.parse(btn.getAttribute('data-edit-kat'));
        document.getElementById('edit_kat_id').value = k.id;
        document.getElementById('edit_kat_nama').value = k.nama;
        document.getElementById('edit_kat_jenis').value = k.jenis;
        window.finaraOpenModal('editKatModal', btn);
    });
});
</script>
HTML;

$pageTitle = 'Kategori';
$currentNav = 'kategori';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-stack">
    <div class="toolbar-head">
        <div class="tab-pills" role="navigation" aria-label="Jenis kategori">
            <a href="<?= e(url('kategori.php?jenis=PENGELUARAN')) ?>" class="tab-pill <?= $activeJenis === 'PENGELUARAN' ? 'active' : '' ?>" data-live-nav>Pengeluaran (<?= $countOut ?>)</a>
            <a href="<?= e(url('kategori.php?jenis=PEMASUKAN')) ?>" class="tab-pill <?= $activeJenis === 'PEMASUKAN' ? 'active' : '' ?>" data-live-nav>Pemasukan (<?= $countIn ?>)</a>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="addKatModal">
            <?= finara_icon('plus', 16) ?>
            <span>Tambah kategori</span>
        </button>
    </div>

    <section class="summary-strip cols-2" aria-label="Ringkasan kategori">
        <div class="summary-cell">
            <span class="summary-label">Kategori <?= $activeJenis === 'PEMASUKAN' ? 'pemasukan' : 'pengeluaran' ?></span>
            <div class="summary-val tabular"><?= $totalTabKat ?> kategori</div>
            <span class="summary-note"><?= count($pribadi) ?> pribadi · <?= count($bawaan) ?> bawaan</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Aktif digunakan</span>
            <div class="summary-val tabular"><?= $totalAktifDipakai ?> dari <?= $totalTabKat ?></div>
            <span class="summary-note">Memiliki riwayat transaksi</span>
        </div>
    </section>

    <!-- Kategori Pribadi -->
    <section class="panel panel-flush" aria-label="Kategori pribadi">
        <div class="cat-section-head">
            <h2 class="section-title">Kategori pribadi</h2>
            <span class="caption"><?= count($pribadi) ?> item</span>
        </div>
        <div class="empty-state" id="katEmptyBox" <?= empty($pribadi) ? '' : 'hidden' ?>>
            <p>Belum ada kategori pribadi untuk <?= $activeJenis === 'PEMASUKAN' ? 'pemasukan' : 'pengeluaran' ?>.</p>
            <button type="button" class="btn btn-secondary btn-sm" data-open-modal="addKatModal">Tambah kategori</button>
        </div>
        <?php if (!empty($pribadi)): ?>
            <div class="cat-grid">
                <?php foreach ($pribadi as $k): ?>
                    <?php
                    $kp = json_encode(['id' => $k['id'], 'nama' => $k['nama'], 'jenis' => $k['jenis']], JSON_UNESCAPED_UNICODE);
                    $u = $usageMap[$k['id']] ?? ['count' => 0, 'total' => 0.0];
                    $uText = $u['count'] > 0 ? $u['count'] . ' transaksi · ' . rupiah($u['total']) : 'Belum dipakai';
                    ?>
                    <div class="cat-cell" data-row-item>
                        <span class="cat-ico <?= $activeJenis === 'PEMASUKAN' ? 'is-in' : 'is-out' ?>" aria-hidden="true">
                            <?= finara_icon($activeJenis === 'PEMASUKAN' ? 'trending_up' : 'kategori', 16) ?>
                        </span>
                        <div class="cat-main">
                            <div class="cat-name"><?= e($k['nama']) ?></div>
                            <div class="cat-meta tabular"><?= e($uText) ?></div>
                        </div>
                        <div class="actions-inline">
                            <button type="button" class="btn-action-ico" title="Ubah" aria-label="Ubah kategori <?= e($k['nama']) ?>" data-edit-kat="<?= e($kp) ?>">
                                <?= finara_icon('edit', 16) ?>
                            </button>
                            <form method="post" data-ajax="remove-row" data-empty-show="#katEmptyBox" data-confirm="Hapus kategori <?= e($k['nama']) ?>?" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= e($k['id']) ?>">
                                <button type="submit" class="btn-action-ico danger" title="Hapus" aria-label="Hapus kategori <?= e($k['nama']) ?>">
                                    <?= finara_icon('trash', 16) ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Kategori Bawaan -->
    <section class="panel panel-flush" aria-label="Kategori bawaan">
        <div class="cat-section-head">
            <h2 class="section-title">Kategori bawaan</h2>
            <span class="caption">Otomatis sesuai profil · tidak dapat diubah</span>
        </div>
        <div class="cat-grid">
            <?php foreach ($bawaan as $kb): ?>
                <?php
                $u = $usageMap[$kb['id']] ?? ['count' => 0, 'total' => 0.0];
                $uText = $u['count'] > 0 ? $u['count'] . ' transaksi · ' . rupiah($u['total']) : 'Belum dipakai';
                ?>
                <div class="cat-cell">
                    <span class="cat-ico <?= $activeJenis === 'PEMASUKAN' ? 'is-in' : 'is-neutral' ?>" aria-hidden="true">
                        <?= finara_icon($activeJenis === 'PEMASUKAN' ? 'trending_up' : 'kategori', 16) ?>
                    </span>
                    <div class="cat-main">
                        <div class="cat-name"><?= e($kb['nama']) ?></div>
                        <div class="cat-meta tabular"><?= e($uText) ?></div>
                    </div>
                    <span class="status-tag neutral"><?= e(label_profil_target($kb['profil_target'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<div class="modal" id="addKatModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="addKatTitle" aria-modal="true">
        <div class="modal-header"><h2 id="addKatTitle">Tambah kategori</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="tambah">
            <div class="form-group"><label for="kat_nama">Nama kategori</label><input type="text" id="kat_nama" name="nama" maxlength="80" placeholder="Contoh: Kopi" data-autofocus="1" required></div>
            <div class="form-group"><label for="kat_jenis">Jenis</label><select id="kat_jenis" name="jenis" required><option value="PENGELUARAN" <?= $activeJenis === 'PENGELUARAN' ? 'selected' : '' ?>>Pengeluaran</option><option value="PEMASUKAN" <?= $activeJenis === 'PEMASUKAN' ? 'selected' : '' ?>>Pemasukan</option></select></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<div class="modal" id="editKatModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="dialog" aria-labelledby="editKatTitle" aria-modal="true">
        <div class="modal-header"><h2 id="editKatTitle">Ubah kategori</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <form method="post" class="form-stack" data-preserve-scroll="1" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah"><input type="hidden" name="id" id="edit_kat_id">
            <div class="form-group"><label for="edit_kat_nama">Nama kategori</label><input type="text" name="nama" id="edit_kat_nama" maxlength="80" required></div>
            <div class="form-group"><label for="edit_kat_jenis">Jenis</label><select name="jenis" id="edit_kat_jenis" required><option value="PENGELUARAN">Pengeluaran</option><option value="PEMASUKAN">Pemasukan</option></select></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
