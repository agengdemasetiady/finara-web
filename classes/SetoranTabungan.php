<?php
declare(strict_types=1);

class SetoranTabungan
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function catat(string $idTarget, float $jumlah, string $tanggal): array
    {
        if ($jumlah <= 0) {
            return ['ok' => false, 'message' => 'Nominal setoran harus lebih besar dari Rp 0.'];
        }
        if (!is_valid_date($tanggal)) {
            return ['ok' => false, 'message' => 'Tanggal setoran tidak valid.'];
        }

        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO setoran_tabungan (id, id_target, jumlah, tanggal)
             VALUES (:id, :target, :jumlah, :tgl)'
        );
        $stmt->execute([
            ':id'     => $id,
            ':target' => $idTarget,
            ':jumlah' => $jumlah,
            ':tgl'    => $tanggal,
        ]);

        return ['ok' => true, 'id' => $id, 'message' => 'Setoran sebesar ' . rupiah($jumlah) . ' berhasil dicatat.'];
    }

    public function getByTarget(string $idTarget): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM setoran_tabungan WHERE id_target = :target ORDER BY tanggal DESC, dibuat_pada DESC'
        );
        $stmt->execute([':target' => $idTarget]);
        return $stmt->fetchAll();
    }

    public function hapus(string $idSetoran, string $idPengguna): array
    {
        $stmt = $this->db->prepare(
            'DELETE st FROM setoran_tabungan st
             INNER JOIN target_tabungan tt ON tt.id = st.id_target
             WHERE st.id = :id AND tt.id_pengguna = :uid'
        );
        $stmt->execute([':id' => $idSetoran, ':uid' => $idPengguna]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Setoran tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Riwayat setoran berhasil dihapus.'];
    }
}
