<?php
declare(strict_types=1);

class Notifikasi
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function buat(string $idPengguna, string $jenis, string $pesan): string
    {
        $allowed = ['PERINGATAN_ANGGARAN', 'PENGINGAT_TAGIHAN', 'INFO'];
        if (!in_array($jenis, $allowed, true)) {
            $jenis = 'INFO';
        }
        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO notifikasi (id, id_pengguna, jenis, pesan, sudah_dibaca)
             VALUES (:id, :uid, :jenis, :pesan, 0)'
        );
        $stmt->execute([
            ':id'    => $id,
            ':uid'   => $idPengguna,
            ':jenis' => $jenis,
            ':pesan' => $pesan,
        ]);
        return $id;
    }

    public function tampilkan(string $idPengguna, int $limit = 50, bool $onlyUnread = false): array
    {
        $sql = 'SELECT * FROM notifikasi WHERE id_pengguna = :uid';
        if ($onlyUnread) {
            $sql .= ' AND sudah_dibaca = 0';
        }
        $sql .= ' ORDER BY dibuat_pada DESC LIMIT ' . max(1, min(200, $limit));

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $idPengguna]);
        return $stmt->fetchAll();
    }

    public function hitungBelumDibaca(string $idPengguna): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifikasi WHERE id_pengguna = :uid AND sudah_dibaca = 0');
        $stmt->execute([':uid' => $idPengguna]);
        return (int)$stmt->fetchColumn();
    }

    public function tandaiDibaca(string $id, string $idPengguna): bool
    {
        $stmt = $this->db->prepare('UPDATE notifikasi SET sudah_dibaca = 1 WHERE id = :id AND id_pengguna = :uid');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        return $stmt->rowCount() > 0;
    }

    public function tandaiSemuaDibaca(string $idPengguna): int
    {
        $stmt = $this->db->prepare('UPDATE notifikasi SET sudah_dibaca = 1 WHERE id_pengguna = :uid AND sudah_dibaca = 0');
        $stmt->execute([':uid' => $idPengguna]);
        return $stmt->rowCount();
    }

    public function hapus(string $id, string $idPengguna): bool
    {
        $stmt = $this->db->prepare('DELETE FROM notifikasi WHERE id = :id AND id_pengguna = :uid');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        return $stmt->rowCount() > 0;
    }

    public function sudahAdaHariIni(string $idPengguna, string $jenis, string $keyword): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM notifikasi
             WHERE id_pengguna = :uid AND jenis = :jenis AND DATE(dibuat_pada) = CURDATE() AND pesan LIKE :kw
             LIMIT 1'
        );
        $stmt->execute([
            ':uid'   => $idPengguna,
            ':jenis' => $jenis,
            ':kw'    => '%' . $keyword . '%',
        ]);
        return (bool)$stmt->fetch();
    }
}
