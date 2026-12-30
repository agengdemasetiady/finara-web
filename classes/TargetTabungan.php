<?php
declare(strict_types=1);

class TargetTabungan
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function getSemua(string $idPengguna): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM target_tabungan WHERE id_pengguna = :uid ORDER BY tanggal_target ASC, dibuat_pada DESC'
        );
        $stmt->execute([':uid' => $idPengguna]);
        $rows = $stmt->fetchAll();

        $setoranModel = new SetoranTabungan($this->db);
        foreach ($rows as &$row) {
            $terkumpul = $this->hitungTerkumpul($row['id']);
            $target = (float)$row['target_jumlah'];
            $row['terkumpul'] = $terkumpul;
            $row['sisa'] = max(0, $target - $terkumpul);
            $row['progres'] = $this->hitungProgres($terkumpul, $target);
            $row['riwayat_setoran'] = $setoranModel->getByTarget($row['id']);
        }
        unset($row);

        return $rows;
    }

    public function tambah(string $idPengguna, string $nama, float $targetJumlah, string $tanggalTarget): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) > 120) {
            return ['ok' => false, 'message' => 'Nama target tabungan wajib diisi.'];
        }
        if ($targetJumlah <= 0) {
            return ['ok' => false, 'message' => 'Nominal target harus lebih besar dari Rp 0.'];
        }
        if (!is_valid_date($tanggalTarget)) {
            return ['ok' => false, 'message' => 'Tanggal target tidak valid.'];
        }

        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO target_tabungan (id, id_pengguna, nama, target_jumlah, tanggal_target)
             VALUES (:id, :uid, :nama, :target, :tgl)'
        );
        $stmt->execute([
            ':id'     => $id,
            ':uid'    => $idPengguna,
            ':nama'   => $nama,
            ':target' => $targetJumlah,
            ':tgl'    => $tanggalTarget,
        ]);

        return ['ok' => true, 'id' => $id, 'message' => 'Target tabungan "' . $nama . '" berhasil dibuat.'];
    }

    public function ubah(string $id, string $idPengguna, string $nama, float $targetJumlah, string $tanggalTarget): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) > 120) {
            return ['ok' => false, 'message' => 'Nama target tabungan wajib diisi.'];
        }
        if ($targetJumlah <= 0) {
            return ['ok' => false, 'message' => 'Nominal target harus lebih besar dari Rp 0.'];
        }
        if (!is_valid_date($tanggalTarget)) {
            return ['ok' => false, 'message' => 'Tanggal target tidak valid.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE target_tabungan SET nama = :nama, target_jumlah = :target, tanggal_target = :tgl
             WHERE id = :id AND id_pengguna = :uid'
        );
        $stmt->execute([
            ':nama'   => $nama,
            ':target' => $targetJumlah,
            ':tgl'    => $tanggalTarget,
            ':id'     => $id,
            ':uid'    => $idPengguna,
        ]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Target tabungan tidak ditemukan atau tidak berubah.'];
        }
        return ['ok' => true, 'message' => 'Target tabungan berhasil diperbarui.'];
    }

    public function hapus(string $id, string $idPengguna): array
    {
        $stmt = $this->db->prepare('DELETE FROM target_tabungan WHERE id = :id AND id_pengguna = :uid');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Target tabungan tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Target tabungan beserta riwayat setorannya berhasil dihapus.'];
    }

    public function catatSetoran(string $idTarget, string $idPengguna, float $jumlah, string $tanggal): array
    {
        $cek = $this->db->prepare('SELECT id, nama FROM target_tabungan WHERE id = :id AND id_pengguna = :uid LIMIT 1');
        $cek->execute([':id' => $idTarget, ':uid' => $idPengguna]);
        $target = $cek->fetch();
        if (!$target) {
            return ['ok' => false, 'message' => 'Target tabungan tidak ditemukan.'];
        }

        $setoranModel = new SetoranTabungan($this->db);
        return $setoranModel->catat($idTarget, $jumlah, $tanggal);
    }

    public function hitungTerkumpul(string $idTarget): float
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(jumlah), 0) FROM setoran_tabungan WHERE id_target = :id');
        $stmt->execute([':id' => $idTarget]);
        return (float)$stmt->fetchColumn();
    }

    public function hitungProgres(float $terkumpul, float $target): float
    {
        if ($target <= 0) {
            return 0.0;
        }
        return min(100.0, round(($terkumpul / $target) * 100, 1));
    }
}
