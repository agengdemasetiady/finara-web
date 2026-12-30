<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
$message = ''; $error = ''; $devResetLink = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $res = (new Pengguna())->buatTokenResetSandi(trim((string)($_POST['email'] ?? '')));
    if ($res['ok']) {
        $message = $res['message'];
        if (!empty($res['token']) && APP_ENV === 'development') $devResetLink = full_url('reset_password.php?token=' . urlencode($res['token']));
    } else $error = $res['message'];
}

$authTitle = 'Lupa kata sandi';
$authBenefit = 'Buat tautan atur ulang kata sandi sekali pakai yang berlaku selama 60 menit.';
require_once __DIR__ . '/includes/auth_head.php';
?>
<h1 class="auth-title">Lupa kata sandi</h1>
<p class="auth-subtitle">Masukkan email terdaftar untuk membuat tautan reset kata sandi.</p>
<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><span class="alert-inner"><span><?= e($error) ?></span></span></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-success" role="alert"><span class="alert-inner"><span><?= e($message) ?></span></span></div><?php endif; ?>
<?php if ($devResetLink !== ''): ?><div class="alert alert-warning" style="flex-direction:column;align-items:flex-start;gap:6px;"><strong>Tautan reset (mode lokal)</strong><a href="<?= e($devResetLink) ?>" class="small fw-500" style="word-break:break-all;"><?= e($devResetLink) ?></a></div><?php endif; ?>
<form method="post" class="form-stack" data-loading-text="Membuat tautan...">
    <?= csrf_field() ?>
    <div class="form-group"><label for="email">Email terdaftar</label><input type="email" id="email" name="email" placeholder="nama@email.com" required autocomplete="email"></div>
    <button type="submit" class="btn btn-primary btn-block">Buat tautan reset</button>
</form>
<p class="small text-secondary text-center mt-24 mb-0"><a href="<?= e(url('login.php')) ?>" class="fw-500">Kembali ke Masuk</a></p>
<?php require_once __DIR__ . '/includes/auth_foot.php'; ?>
