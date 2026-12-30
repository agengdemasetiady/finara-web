<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

// Kredensial database MySQL / MariaDB (sesuaikan dengan XAMPP atau Laragon)
define('DB_HOST', getenv('FINARA_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('FINARA_DB_PORT') ?: '3306');
define('DB_NAME', getenv('FINARA_DB_NAME') ?: 'finara_db');
define('DB_USER', getenv('FINARA_DB_USER') ?: 'root');
define('DB_PASS', getenv('FINARA_DB_PASS') !== false ? getenv('FINARA_DB_PASS') : '');

define('APP_NAME', 'FINARA');
define('APP_FULL_NAME', 'Financial Insight, Notes, Analysis & Reporting Assistant');
define('APP_ENV', 'development');

define('PROFIL_OPTIONS', [
    'PELAJAR_REMAJA' => 'Pelajar / Remaja',
    'MAHASISWA_KOS'  => 'Mahasiswa / Anak Kos',
    'UMKM'           => 'Pelaku UMKM',
]);

define('PROFIL_TARGET_OPTIONS', [
    'PELAJAR_REMAJA' => 'Pelajar / Remaja',
    'MAHASISWA_KOS'  => 'Mahasiswa / Anak Kos',
    'UMKM'           => 'Pelaku UMKM',
    'SEMUA'          => 'Semua Profil',
]);

define('NAMA_BULAN', [
    1  => 'Januari',
    2  => 'Februari',
    3  => 'Maret',
    4  => 'April',
    5  => 'Mei',
    6  => 'Juni',
    7  => 'Juli',
    8  => 'Agustus',
    9  => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
]);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

spl_autoload_register(function (string $className): void {
    $file = __DIR__ . '/../classes/' . $className . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

function app_base_path(): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (substr($scriptDir, -6) === '/admin') {
        $scriptDir = substr($scriptDir, 0, -6);
    }
    $scriptDir = rtrim($scriptDir, '/');
    return ($scriptDir === '' || $scriptDir === '.') ? '' : $scriptDir;
}

function url(string $path = ''): string
{
    $base = app_base_path();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

function full_url(string $path = ''): string
{
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(float $nominal, bool $withPrefix = true): string
{
    $formatted = number_format(abs($nominal), 0, ',', '.');
    $sign = $nominal < 0 ? '-' : '';
    return $sign . ($withPrefix ? 'Rp' : '') . $formatted;
}

function format_persen(float $nilai, int $desimal = 1): string
{
    $str = number_format($nilai, $desimal, ',', '.');
    if ($desimal > 0) {
        $str = rtrim(rtrim($str, '0'), ',');
    }
    return $str . '%';
}

function label_profil(?string $kode): string
{
    if (!$kode) {
        return 'Administrator';
    }
    return PROFIL_OPTIONS[$kode] ?? $kode;
}

function label_profil_target(string $kode): string
{
    return PROFIL_TARGET_OPTIONS[$kode] ?? $kode;
}

define('NAMA_BULAN_SINGKAT', [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
]);

function format_tanggal_id(string $dateStr): string
{
    $ts = strtotime($dateStr);
    if (!$ts) {
        return $dateStr;
    }
    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = date('Y', $ts);
    return $d . ' ' . (NAMA_BULAN_SINGKAT[$m] ?? date('M', $ts)) . ' ' . $y;
}

function format_hari_grup(string $dateStr): string
{
    $ts = strtotime($dateStr);
    if (!$ts) {
        return $dateStr;
    }
    $ymd = date('Y-m-d', $ts);
    if ($ymd === date('Y-m-d')) {
        return 'Hari ini · ' . format_tanggal_id($ymd);
    }
    if ($ymd === date('Y-m-d', strtotime('-1 day'))) {
        return 'Kemarin · ' . format_tanggal_id($ymd);
    }
    return format_tanggal_id($ymd);
}

function finara_font_head_tags(): string
{
    $fontDir = dirname(__DIR__) . '/assets/fonts';
    $hasLocal = is_file($fontDir . '/ibm-plex-sans-400.woff2')
        && is_file($fontDir . '/ibm-plex-sans-500.woff2')
        && is_file($fontDir . '/ibm-plex-sans-600.woff2');
    if ($hasLocal) {
        $f400 = e(url('assets/fonts/ibm-plex-sans-400.woff2'));
        $f500 = e(url('assets/fonts/ibm-plex-sans-500.woff2'));
        $f600 = e(url('assets/fonts/ibm-plex-sans-600.woff2'));
        return "<style>"
            . "@font-face{font-family:'IBM Plex Sans';font-style:normal;font-weight:400;font-display:swap;src:url('{$f400}') format('woff2');}"
            . "@font-face{font-family:'IBM Plex Sans';font-style:normal;font-weight:500;font-display:swap;src:url('{$f500}') format('woff2');}"
            . "@font-face{font-family:'IBM Plex Sans';font-style:normal;font-weight:600;font-display:swap;src:url('{$f600}') format('woff2');}"
            . "</style>";
    }
    return '<link rel="preconnect" href="https://fonts.googleapis.com">' . "
"
        . '    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "
"
        . '    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">';
}

function generate_uuid(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($stored) && $stored !== '' && hash_equals($stored, $sent);
}

function is_ajax_request(): bool
{
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    return $xhr === 'xmlhttprequest' || strpos($accept, 'application/json') !== false || (($_POST['ajax'] ?? '') === '1');
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        if (is_ajax_request()) {
            json_response(['ok' => false, 'message' => 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'], 403);
        }
        set_flash('danger', 'Token formulir tidak valid atau sudah kedaluwarsa. Ulangi aksi Anda.');
        redirect('index.php');
    }
}

function parse_nominal($raw): float
{
    if (is_int($raw) || is_float($raw)) {
        return (float)$raw;
    }
    $str = trim((string)$raw);
    $str = str_replace(['Rp', 'rp', ' '], '', $str);
    if (strpos($str, '.') !== false && strpos($str, ',') !== false) {
        $str = str_replace('.', '', $str);
        $str = str_replace(',', '.', $str);
    } elseif (substr_count($str, '.') > 1) {
        $str = str_replace('.', '', $str);
    } elseif (strpos($str, '.') !== false) {
        $lastDot = strrchr($str, '.');
        if ($lastDot !== false && strlen($lastDot) === 4) {
            $str = str_replace('.', '', $str);
        }
    } else {
        $str = str_replace(',', '.', $str);
    }
    return is_numeric($str) ? (float)$str : 0.0;
}

function is_valid_date(string $dateStr): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    return $dt !== false && $dt->format('Y-m-d') === $dateStr;
}

function is_valid_uuid(string $id): bool
{
    return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

require_once __DIR__ . '/database.php';
