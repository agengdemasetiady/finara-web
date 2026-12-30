<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
if (current_user()) redirect('dashboard.php');

$error = ''; $nama = ''; $email = ''; $profil = 'MAHASISWA_KOS';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $nama = trim((string)($_POST['nama'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $sandi = (string)($_POST['kata_sandi'] ?? '');
    $konf = (string)($_POST['konfirmasi_sandi'] ?? '');
    $profil = (string)($_POST['profil'] ?? '');
    $pengguna = new Pengguna();
    $res = $pengguna->registrasi($nama, $email, $sandi, $konf, $profil);
    if ($res['ok']) {
        $pengguna->login($email, $sandi);
        set_flash('success', 'Pendaftaran berhasil. Kategori bawaan untuk profil ' . label_profil($profil) . ' sudah siap digunakan.');
        redirect('dashboard.php');
    }
    $error = $res['message'];
}

$authTitle = 'Daftar';
$authBenefit = 'Pilih profil untuk langsung mendapatkan kategori bawaan dan ringkasan yang relevan.';
$authWide = true;
require_once __DIR__ . '/includes/auth_head.php';
?>

<h1 class="auth-title">Daftar akun</h1>
<p class="auth-subtitle">Buat akun baru untuk mulai mencatat arus kas bulanan.</p>
<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><span class="alert-inner"><span><?= e($error) ?></span></span></div><?php endif; ?>

<form method="post" class="form-stack" data-loading-text="Mendaftar...">
    <?= csrf_field() ?>
    <div class="form-row-2">
        <div class="form-group"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($nama) ?>" placeholder="Raka Pratama" required autocomplete="name"></div>
        <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required autocomplete="email"></div>
    </div>
    <div class="form-row-2">
        <div class="form-group">
            <label for="kata_sandi">Kata sandi</label>
            <div class="input-icon-wrap"><input type="password" id="kata_sandi" name="kata_sandi" class="has-trailing" placeholder="Minimal 6 karakter" required minlength="6" autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle-password="kata_sandi" aria-label="Lihat kata sandi" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div>
            <span class="field-hint">Minimal 6 karakter.</span>
        </div>
        <div class="form-group">
            <label for="konfirmasi_sandi">Konfirmasi kata sandi</label>
            <div class="input-icon-wrap"><input type="password" id="konfirmasi_sandi" name="konfirmasi_sandi" class="has-trailing" placeholder="Ulangi kata sandi" required minlength="6" autocomplete="new-password"><button type="button" class="pw-toggle" data-toggle-password="konfirmasi_sandi" aria-label="Lihat konfirmasi kata sandi" aria-pressed="false"><span class="pw-eye-open"><?= finara_icon('eye', 16) ?></span><span class="pw-eye-off" hidden><?= finara_icon('eye_off', 16) ?></span></button></div>
        </div>
    </div>
    <div class="form-group">
        <label>Profil pengguna</label>
        <div class="profil-radio-list">
            <label class="profil-radio-item"><input type="radio" name="profil" value="PELAJAR_REMAJA" <?= $profil === 'PELAJAR_REMAJA' ? 'checked' : '' ?>><div><strong>Pelajar</strong><span>Atur uang saku, jajan harian, dan target tabungan.</span></div></label>
            <label class="profil-radio-item"><input type="radio" name="profil" value="MAHASISWA_KOS" <?= $profil === 'MAHASISWA_KOS' ? 'checked' : '' ?>><div><strong>Mahasiswa / Anak Kos</strong><span>Kelola kiriman bulanan, sewa kos, makan, dan kebutuhan kuliah.</span></div></label>
            <label class="profil-radio-item"><input type="radio" name="profil" value="UMKM" <?= $profil === 'UMKM' ? 'checked' : '' ?>><div><strong>UMKM</strong><span>Catat penjualan, biaya operasional, dan laba sederhana bulanan.</span></div></label>
        </div>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Daftar</button>
</form>

<p class="small text-secondary text-center mt-24 mb-0">Sudah punya akun? <a href="<?= e(url('login.php')) ?>" class="fw-600">Masuk</a></p>
<?php require_once __DIR__ . '/includes/auth_foot.php'; ?>
