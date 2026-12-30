<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$notifModel = new Notifikasi();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'baca') {
        $notifModel->tandaiDibaca((string)($_POST['id'] ?? ''), $uid);
        if (is_ajax_request()) json_response(['ok' => true, 'message' => 'Notifikasi ditandai dibaca.', 'unread' => $notifModel->hitungBelumDibaca($uid)]);
        set_flash('success', 'Notifikasi ditandai dibaca.'); redirect('notifikasi.php');
    }
    if ($action === 'baca_semua') {
        $jumlah = $notifModel->tandaiSemuaDibaca($uid);
        if (is_ajax_request()) json_response(['ok' => true, 'message' => $jumlah . ' notifikasi ditandai dibaca.', 'unread' => 0]);
        set_flash('success', $jumlah . ' notifikasi ditandai dibaca.'); redirect('notifikasi.php');
    }
    if ($action === 'hapus') {
        $notifModel->hapus((string)($_POST['id'] ?? ''), $uid);
        if (is_ajax_request()) json_response(['ok' => true, 'message' => 'Notifikasi dihapus.', 'unread' => $notifModel->hitungBelumDibaca($uid)]);
        set_flash('success', 'Notifikasi dihapus.'); redirect('notifikasi.php');
    }
}

$filter = (string)($_GET['filter'] ?? 'semua') === 'belum' ? 'belum' : 'semua';
$allNotifs = $notifModel->tampilkan($uid, 100, false);
$list = $filter === 'belum' ? array_values(array_filter($allNotifs, fn($n) => (int)$n['sudah_dibaca'] === 0)) : $allNotifs;
$belum = $notifModel->hitungBelumDibaca($uid);
$groupedNotifs = [];
foreach ($list as $n) { $ts = strtotime($n['dibuat_pada']); $groupedNotifs[$ts ? date('Y-m-d', $ts) : date('Y-m-d')][] = $n; }

$inlineScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
    const syncNotifUI = (unreadCount) => {
        const readAllForm = document.getElementById('notifReadAllForm'); if (readAllForm) readAllForm.hidden = unreadCount <= 0;
        const rows = document.querySelectorAll('#notifFeed [data-row-item]:not(.is-leaving)');
        const emptyBox = document.getElementById('notifEmptyBox'); if (emptyBox) emptyBox.hidden = rows.length > 0;
    };
    window.finaraAfterAjax = (mode, data, form) => {
        if (mode === 'notif-read') {
            const row = form.closest('[data-row-item]'); if (row) row.classList.remove('unread'); form.remove();
            if (document.body.getAttribute('data-notif-filter') === 'belum' && row) {
                const grp = row.closest('.date-group'); row.classList.add('is-leaving');
                setTimeout(() => { row.remove(); if (grp && !grp.querySelector('[data-row-item]')) grp.remove(); syncNotifUI(data.unread || 0); }, 180);
            } else syncNotifUI(data.unread || 0);
        } else if (mode === 'notif-read-all') {
            document.querySelectorAll('#notifFeed .notif-row').forEach((row) => { row.classList.remove('unread'); const f = row.querySelector('form[data-ajax="notif-read"]'); if (f) f.remove(); });
            if (document.body.getAttribute('data-notif-filter') === 'belum') document.querySelectorAll('#notifFeed .date-group').forEach((g) => g.remove());
            syncNotifUI(0);
        } else if (mode === 'remove-row') setTimeout(() => syncNotifUI(data.unread || 0), 200);
    };
});
</script>
HTML;

$pageTitle = 'Notifikasi';
$currentNav = 'notifikasi';
require_once __DIR__ . '/includes/header.php';
?>
<script>document.body.setAttribute('data-notif-filter', '<?= e($filter) ?>');</script>

<div class="page-stack">
    <div class="toolbar-head">
        <div class="tab-pills" role="navigation" aria-label="Filter notifikasi">
            <a href="<?= e(url('notifikasi.php')) ?>" class="tab-pill <?= $filter === 'semua' ? 'active' : '' ?>" data-live-nav>Semua</a>
            <a href="<?= e(url('notifikasi.php?filter=belum')) ?>" class="tab-pill <?= $filter === 'belum' ? 'active' : '' ?>" data-live-nav>Belum dibaca (<?= $belum ?>)</a>
        </div>
        <form method="post" data-ajax="notif-read-all" id="notifReadAllForm" <?= $belum > 0 ? '' : 'hidden' ?>>
            <?= csrf_field() ?><input type="hidden" name="action" value="baca_semua">
            <button type="submit" class="btn btn-secondary btn-sm">Tandai semua dibaca</button>
        </form>
    </div>

    <section class="panel panel-flush" id="notifFeed" aria-label="Daftar notifikasi">
        <div class="empty-state" id="notifEmptyBox" <?= empty($list) ? '' : 'hidden' ?>><p><?= $filter === 'belum' ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi.' ?></p></div>
        <?php if (!empty($groupedNotifs)): ?>
            <?php foreach ($groupedNotifs as $dayKey => $items): ?>
                <div class="date-group">
                    <div class="date-group-header"><span><?= e(format_hari_grup($dayKey)) ?></span></div>
                    <?php foreach ($items as $n): ?>
                        <?php
                        $isUnread = (int)$n['sudah_dibaca'] === 0;
                        $jenis = (string)$n['jenis'];
                        $labelJenis = $jenis === 'PERINGATAN_ANGGARAN' ? 'Anggaran' : ($jenis === 'PENGINGAT_TAGIHAN' ? 'Tagihan' : 'Info');
                        $dotCls = $jenis === 'PERINGATAN_ANGGARAN' ? 'warn' : '';
                        $ts = strtotime($n['dibuat_pada']); $jam = $ts ? date('H:i', $ts) : '';
                        ?>
                        <div class="notif-row <?= $isUnread ? 'unread ' . $dotCls : '' ?>" data-row-item>
                            <span class="notif-dot" aria-hidden="true"></span>
                            <div class="notif-body">
                                <p class="notif-msg"><?= e($n['pesan']) ?></p>
                                <div class="notif-meta tabular"><?= e($labelJenis) ?><?= $jam ? ' · ' . e($jam) : '' ?></div>
                            </div>
                            <div class="actions-inline">
                                <?php if ($isUnread): ?>
                                    <form method="post" data-ajax="notif-read" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="baca"><input type="hidden" name="id" value="<?= e($n['id']) ?>"><button type="submit" class="btn-action-ico" title="Tandai dibaca" aria-label="Tandai notifikasi dibaca"><?= finara_icon('check', 16) ?></button></form>
                                <?php endif; ?>
                                <form method="post" data-ajax="remove-row" data-empty-show="#notifEmptyBox" data-confirm="Hapus notifikasi ini?" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= e($n['id']) ?>"><button type="submit" class="btn-action-ico danger" title="Hapus" aria-label="Hapus notifikasi"><?= finara_icon('trash', 16) ?></button></form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
