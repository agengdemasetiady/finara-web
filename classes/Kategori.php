<?php
declare(strict_types=1);

class Kategori
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function getUntukPengguna(string $idPengguna, string $profil, ?string $jenis = null): array
    {
        $sql = 'SELECT * FROM kategori
                WHERE (
                    (is_bawaan = 1 AND (profil_target = :profil OR profil_target = :semua))
                    OR (is_bawaan = 0 AND id_pengguna = :uid)
                )';
        $params = [
            ':profil' => $profil,
            ':semua'  => 'SEMUA',
            ':uid'    => $idPengguna,
        ];
        if ($jenis === 'PEMASUKAN' || $jenis === 'PENGELUARAN') {
            $sql .= ' AND jenis = :jenis';
            $params[':jenis'] = $jenis;
        }
        $sql .= ' ORDER BY is_bawaan DESC, jenis ASC, nama ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMilikPengguna(string $idPengguna): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM kategori WHERE is_bawaan = 0 AND id_pengguna = :uid ORDER BY jenis ASC, nama ASC'
        );
        $stmt->execute([':uid' => $idPengguna]);
        return $stmt->fetchAll();
    }

    public function getBawaanUntukProfil(string $profil): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM kategori
             WHERE is_bawaan = 1 AND (profil_target = :profil OR profil_target = :semua)
             ORDER BY jenis ASC, nama ASC'
        );
        $stmt->execute([':profil' => $profil, ':semua' => 'SEMUA']);
        return $stmt->fetchAll();
    }

    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM kategori WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function dapatDiaksesPengguna(string $idKategori, string $idPengguna, string $profil): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM kategori
             WHERE id = :id
               AND (
                   (is_bawaan = 1 AND (profil_target = :profil OR profil_target = :semua))
                   OR (is_bawaan = 0 AND id_pengguna = :uid)
               )
             LIMIT 1'
        );
        $stmt->execute([
            ':id'     => $idKategori,
            ':profil' => $profil,
            ':semua'  => 'SEMUA',
            ':uid'    => $idPengguna,
        ]);
        return (bool)$stmt->fetch();
    }

    public function tambah(string $nama, string $jenis, string $profilTarget, bool $isBawaan, ?string $idPengguna): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) > 80) {
            return ['ok' => false, 'message' => 'Nama kategori wajib diisi (maksimal 80 karakter).'];
        }
        if ($jenis !== 'PEMASUKAN' && $jenis !== 'PENGELUARAN') {
            return ['ok' => false, 'message' => 'Jenis kategori tidak valid.'];
        }
        if (!array_key_exists($profilTarget, PROFIL_TARGET_OPTIONS)) {
            return ['ok' => false, 'message' => 'Target profil tidak valid.'];
        }

        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO kategori (id, nama, jenis, profil_target, is_bawaan, id_pengguna)
             VALUES (:id, :nama, :jenis, :profil, :bawaan, :uid)'
        );
        $stmt->execute([
            ':id'     => $id,
            ':nama'   => $nama,
            ':jenis'  => $jenis,
            ':profil' => $isBawaan ? $profilTarget : 'SEMUA',
            ':bawaan' => $isBawaan ? 1 : 0,
            ':uid'    => $isBawaan ? null : $idPengguna,
        ]);

        return ['ok' => true, 'id' => $id, 'message' => 'Kategori "' . $nama . '" berhasil ditambahkan.'];
    }

    public function ubah(string $id, string $nama, string $jenis, string $profilTarget, bool $isAdmin, ?string $idPengguna): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) > 80) {
            return ['ok' => false, 'message' => 'Nama kategori wajib diisi (maksimal 80 karakter).'];
        }
        if ($jenis !== 'PEMASUKAN' && $jenis !== 'PENGELUARAN') {
            return ['ok' => false, 'message' => 'Jenis kategori tidak valid.'];
        }

        if ($isAdmin) {
            if (!array_key_exists($profilTarget, PROFIL_TARGET_OPTIONS)) {
                return ['ok' => false, 'message' => 'Target profil tidak valid.'];
            }
            $stmt = $this->db->prepare(
                'UPDATE kategori SET nama = :nama, jenis = :jenis, profil_target = :profil
                 WHERE id = :id AND is_bawaan = 1'
            );
            $stmt->execute([
                ':nama'   => $nama,
                ':jenis'  => $jenis,
                ':profil' => $profilTarget,
                ':id'     => $id,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'UPDATE kategori SET nama = :nama, jenis = :jenis
                 WHERE id = :id AND is_bawaan = 0 AND id_pengguna = :uid'
            );
            $stmt->execute([
                ':nama'  => $nama,
                ':jenis' => $jenis,
                ':id'    => $id,
                ':uid'   => $idPengguna,
            ]);
        }

        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Kategori tidak ditemukan atau tidak ada perubahan.'];
        }
        return ['ok' => true, 'message' => 'Kategori berhasil diperbarui.'];
    }

    public function hapus(string $id, bool $isAdmin, ?string $idPengguna): array
    {
        // Cek apakah dipakai di transaksi atau anggaran
        $cekT = $this->db->prepare('SELECT COUNT(*) FROM transaksi WHERE id_kategori = :id');
        $cekT->execute([':id' => $id]);
        $cekA = $this->db->prepare('SELECT COUNT(*) FROM anggaran WHERE id_kategori = :id');
        $cekA->execute([':id' => $id]);

        if ((int)$cekT->fetchColumn() > 0 || (int)$cekA->fetchColumn() > 0) {
            return ['ok' => false, 'message' => 'Kategori tidak bisa dihapus karena masih digunakan oleh transaksi atau anggaran.'];
        }

        if ($isAdmin) {
            $stmt = $this->db->prepare('DELETE FROM kategori WHERE id = :id AND is_bawaan = 1');
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $this->db->prepare('DELETE FROM kategori WHERE id = :id AND is_bawaan = 0 AND id_pengguna = :uid');
            $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        }

        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Kategori tidak ditemukan atau Anda tidak berhak menghapusnya.'];
        }
        return ['ok' => true, 'message' => 'Kategori berhasil dihapus.'];
    }
}
