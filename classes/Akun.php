<?php
declare(strict_types=1);

abstract class Akun
{
    protected PDO $db;
    protected ?string $id = null;
    protected ?string $email = null;
    protected ?string $kataSandiHash = null;
    protected ?string $peran = null;
    protected bool $aktif = true;
    protected ?string $dibuatPada = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function login(string $email, string $kataSandi): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $kataSandi === '') {
            return ['ok' => false, 'message' => 'Email dan kata sandi wajib diisi dengan benar.'];
        }

        $stmt = $this->db->prepare(
            'SELECT id, nama, email, kata_sandi_hash, peran, profil, aktif, dibuat_pada
             FROM akun
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($kataSandi, $row['kata_sandi_hash'])) {
            return ['ok' => false, 'message' => 'Email atau kata sandi salah.'];
        }

        if ((int)$row['aktif'] !== 1) {
            return ['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan oleh Administrator.'];
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'          => $row['id'],
            'nama'        => $row['nama'],
            'email'       => $row['email'],
            'peran'       => $row['peran'],
            'profil'      => $row['profil'],
            'aktif'       => (int)$row['aktif'],
            'dibuat_pada' => $row['dibuat_pada'],
        ];

        $this->id = $row['id'];
        $this->email = $row['email'];
        $this->peran = $row['peran'];
        $this->aktif = true;
        $this->dibuatPada = $row['dibuat_pada'];

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nama, email, peran, profil, aktif, dibuat_pada
             FROM akun
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
