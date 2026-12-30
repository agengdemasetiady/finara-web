<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
if (current_user()) redirect(current_user()['peran'] === 'ADMIN' ? 'admin/index.php' : 'dashboard.php');

$error = ''; $emailVal = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $emailVal = trim((string)($_POST['email'] ?? ''));
    $sandi = (string)($_POST['kata_sandi'] ?? '');
    $pengguna = new Pengguna();
    $res = $pengguna->login($emailVal, $sandi);
    if ($res['ok']) {
        if ($res['user']['peran'] === 'ADMIN') redirect('admin/index.php');
        (new PengingatTagihan())->cekJatuhTempo($res['user']['id']);
        redirect('dashboard.php');
    }
    $error = $res['message'];
}

$db = Database::getConnection();
$hasAccounts = (int)$db->query('SELECT COUNT(*) FROM akun')->fetchColumn() > 0;
$flashes = get_flashes();

$authTitle = 'Masuk';
$authBenefit = 'Pantau sisa dana, batas anggaran bulanan, dan tagihan terdekat dalam satu layar.';
require_once __DIR__ . '/includes/auth_head.php';
?>

<h1 class="auth-title">Masuk</h1>
<p class="auth-subtitle">Gunakan email dan kata sandi akun FINARA Anda.</p>

<?php foreach ($flashes as $fl): ?><div class="alert alert-<?= e($fl['type']) ?>" role="alert"><span class="alert-inner"><span><?= e($fl['message']) ?></span></span></div><?php endforeach; ?>
<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><span class="alert-inner"><span><?= e($error) ?></span></span></div><?php endif; ?>
<?php if (!$hasAccounts): ?><div class="alert alert-info"><span class="alert-inner"><span>Belum ada akun di database. <a href="<?= e(url('setup.php')) ?>"><strong>Buka setup.php</strong></a> untuk membuat akun demo.</span></span></div><?php endif; ?>

<form method="post" class="form-stack" data-loading-text="Memproses...">
    <?= csrf_field() ?>
    <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($emailVal) ?>" placeholder="nama@email.com" required autocomplete="email"></div>
    <div class="form-group">
        <div class="label-row"><label for="kata_sandi">Kata sandi</label><a href="<?= e(url('forgot_password.php')) ?>" class="small fw-500">Lupa kata sandi?</a></div>
        <div class="input-icon-wrap">
            <input type="password" id="kata_sandi" name="kata_sandi" class="has-trailing" placeholder="Masukkan kata sandi" required autocomplete="current-password">
            <button type="button" class="pw-toggle" data-toggle-password="kata_sandi" aria-label="Lihat kata sandi" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button>
        </div>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
</form>

<?php if (APP_ENV === 'development' && $hasAccounts): ?>
    <details class="demo-details">
        <summary>Isi cepat akun demo lokal</summary>
        <div class="demo-chip-row">
            <button type="button" class="demo-chip" data-demo-email="mahasiswa@finara.local" data-demo-pass="Finara123!">Mahasiswa</button>
            <button type="button" class="demo-chip" data-demo-email="pelajar@finara.local" data-demo-pass="Finara123!">Pelajar</button>
            <button type="button" class="demo-chip" data-demo-email="umkm@finara.local" data-demo-pass="Finara123!">UMKM</button>
            <button type="button" class="demo-chip" data-demo-email="admin@finara.local" data-demo-pass="Admin123!">Admin</button>
        </div>
    </details>
<?php endif; ?>

<p class="small text-secondary text-center mt-24 mb-0">Belum punya akun? <a href="<?= e(url('register.php')) ?>" class="fw-600">Daftar</a></p>
<?php require_once __DIR__ . '/includes/auth_foot.php'; ?>
