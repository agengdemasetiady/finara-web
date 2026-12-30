<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $ex) {
                http_response_code(500);
                echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Koneksi Database Gagal</title>';
                echo '<style>body{font-family:system-ui,sans-serif;background:#f4f6f9;color:#0f172a;padding:40px;max-width:640px;margin:0 auto;}';
                echo '.card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;}</style></head><body>';
                echo '<div class="card"><h2>Koneksi database FINARA gagal</h2>';
                echo '<p>Pastikan MySQL aktif, database <strong>' . e(DB_NAME) . '</strong> sudah diimpor dari file <code>database/finara_mysql.sql</code>, dan kredensial di <code>config/config.php</code> sesuai.</p>';
                if (APP_ENV === 'development') {
                    echo '<p style="color:#b91c1c;font-size:13px;">Detail: ' . e($ex->getMessage()) . '</p>';
                }
                echo '</div></body></html>';
                exit;
            }
        }
        return self::$instance;
    }
}
