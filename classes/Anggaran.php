<?php
declare(strict_types=1);

class Anggaran
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function getByPeriode(string $idPengguna, int $bulan, int $tahun): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, k.nama AS nama_kategori
             FROM anggaran a
             INNER JOIN kategori k ON k.id = a.id_kategori
             WHERE a.id_pengguna = :uid AND a.bulan = :bulan AND a.tahun = :tahun
             ORDER BY k.nama ASC'
        );
        $stmt->execute([
            ':uid'   => $idPengguna,
            ':bulan' => $bulan,
            ':tahun' => $tahun,
        ]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $terpakai = $this->hitungTerpakai($idPengguna, $row['id_kategori'], $bulan, $tahun);
            $batas = (float)$row['batas_jumlah'];
            $persen = $this->hitungPersentase($terpakai, $batas);
            $row['terpakai'] = $terpakai;
            $row['sisa'] = $batas - $terpakai;
            $row['persentase'] = $persen;
            $row['status'] = $persen >= 100 ? 'melebihi' : ($persen >= 80 ? 'hampir' : 'aman');
        }
        unset($row);

        return $rows;
    }

    public function tambah(string $idPengguna, string $idKategori, int $bulan, int $tahun, float $batasJumlah, string $profil): array
    {
        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            return ['ok' => false, 'message' => 'Periode bulan atau tahun tidak valid.'];
        }
        if ($batasJumlah <= 0) {
            return ['ok' => false, 'message' => 'Batas anggaran harus lebih besar dari Rp 0.'];
        }

        $katModel = new Kategori($this->db);
        $kat = $katModel->getById($idKategori);
        if (!$kat || $kat['jenis'] !== 'PENGELUARAN' || !$katModel->dapatDiaksesPengguna($idKategori, $idPengguna, $profil)) {
            return ['ok' => false, 'message' => 'Pilih kategori pengeluaran yang valid.'];
        }

        $cek = $this->db->prepare(
            'SELECT id FROM anggaran
             WHERE id_pengguna = :uid AND id_kategori = :kat AND bulan = :bln AND tahun = :thn
             LIMIT 1'
        );
        $cek->execute([':uid' => $idPengguna, ':kat' => $idKategori, ':bln' => $bulan, ':thn' => $tahun]);
        if ($cek->fetch()) {
            return ['ok' => false, 'message' => 'Anggaran untuk kategori dan periode tersebut sudah ada. Silakan ubah anggaran yang ada.'];
        }

        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO anggaran (id, id_pengguna, id_kategori, bulan, tahun, batas_jumlah)
             VALUES (:id, :uid, :kat, :bln, :thn, :batas)'
        );
        $stmt->execute([
            ':id'    => $id,
            ':uid'   => $idPengguna,
            ':kat'   => $idKategori,
            ':bln'   => $bulan,
            ':thn'   => $tahun,
            ':batas' => $batasJumlah,
        ]);

        return ['ok' => true, 'id' => $id, 'message' => 'Anggaran kategori "' . $kat['nama'] . '" berhasil disimpan.'];
    }

    public function ubah(string $id, string $idPengguna, float $batasJumlah): array
    {
        if ($batasJumlah <= 0) {
            return ['ok' => false, 'message' => 'Batas anggaran harus lebih besar dari Rp 0.'];
        }
        $stmt = $this->db->prepare(
            'UPDATE anggaran SET batas_jumlah = :batas WHERE id = :id AND id_pengguna = :uid'
        );
        $stmt->execute([':batas' => $batasJumlah, ':id' => $id, ':uid' => $idPengguna]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Data anggaran tidak ditemukan atau tidak berubah.'];
        }
        return ['ok' => true, 'message' => 'Batas anggaran berhasil diperbarui.'];
    }

    public function hapus(string $id, string $idPengguna): array
    {
        $stmt = $this->db->prepare('DELETE FROM anggaran WHERE id = :id AND id_pengguna = :uid');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Anggaran tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Anggaran berhasil dihapus.'];
    }

    public function hitungTerpakai(string $idPengguna, string $idKategori, int $bulan, int $tahun): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(jumlah), 0)
             FROM transaksi
             WHERE id_pengguna = :uid
               AND id_kategori = :kat
               AND jenis = 'PENGELUARAN'
               AND MONTH(tanggal) = :bln
               AND YEAR(tanggal) = :thn"
        );
        $stmt->execute([
            ':uid' => $idPengguna,
            ':kat' => $idKategori,
            ':bln' => $bulan,
            ':thn' => $tahun,
        ]);
        return (float)$stmt->fetchColumn();
    }

    public function hitungPersentase(float $terpakai, float $batas): float
    {
        if ($batas <= 0) {
            return 0.0;
        }
        return round(($terpakai / $batas) * 100, 1);
    }

    // Sesuai FR-018, Activity Diagram & Sequence Diagram: picu notifikasi jika pemakaian >= 80%
    public function cekPeringatan(string $idPengguna, string $idKategori, int $bulan, int $tahun): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT a.batas_jumlah, k.nama AS nama_kategori
             FROM anggaran a
             INNER JOIN kategori k ON k.id = a.id_kategori
             WHERE a.id_pengguna = :uid AND a.id_kategori = :kat AND a.bulan = :bln AND a.tahun = :thn
             LIMIT 1'
        );
        $stmt->execute([
            ':uid' => $idPengguna,
            ':kat' => $idKategori,
            ':bln' => $bulan,
            ':thn' => $tahun,
        ]);
        $anggaran = $stmt->fetch();

        if (!$anggaran) {
            return null;
        }

        $batas = (float)$anggaran['batas_jumlah'];
        $terpakai = $this->hitungTerpakai($idPengguna, $idKategori, $bulan, $tahun);
        $persen = $this->hitungPersentase($terpakai, $batas);

        if ($persen >= 80.0) {
            $namaBulan = NAMA_BULAN[$bulan] ?? (string)$bulan;
            if ($persen >= 100.0) {
                $pesan = 'Peringatan: Anggaran ' . $anggaran['nama_kategori'] . ' (' . $namaBulan . ' ' . $tahun . ') telah melewati batas (' . $persen . '% terpakai, ' . rupiah($terpakai) . ' dari ' . rupiah($batas) . ').';
            } else {
                $pesan = 'Peringatan: Anggaran ' . $anggaran['nama_kategori'] . ' (' . $namaBulan . ' ' . $tahun . ') hampir habis (' . $persen . '% terpakai, ' . rupiah($terpakai) . ' dari ' . rupiah($batas) . ').';
            }

            $notifModel = new Notifikasi($this->db);
            $notifId = $notifModel->buat($idPengguna, 'PERINGATAN_ANGGARAN', $pesan);

            return [
                'id'         => $notifId,
                'persentase' => $persen,
                'terpakai'   => $terpakai,
                'batas'      => $batas,
                'pesan'      => $pesan,
                'level'      => $persen >= 100.0 ? 'danger' : 'warning',
            ];
        }

        return null;
    }

    public function getTotalAnggaranBulan(string $idPengguna, int $bulan, int $tahun): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(batas_jumlah), 0) FROM anggaran WHERE id_pengguna = :uid AND bulan = :bln AND tahun = :thn'
        );
        $stmt->execute([':uid' => $idPengguna, ':bln' => $bulan, ':thn' => $tahun]);
        return (float)$stmt->fetchColumn();
    }
}
