<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $res = (new Pengguna())->aturUlangKataSandi($token, (string)($_POST['kata_sandi_baru'] ?? ''), (string)($_POST['konfirmasi_sandi'] ?? ''));
    if ($res['ok']) { set_flash('success', $res['message']); redirect('login.php'); }
    $error = $res['message'];
}

$authTitle = 'Atur ulang kata sandi';
$authBenefit = 'Tetapkan kata sandi baru untuk kembali mengakses catatan keuangan Anda.';
require_once __DIR__ . '/includes/auth_head.php';
?>
<h1 class="auth-title">Kata sandi baru</h1>
<p class="auth-subtitle">Buat kata sandi baru untuk akun FINARA Anda.</p>
<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><span class="alert-inner"><span><?= e($error) ?></span></span></div><?php endif; ?>
<?php if ($token === ''): ?>
    <div class="alert alert-warning"><span class="alert-inner"><span>Token reset tidak ditemukan. Ajukan ulang dari <a href="<?= e(url('forgot_password.php')) ?>"><strong>Lupa kata sandi</strong></a>.</span></span></div>
<?php else: ?>
    <form method="post" class="form-stack" data-loading-text="Menyimpan...">
        <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-group"><label for="kata_sandi_baru">Kata sandi baru</label><div class="input-icon-wrap"><input type="password" id="kata_sandi_baru" name="kata_sandi_baru" class="has-trailing" minlength="6" required autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle-password="kata_sandi_baru" aria-label="Lihat kata sandi baru" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div><span class="field-hint">Minimal 6 karakter.</span></div>
        <div class="form-group"><label for="konfirmasi_sandi">Konfirmasi kata sandi baru</label><div class="input-icon-wrap"><input type="password" id="konfirmasi_sandi" name="konfirmasi_sandi" class="has-trailing" minlength="6" required autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle-password="konfirmasi_sandi" aria-label="Lihat konfirmasi kata sandi" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div></div>
        <button type="submit" class="btn btn-primary btn-block">Simpan kata sandi</button>
    </form>
<?php endif; ?>
<p class="small text-secondary text-center mt-24 mb-0"><a href="<?= e(url('login.php')) ?>" class="fw-500">Kembali ke Masuk</a></p>
<?php require_once __DIR__ . '/includes/auth_foot.php'; ?>
