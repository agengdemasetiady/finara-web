<?php
declare(strict_types=1);

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Silakan masuk terlebih dahulu.');
        redirect('login.php');
    }

    // Sinkronisasi status aktif & profil terbaru dari database (NFR-003 & NFR-004)
    $db = Database::getConnection();
    $stmt = $db->prepare('SELECT id, nama, email, peran, profil, aktif, dibuat_pada FROM akun WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $user['id']]);
    $fresh = $stmt->fetch();

    if (!$fresh || (int)$fresh['aktif'] !== 1) {
        Akun::logout();
        session_start();
        set_flash('danger', 'Akun Anda tidak aktif atau sudah dihapus.');
        redirect('login.php');
    }

    $_SESSION['user'] = [
        'id'          => $fresh['id'],
        'nama'        => $fresh['nama'],
        'email'       => $fresh['email'],
        'peran'       => $fresh['peran'],
        'profil'      => $fresh['profil'],
        'aktif'       => (int)$fresh['aktif'],
        'dibuat_pada' => $fresh['dibuat_pada'],
    ];

    return $_SESSION['user'];
}

function require_user(): array
{
    $user = require_login();
    if ($user['peran'] !== 'PENGGUNA') {
        redirect('admin/index.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['peran'] !== 'ADMIN') {
        set_flash('danger', 'Akses ditolak. Halaman ini khusus Administrator.');
        redirect('dashboard.php');
    }
    return $user;
}
