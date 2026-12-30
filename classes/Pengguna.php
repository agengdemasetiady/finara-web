<?php
declare(strict_types=1);

class Pengguna extends Akun
{
    public function registrasi(string $nama, string $email, string $kataSandi, string $konfirmasi, string $profil): array
    {
        $nama = trim($nama);
        $email = strtolower(trim($email));

        if ($nama === '' || strlen($nama) < 2) {
            return ['ok' => false, 'message' => 'Nama lengkap minimal 2 karakter.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Format email tidak valid.'];
        }
        if (strlen($kataSandi) < 6) {
            return ['ok' => false, 'message' => 'Kata sandi minimal 6 karakter.'];
        }
        if ($kataSandi !== $konfirmasi) {
            return ['ok' => false, 'message' => 'Konfirmasi kata sandi tidak cocok.'];
        }
        if (!array_key_exists($profil, PROFIL_OPTIONS)) {
            return ['ok' => false, 'message' => 'Silakan pilih profil pengguna yang valid.'];
        }

        $cek = $this->db->prepare('SELECT id FROM akun WHERE email = :email LIMIT 1');
        $cek->execute([':email' => $email]);
        if ($cek->fetch()) {
            return ['ok' => false, 'message' => 'Email tersebut sudah terdaftar. Gunakan email lain atau masuk.'];
        }

        $id = generate_uuid();
        $hash = password_hash($kataSandi, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare(
            'INSERT INTO akun (id, nama, email, kata_sandi_hash, peran, profil, aktif)
             VALUES (:id, :nama, :email, :hash, :peran, :profil, 1)'
        );
        $stmt->execute([
            ':id'     => $id,
            ':nama'   => $nama,
            ':email'  => $email,
            ':hash'   => $hash,
            ':peran'  => 'PENGGUNA',
            ':profil' => $profil,
        ]);

        // Notifikasi selamat datang dengan informasi profil aktif (FR-002)
        $notif = new Notifikasi($this->db);
        $notif->buat(
            $id,
            'INFO',
            'Selamat datang di FINARA! Profil ' . label_profil($profil) . ' aktif beserta kategori bawaan yang sesuai.'
        );

        return ['ok' => true, 'id' => $id];
    }

    public function pilihProfil(string $idPengguna, string $profil): array
    {
        if (!array_key_exists($profil, PROFIL_OPTIONS)) {
            return ['ok' => false, 'message' => 'Pilihan profil tidak valid.'];
        }
        $stmt = $this->db->prepare(
            'UPDATE akun SET profil = :profil WHERE id = :id AND peran = :peran'
        );
        $stmt->execute([
            ':profil' => $profil,
            ':id'     => $idPengguna,
            ':peran'  => 'PENGGUNA',
        ]);
        if (isset($_SESSION['user']['id']) && $_SESSION['user']['id'] === $idPengguna) {
            $_SESSION['user']['profil'] = $profil;
        }
        return ['ok' => true, 'message' => 'Profil berhasil diperbarui ke ' . label_profil($profil) . '.'];
    }

    public function ubahProfil(string $idPengguna, string $nama, string $profil): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) < 2) {
            return ['ok' => false, 'message' => 'Nama lengkap minimal 2 karakter.'];
        }
        if (!array_key_exists($profil, PROFIL_OPTIONS)) {
            return ['ok' => false, 'message' => 'Pilihan profil tidak valid.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE akun SET nama = :nama, profil = :profil WHERE id = :id AND peran = :peran'
        );
        $stmt->execute([
            ':nama'   => $nama,
            ':profil' => $profil,
            ':id'     => $idPengguna,
            ':peran'  => 'PENGGUNA',
        ]);

        if (isset($_SESSION['user']['id']) && $_SESSION['user']['id'] === $idPengguna) {
            $_SESSION['user']['nama'] = $nama;
            $_SESSION['user']['profil'] = $profil;
        }

        return ['ok' => true, 'message' => 'Data profil berhasil diperbarui.'];
    }

    public function ubahKataSandi(string $idPengguna, string $sandiLama, string $sandiBaru, string $konfirmasi): array
    {
        if (strlen($sandiBaru) < 6) {
            return ['ok' => false, 'message' => 'Kata sandi baru minimal 6 karakter.'];
        }
        if ($sandiBaru !== $konfirmasi) {
            return ['ok' => false, 'message' => 'Konfirmasi kata sandi baru tidak cocok.'];
        }

        $stmt = $this->db->prepare('SELECT kata_sandi_hash FROM akun WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $idPengguna]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($sandiLama, $row['kata_sandi_hash'])) {
            return ['ok' => false, 'message' => 'Kata sandi lama tidak sesuai.'];
        }

        $newHash = password_hash($sandiBaru, PASSWORD_BCRYPT);
        $upd = $this->db->prepare('UPDATE akun SET kata_sandi_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $idPengguna]);

        return ['ok' => true, 'message' => 'Kata sandi berhasil diubah.'];
    }

    // FR-020: Buat token reset password
    public function buatTokenResetSandi(string $email): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Format email tidak valid.'];
        }

        $stmt = $this->db->prepare('SELECT id, nama FROM akun WHERE email = :email AND aktif = 1 LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Pesan netral agar tidak membocorkan daftar email terdaftar
            return [
                'ok'      => true,
                'message' => 'Jika email terdaftar, tautan reset kata sandi telah disiapkan.',
                'token'   => null,
            ];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);

        $inv = $this->db->prepare('UPDATE reset_password_tokens SET digunakan = 1 WHERE id_pengguna = :uid AND digunakan = 0');
        $inv->execute([':uid' => $user['id']]);

        $ins = $this->db->prepare(
            'INSERT INTO reset_password_tokens (id, id_pengguna, token_hash, kedaluwarsa_pada, digunakan)
             VALUES (:id, :uid, :thash, :exp, 0)'
        );
        $ins->execute([
            ':id'    => generate_uuid(),
            ':uid'   => $user['id'],
            ':thash' => $tokenHash,
            ':exp'   => $expiresAt,
        ]);

        return [
            'ok'      => true,
            'message' => 'Tautan atur ulang kata sandi berhasil dibuat (berlaku 60 menit).',
            'token'   => $rawToken,
        ];
    }

    public function aturUlangKataSandi(string $rawToken, string $sandiBaru, string $konfirmasi): array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '') {
            return ['ok' => false, 'message' => 'Token reset kata sandi tidak ditemukan.'];
        }
        if (strlen($sandiBaru) < 6) {
            return ['ok' => false, 'message' => 'Kata sandi baru minimal 6 karakter.'];
        }
        if ($sandiBaru !== $konfirmasi) {
            return ['ok' => false, 'message' => 'Konfirmasi kata sandi tidak cocok.'];
        }

        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->db->prepare(
            'SELECT id, id_pengguna, kedaluwarsa_pada
             FROM reset_password_tokens
             WHERE token_hash = :thash AND digunakan = 0
             LIMIT 1'
        );
        $stmt->execute([':thash' => $tokenHash]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['ok' => false, 'message' => 'Tautan reset tidak valid atau sudah digunakan.'];
        }
        if (strtotime($row['kedaluwarsa_pada']) < time()) {
            return ['ok' => false, 'message' => 'Tautan reset sudah kedaluwarsa. Silakan minta ulang.'];
        }

        $this->db->beginTransaction();
        try {
            $newHash = password_hash($sandiBaru, PASSWORD_BCRYPT);
            $updUser = $this->db->prepare('UPDATE akun SET kata_sandi_hash = :hash WHERE id = :id');
            $updUser->execute([':hash' => $newHash, ':id' => $row['id_pengguna']]);

            $updTok = $this->db->prepare('UPDATE reset_password_tokens SET digunakan = 1 WHERE id = :id');
            $updTok->execute([':id' => $row['id']]);

            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            return ['ok' => false, 'message' => 'Gagal menyimpan kata sandi baru.'];
        }

        return ['ok' => true, 'message' => 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.'];
    }

    // FR-019: Hapus akun beserta seluruh data keuangan dalam satu transaksi aman
    public function hapusAkun(string $idPengguna, string $kataSandi): array
    {
        $stmt = $this->db->prepare('SELECT kata_sandi_hash, peran FROM akun WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $idPengguna]);
        $row = $stmt->fetch();

        if (!$row || $row['peran'] === 'ADMIN') {
            return ['ok' => false, 'message' => 'Akun tidak dapat dihapus.'];
        }
        if (!password_verify($kataSandi, $row['kata_sandi_hash'])) {
            return ['ok' => false, 'message' => 'Kata sandi konfirmasi salah. Penghapusan dibatalkan.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM transaksi WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM anggaran WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare(
                'DELETE st FROM setoran_tabungan st
                 INNER JOIN target_tabungan tt ON tt.id = st.id_target
                 WHERE tt.id_pengguna = :id'
            )->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM target_tabungan WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM pengingat_tagihan WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM notifikasi WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM reset_password_tokens WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM kategori WHERE id_pengguna = :id')->execute([':id' => $idPengguna]);
            $this->db->prepare('DELETE FROM akun WHERE id = :id')->execute([':id' => $idPengguna]);
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            return ['ok' => false, 'message' => 'Terjadi kesalahan saat menghapus akun: ' . $ex->getMessage()];
        }

        self::logout();
        return ['ok' => true];
    }
}
