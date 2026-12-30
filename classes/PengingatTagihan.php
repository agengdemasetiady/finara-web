<?php
declare(strict_types=1);

class PengingatTagihan
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function getSemua(string $idPengguna): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM pengingat_tagihan WHERE id_pengguna = :uid ORDER BY aktif DESC, tanggal_jatuh_tempo ASC'
        );
        $stmt->execute([':uid' => $idPengguna]);
        return $stmt->fetchAll();
    }

    public function getMendatang(string $idPengguna, int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM pengingat_tagihan
             WHERE id_pengguna = :uid AND aktif = 1
             ORDER BY tanggal_jatuh_tempo ASC
             LIMIT ' . max(1, min(20, $limit))
        );
        $stmt->execute([':uid' => $idPengguna]);
        return $stmt->fetchAll();
    }

    public function tambah(string $idPengguna, string $nama, float $jumlah, string $tanggalJatuhTempo, bool $berulang, bool $aktif = true): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) > 120) {
            return ['ok' => false, 'message' => 'Nama tagihan wajib diisi.'];
        }
        if ($jumlah <= 0) {
            return ['ok' => false, 'message' => 'Nominal tagihan harus lebih besar dari Rp 0.'];
        }
        if (!is_valid_date($tanggalJatuhTempo)) {
            return ['ok' => false, 'message' => 'Tanggal jatuh tempo tidak valid.'];
        }

        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO pengingat_tagihan (id, id_pengguna, nama, jumlah, tanggal_jatuh_tempo, berulang, aktif)
             VALUES (:id, :uid, :nama, :jumlah, :tgl, :berulang, :aktif)'
        );
        $stmt->execute([
            ':id'       => $id,
            ':uid'      => $idPengguna,
            ':nama'     => $nama,
            ':jumlah'   => $jumlah,
            ':tgl'      => $tanggalJatuhTempo,
            ':berulang' => $berulang ? 1 : 0,
            ':aktif'    => $aktif ? 1 : 0,
        ]);

        return ['ok' => true, 'id' => $id, 'message' => 'Pengingat tagihan "' . $nama . '" berhasil ditambahkan.'];
    }

    public function ubah(string $id, string $idPengguna, string $nama, float $jumlah, string $tanggalJatuhTempo, bool $berulang, bool $aktif): array
    {
        $nama = trim($nama);
        if ($nama === '' || strlen($nama) > 120) {
            return ['ok' => false, 'message' => 'Nama tagihan wajib diisi.'];
        }
        if ($jumlah <= 0) {
            return ['ok' => false, 'message' => 'Nominal tagihan harus lebih besar dari Rp 0.'];
        }
        if (!is_valid_date($tanggalJatuhTempo)) {
            return ['ok' => false, 'message' => 'Tanggal jatuh tempo tidak valid.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE pengingat_tagihan
             SET nama = :nama, jumlah = :jumlah, tanggal_jatuh_tempo = :tgl, berulang = :berulang, aktif = :aktif
             WHERE id = :id AND id_pengguna = :uid'
        );
        $stmt->execute([
            ':nama'     => $nama,
            ':jumlah'   => $jumlah,
            ':tgl'      => $tanggalJatuhTempo,
            ':berulang' => $berulang ? 1 : 0,
            ':aktif'    => $aktif ? 1 : 0,
            ':id'       => $id,
            ':uid'      => $idPengguna,
        ]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan atau tidak ada perubahan.'];
        }
        return ['ok' => true, 'message' => 'Pengingat tagihan berhasil diperbarui.'];
    }

    public function hapus(string $id, string $idPengguna): array
    {
        $stmt = $this->db->prepare('DELETE FROM pengingat_tagihan WHERE id = :id AND id_pengguna = :uid');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Pengingat tagihan tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Pengingat tagihan berhasil dihapus.'];
    }

    public function tandaiLunas(string $id, string $idPengguna): array
    {
        $stmt = $this->db->prepare('SELECT * FROM pengingat_tagihan WHERE id = :id AND id_pengguna = :uid LIMIT 1');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
        }

        if ((int)$row['berulang'] === 1) {
            $nextDate = date('Y-m-d', strtotime($row['tanggal_jatuh_tempo'] . ' +1 month'));
            $upd = $this->db->prepare('UPDATE pengingat_tagihan SET tanggal_jatuh_tempo = :next WHERE id = :id AND id_pengguna = :uid');
            $upd->execute([':next' => $nextDate, ':id' => $id, ':uid' => $idPengguna]);
            return ['ok' => true, 'message' => 'Tagihan ditandai lunas. Jadwal berikutnya digeser ke ' . format_tanggal_id($nextDate) . '.'];
        }

        $upd = $this->db->prepare('UPDATE pengingat_tagihan SET aktif = 0 WHERE id = :id AND id_pengguna = :uid');
        $upd->execute([':id' => $id, ':uid' => $idPengguna]);
        return ['ok' => true, 'message' => 'Tagihan sekali bayar ditandai selesai dan dinonaktifkan.'];
    }

    // Sesuai Class Diagram: cekJatuhTempo() memicu Notifikasi untuk tagihan H-3 s/d lewat jatuh tempo
    public function cekJatuhTempo(string $idPengguna): int
    {
        $today = new DateTimeImmutable(date('Y-m-d'));
        $limit = $today->modify('+3 days')->format('Y-m-d');

        $stmt = $this->db->prepare(
            'SELECT * FROM pengingat_tagihan
             WHERE id_pengguna = :uid AND aktif = 1 AND tanggal_jatuh_tempo <= :limit'
        );
        $stmt->execute([':uid' => $idPengguna, ':limit' => $limit]);
        $rows = $stmt->fetchAll();

        $notifModel = new Notifikasi($this->db);
        $dibuat = 0;

        foreach ($rows as $row) {
            $tagihanNama = $row['nama'];
            if ($notifModel->sudahAdaHariIni($idPengguna, 'PENGINGAT_TAGIHAN', $tagihanNama)) {
                continue;
            }

            $due = new DateTimeImmutable($row['tanggal_jatuh_tempo']);
            $diff = (int)$today->diff($due)->format('%r%a');

            if ($diff < 0) {
                $statusText = 'lewat jatuh tempo ' . abs($diff) . ' hari';
            } elseif ($diff === 0) {
                $statusText = 'jatuh tempo hari ini';
            } else {
                $statusText = 'jatuh tempo dalam ' . $diff . ' hari';
            }

            $pesan = 'Pengingat tagihan "' . $tagihanNama . '" sebesar ' . rupiah((float)$row['jumlah']) . ' ' . $statusText . ' (' . format_tanggal_id($row['tanggal_jatuh_tempo']) . ').';
            $notifModel->buat($idPengguna, 'PENGINGAT_TAGIHAN', $pesan);
            $dibuat++;
        }

        return $dibuat;
    }
}
