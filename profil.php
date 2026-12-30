<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

$activeUser = require_user();
$uid = $activeUser['id'];
$penggunaModel = new Pengguna();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'ubah_profil') { $res = $penggunaModel->ubahProfil($uid, (string)($_POST['nama'] ?? ''), (string)($_POST['profil'] ?? '')); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('profil.php'); }
    if ($action === 'ubah_sandi') { $res = $penggunaModel->ubahKataSandi($uid, (string)($_POST['sandi_lama'] ?? ''), (string)($_POST['sandi_baru'] ?? ''), (string)($_POST['konfirmasi_sandi'] ?? '')); set_flash($res['ok'] ? 'success' : 'danger', $res['message']); redirect('profil.php'); }
    if ($action === 'hapus_akun') {
        $res = $penggunaModel->hapusAkun($uid, (string)($_POST['kata_sandi_hapus'] ?? ''));
        if ($res['ok']) { session_start(); set_flash('info', 'Akun beserta seluruh data keuangan Anda telah dihapus permanen.'); redirect('index.php'); }
        set_flash('danger', $res['message']); redirect('profil.php');
    }
}

$pageTitle = 'Profil';
$currentNav = 'profil';
require_once __DIR__ . '/includes/header.php';
?>

<div class="profile-column">
    <section class="panel" aria-label="Data diri">
        <div class="section-head"><h2 class="section-title">Data diri</h2></div>
        <form method="post" class="form-stack" data-loading-text="Menyimpan...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah_profil">
            <div class="form-group"><label for="p_email">Email</label><input type="email" id="p_email" value="<?= e($activeUser['email']) ?>" disabled></div>
            <div class="form-group"><label for="p_nama">Nama lengkap</label><input type="text" id="p_nama" name="nama" value="<?= e($activeUser['nama']) ?>" required></div>
            <div class="form-group"><label for="p_profil">Profil penggunaan</label><select id="p_profil" name="profil" required><?php foreach (PROFIL_OPTIONS as $kode => $lbl): ?><option value="<?= e($kode) ?>" <?= $activeUser['profil'] === $kode ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
            <div class="modal-actions"><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
        </form>
    </section>

    <section class="panel" aria-label="Kata sandi">
        <div class="section-head"><h2 class="section-title">Kata sandi</h2></div>
        <form method="post" class="form-stack" data-loading-text="Memperbarui...">
            <?= csrf_field() ?><input type="hidden" name="action" value="ubah_sandi">
            <div class="form-group"><label for="sandi_lama">Kata sandi saat ini</label><div class="input-icon-wrap"><input type="password" id="sandi_lama" name="sandi_lama" class="has-trailing" required autocomplete="current-password"><button type="button" class="pw-toggle" data-toggle-password="sandi_lama" aria-label="Lihat kata sandi saat ini" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div></div>
            <div class="form-group"><label for="sandi_baru">Kata sandi baru</label><div class="input-icon-wrap"><input type="password" id="sandi_baru" name="sandi_baru" class="has-trailing" minlength="6" required autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle-password="sandi_baru" aria-label="Lihat kata sandi baru" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div><span class="field-hint">Minimal 6 karakter.</span></div>
            <div class="form-group"><label for="konfirmasi_sandi">Konfirmasi kata sandi baru</label><div class="input-icon-wrap"><input type="password" id="konfirmasi_sandi" name="konfirmasi_sandi" class="has-trailing" minlength="6" required autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle-password="konfirmasi_sandi" aria-label="Lihat konfirmasi kata sandi" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div></div>
            <div class="modal-actions"><button type="submit" class="btn btn-secondary">Perbarui sandi</button></div>
        </form>
    </section>

    <section class="panel danger-section" aria-label="Hapus akun">
        <div class="danger-row">
            <div><h2 class="section-title text-expense" style="margin-bottom:4px;">Hapus akun</h2><p class="caption mb-0">Menghapus akun dan seluruh data keuangan secara permanen.</p></div>
            <button type="button" class="btn btn-danger-outline" data-open-modal="deleteAccountModal">Hapus akun</button>
        </div>
    </section>
</div>

<div class="modal" id="deleteAccountModal" aria-hidden="true">
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-dialog modal-sm glass-surface" role="alertdialog" aria-labelledby="delAccTitle" aria-modal="true">
        <div class="modal-header"><h2 id="delAccTitle">Konfirmasi hapus akun</h2><button type="button" class="icon-close" data-close-modal aria-label="Tutup"><?= finara_icon('x', 18) ?></button></div>
        <p class="modal-desc">Semua transaksi, anggaran, tabungan, dan tagihan akan dihapus permanen. Masukkan kata sandi untuk melanjutkan.</p>
        <form method="post" class="form-stack" data-loading-text="Menghapus...">
            <?= csrf_field() ?><input type="hidden" name="action" value="hapus_akun">
            <div class="form-group"><label for="kata_sandi_hapus">Kata sandi</label><div class="input-icon-wrap"><input type="password" id="kata_sandi_hapus" name="kata_sandi_hapus" class="has-trailing" placeholder="Masukkan kata sandi" data-autofocus="1" required autocomplete="current-password"><button type="button" class="pw-toggle" data-toggle-password="kata_sandi_hapus" aria-label="Lihat kata sandi" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div></div>
            <div class="modal-actions"><button type="button" class="btn btn-secondary" data-close-modal>Batal</button><button type="submit" class="btn btn-danger">Hapus permanen</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
