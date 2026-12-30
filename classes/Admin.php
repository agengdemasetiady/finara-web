<?php
declare(strict_types=1);

class Admin extends Akun
{
    public function kelolaAkunPengguna(string $search = '', string $profilFilter = ''): array
    {
        $sql = "SELECT a.id, a.nama, a.email, a.profil, a.aktif, a.dibuat_pada,
                       (SELECT COUNT(*) FROM transaksi t WHERE t.id_pengguna = a.id) AS total_transaksi
                FROM akun a
                WHERE a.peran = 'PENGGUNA'";
        $params = [];

        if (trim($search) !== '') {
            $sql .= ' AND (a.nama LIKE :search OR a.email LIKE :search2)';
            $term = '%' . trim($search) . '%';
            $params[':search'] = $term;
            $params[':search2'] = $term;
        }
        if ($profilFilter !== '' && array_key_exists($profilFilter, PROFIL_OPTIONS)) {
            $sql .= ' AND a.profil = :profil';
            $params[':profil'] = $profilFilter;
        }
        $sql .= ' ORDER BY a.dibuat_pada DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function aktifkanAkun(string $id): array
    {
        $stmt = $this->db->prepare("UPDATE akun SET aktif = 1 WHERE id = :id AND peran = 'PENGGUNA'");
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Akun pengguna tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Akun pengguna berhasil diaktifkan.'];
    }

    public function nonaktifkanAkun(string $id): array
    {
        $stmt = $this->db->prepare("UPDATE akun SET aktif = 0 WHERE id = :id AND peran = 'PENGGUNA'");
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Akun pengguna tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Akun pengguna berhasil dinonaktifkan.'];
    }

    public function kelolaKategoriBawaan(string $profilTarget = '', string $jenis = ''): array
    {
        $sql = 'SELECT * FROM kategori WHERE is_bawaan = 1';
        $params = [];
        if ($profilTarget !== '' && array_key_exists($profilTarget, PROFIL_TARGET_OPTIONS)) {
            $sql .= ' AND profil_target = :profil';
            $params[':profil'] = $profilTarget;
        }
        if ($jenis === 'PEMASUKAN' || $jenis === 'PENGELUARAN') {
            $sql .= ' AND jenis = :jenis';
            $params[':jenis'] = $jenis;
        }
        $sql .= ' ORDER BY profil_target ASC, jenis ASC, nama ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function lihatStatistik(): array
    {
        $totalPengguna = (int)$this->db->query("SELECT COUNT(*) FROM akun WHERE peran = 'PENGGUNA'")->fetchColumn();
        $penggunaAktif = (int)$this->db->query("SELECT COUNT(*) FROM akun WHERE peran = 'PENGGUNA' AND aktif = 1")->fetchColumn();
        $totalTransaksi = (int)$this->db->query('SELECT COUNT(*) FROM transaksi')->fetchColumn();
        $totalKategoriBawaan = (int)$this->db->query('SELECT COUNT(*) FROM kategori WHERE is_bawaan = 1')->fetchColumn();
        $totalAnggaran = (int)$this->db->query('SELECT COUNT(*) FROM anggaran')->fetchColumn();
        $totalTarget = (int)$this->db->query('SELECT COUNT(*) FROM target_tabungan')->fetchColumn();
        $nominalTransaksi = (float)$this->db->query('SELECT COALESCE(SUM(jumlah), 0) FROM transaksi')->fetchColumn();

        $perProfilRows = $this->db->query(
            "SELECT profil, COUNT(*) AS jumlah
             FROM akun
             WHERE peran = 'PENGGUNA'
             GROUP BY profil"
        )->fetchAll();

        $perProfil = [
            'PELAJAR_REMAJA' => 0,
            'MAHASISWA_KOS'  => 0,
            'UMKM'           => 0,
        ];
        foreach ($perProfilRows as $r) {
            if (isset($perProfil[$r['profil']])) {
                $perProfil[$r['profil']] = (int)$r['jumlah'];
            }
        }

        // Tren transaksi 6 bulan terakhir secara global (FR-017)
        $tren = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -{$i} months");
            $bln = (int)date('n', $ts);
            $thn = (int)date('Y', $ts);
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM transaksi WHERE MONTH(tanggal) = :b AND YEAR(tanggal) = :t'
            );
            $stmt->execute([':b' => $bln, ':t' => $thn]);
            $tren[] = [
                'label'  => substr(NAMA_BULAN[$bln], 0, 3) . ' ' . $thn,
                'jumlah' => (int)$stmt->fetchColumn(),
            ];
        }

        return [
            'total_pengguna'        => $totalPengguna,
            'pengguna_aktif'        => $penggunaAktif,
            'pengguna_nonaktif'     => $totalPengguna - $penggunaAktif,
            'total_transaksi'       => $totalTransaksi,
            'total_kategori_bawaan' => $totalKategoriBawaan,
            'total_anggaran'        => $totalAnggaran,
            'total_target'          => $totalTarget,
            'nominal_transaksi'     => $nominalTransaksi,
            'per_profil'            => $perProfil,
            'tren_transaksi'        => $tren,
        ];
    }
}
