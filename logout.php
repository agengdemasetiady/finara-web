<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
}
Akun::logout();
session_start();
set_flash('info', 'Anda telah keluar dari akun FINARA.');
redirect('login.php');
