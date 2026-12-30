<?php
declare(strict_types=1);

class Transaksi
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getConnection();
    }

    public function validasi(array $data, string $idPengguna, string $profil): array
    {
        $jenis = strtoupper(trim((string)($data['jenis'] ?? '')));
        $idKategori = trim((string)($data['id_kategori'] ?? ''));
        $jumlah = parse_nominal($data['jumlah'] ?? 0);
        $tanggal = trim((string)($data['tanggal'] ?? ''));
        $catatan = trim((string)($data['catatan'] ?? ''));

        if ($jenis !== 'PEMASUKAN' && $jenis !== 'PENGELUARAN') {
            return ['ok' => false, 'message' => 'Pilih jenis transaksi (Pemasukan atau Pengeluaran).'];
        }
        if ($jumlah <= 0) {
            return ['ok' => false, 'message' => 'Nominal transaksi harus lebih besar dari Rp 0.'];
        }
        if (!is_valid_date($tanggal)) {
            return ['ok' => false, 'message' => 'Tanggal transaksi tidak valid.'];
        }
        if ($idKategori === '') {
            return ['ok' => false, 'message' => 'Kategori wajib dipilih.'];
        }

        $katModel = new Kategori($this->db);
        $kat = $katModel->getById($idKategori);
        if (!$kat || !$katModel->dapatDiaksesPengguna($idKategori, $idPengguna, $profil)) {
            return ['ok' => false, 'message' => 'Kategori tidak ditemukan atau tidak sesuai profil Anda.'];
        }
        if ($kat['jenis'] !== $jenis) {
            return ['ok' => false, 'message' => 'Kategori tidak cocok dengan jenis transaksi yang dipilih.'];
        }

        return [
            'ok'   => true,
            'data' => [
                'jenis'       => $jenis,
                'id_kategori' => $idKategori,
                'jumlah'      => $jumlah,
                'tanggal'     => $tanggal,
                'catatan'     => $catatan === '' ? null : substr($catatan, 0, 500),
            ],
        ];
    }

    // Sesuai Sequence Diagram: tambah() -> validasi() -> simpan -> opt[PENGELUARAN] cekPeringatan()
    public function tambah(array $input, string $idPengguna, string $profil): array
    {
        $val = $this->validasi($input, $idPengguna, $profil);
        if (!$val['ok']) {
            return $val;
        }
        $d = $val['data'];

        $id = generate_uuid();
        $stmt = $this->db->prepare(
            'INSERT INTO transaksi (id, id_pengguna, id_kategori, jenis, jumlah, tanggal, catatan)
             VALUES (:id, :uid, :kat, :jenis, :jumlah, :tanggal, :catatan)'
        );
        $stmt->execute([
            ':id'      => $id,
            ':uid'     => $idPengguna,
            ':kat'     => $d['id_kategori'],
            ':jenis'   => $d['jenis'],
            ':jumlah'  => $d['jumlah'],
            ':tanggal' => $d['tanggal'],
            ':catatan' => $d['catatan'],
        ]);

        $peringatan = null;
        if ($d['jenis'] === 'PENGELUARAN') {
            $bulan = (int)date('n', strtotime($d['tanggal']));
            $tahun = (int)date('Y', strtotime($d['tanggal']));
            $anggaranModel = new Anggaran($this->db);
            $peringatan = $anggaranModel->cekPeringatan($idPengguna, $d['id_kategori'], $bulan, $tahun);
        }

        return [
            'ok'         => true,
            'id'         => $id,
            'message'    => 'Transaksi berhasil disimpan.',
            'peringatan' => $peringatan,
        ];
    }

    public function ubah(string $id, array $input, string $idPengguna, string $profil): array
    {
        $val = $this->validasi($input, $idPengguna, $profil);
        if (!$val['ok']) {
            return $val;
        }
        $d = $val['data'];

        $cek = $this->db->prepare('SELECT id FROM transaksi WHERE id = :id AND id_pengguna = :uid LIMIT 1');
        $cek->execute([':id' => $id, ':uid' => $idPengguna]);
        if (!$cek->fetch()) {
            return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE transaksi
             SET id_kategori = :kat, jenis = :jenis, jumlah = :jumlah, tanggal = :tanggal, catatan = :catatan
             WHERE id = :id AND id_pengguna = :uid'
        );
        $stmt->execute([
            ':kat'     => $d['id_kategori'],
            ':jenis'   => $d['jenis'],
            ':jumlah'  => $d['jumlah'],
            ':tanggal' => $d['tanggal'],
            ':catatan' => $d['catatan'],
            ':id'      => $id,
            ':uid'     => $idPengguna,
        ]);

        $peringatan = null;
        if ($d['jenis'] === 'PENGELUARAN') {
            $bulan = (int)date('n', strtotime($d['tanggal']));
            $tahun = (int)date('Y', strtotime($d['tanggal']));
            $anggaranModel = new Anggaran($this->db);
            $peringatan = $anggaranModel->cekPeringatan($idPengguna, $d['id_kategori'], $bulan, $tahun);
        }

        return [
            'ok'         => true,
            'message'    => 'Transaksi berhasil diperbarui.',
            'peringatan' => $peringatan,
        ];
    }

    public function hapus(string $id, string $idPengguna): array
    {
        $stmt = $this->db->prepare('DELETE FROM transaksi WHERE id = :id AND id_pengguna = :uid');
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
        }
        return ['ok' => true, 'message' => 'Transaksi berhasil dihapus.'];
    }

    public function getById(string $id, string $idPengguna): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, k.nama AS nama_kategori
             FROM transaksi t
             INNER JOIN kategori k ON k.id = t.id_kategori
             WHERE t.id = :id AND t.id_pengguna = :uid
             LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':uid' => $idPengguna]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function cari(string $idPengguna, array $filter = [], int $limit = 200): array
    {
        $sql = 'SELECT t.*, k.nama AS nama_kategori
                FROM transaksi t
                INNER JOIN kategori k ON k.id = t.id_kategori
                WHERE t.id_pengguna = :uid';
        $params = [':uid' => $idPengguna];

        if (!empty($filter['tgl_mulai']) && is_valid_date($filter['tgl_mulai'])) {
            $sql .= ' AND t.tanggal >= :tgl_mulai';
            $params[':tgl_mulai'] = $filter['tgl_mulai'];
        }
        if (!empty($filter['tgl_selesai']) && is_valid_date($filter['tgl_selesai'])) {
            $sql .= ' AND t.tanggal <= :tgl_selesai';
            $params[':tgl_selesai'] = $filter['tgl_selesai'];
        }
        if (!empty($filter['jenis']) && ($filter['jenis'] === 'PEMASUKAN' || $filter['jenis'] === 'PENGELUARAN')) {
            $sql .= ' AND t.jenis = :jenis';
            $params[':jenis'] = $filter['jenis'];
        }
        if (!empty($filter['id_kategori'])) {
            $sql .= ' AND t.id_kategori = :kat';
            $params[':kat'] = $filter['id_kategori'];
        }
        if (!empty($filter['q']) && trim($filter['q']) !== '') {
            $sql .= ' AND (t.catatan LIKE :q1 OR k.nama LIKE :q2)';
            $term = '%' . trim($filter['q']) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
        }
        $sql .= ' ORDER BY t.tanggal DESC, t.dibuat_pada DESC LIMIT ' . max(1, min(1000, $limit));

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function hitungRingkasan(string $idPengguna, int $bulan, int $tahun): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN jenis = 'PEMASUKAN' THEN jumlah ELSE 0 END), 0) AS total_pemasukan,
                COALESCE(SUM(CASE WHEN jenis = 'PENGELUARAN' THEN jumlah ELSE 0 END), 0) AS total_pengeluaran,
                COUNT(*) AS jumlah_transaksi
             FROM transaksi
             WHERE id_pengguna = :uid AND MONTH(tanggal) = :bln AND YEAR(tanggal) = :thn"
        );
        $stmt->execute([':uid' => $idPengguna, ':bln' => $bulan, ':thn' => $tahun]);
        $row = $stmt->fetch();

        $pemasukan = (float)$row['total_pemasukan'];
        $pengeluaran = (float)$row['total_pengeluaran'];
        return [
            'total_pemasukan'   => $pemasukan,
            'total_pengeluaran' => $pengeluaran,
            'sisa_saldo'        => $pemasukan - $pengeluaran,
            'jumlah_transaksi'  => (int)$row['jumlah_transaksi'],
        ];
    }

    public function dataGrafik(string $idPengguna, int $bulan, int $tahun): array
    {
        // 1. Pengeluaran per kategori bulan terpilih
        $stmtKat = $this->db->prepare(
            "SELECT k.nama, COALESCE(SUM(t.jumlah), 0) AS total
             FROM transaksi t
             INNER JOIN kategori k ON k.id = t.id_kategori
             WHERE t.id_pengguna = :uid
               AND t.jenis = 'PENGELUARAN'
               AND MONTH(t.tanggal) = :bln
               AND YEAR(t.tanggal) = :thn
             GROUP BY k.id, k.nama
             ORDER BY total DESC"
        );
        $stmtKat->execute([':uid' => $idPengguna, ':bln' => $bulan, ':thn' => $tahun]);
        $perKategori = $stmtKat->fetchAll();

        // 2. Tren pemasukan & pengeluaran 6 bulan berakhir pada bulan/tahun terpilih
        $tren = [];
        $anchor = sprintf('%04d-%02d-01', $tahun, $bulan);
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime($anchor . " -{$i} months");
            $b = (int)date('n', $ts);
            $t = (int)date('Y', $ts);
            $r = $this->hitungRingkasan($idPengguna, $b, $t);
            $tren[] = [
                'label'       => substr(NAMA_BULAN[$b], 0, 3) . ' ' . $t,
                'pemasukan'   => $r['total_pemasukan'],
                'pengeluaran' => $r['total_pengeluaran'],
            ];
        }

        return [
            'per_kategori' => $perKategori,
            'tren'         => $tren,
        ];
    }

    // FR-013: Insight keuangan berbasis aturan (tanpa AI), disesuaikan profil
    public function buatInsight(string $idPengguna, string $profil, int $bulan, int $tahun): array
    {
        $now = $this->hitungRingkasan($idPengguna, $bulan, $tahun);

        $prevTs = strtotime(sprintf('%04d-%02d-01', $tahun, $bulan) . ' -1 month');
        $prevBulan = (int)date('n', $prevTs);
        $prevTahun = (int)date('Y', $prevTs);
        $prev = $this->hitungRingkasan($idPengguna, $prevBulan, $prevTahun);

        // 1. Perbandingan pengeluaran bulan ini vs bulan lalu
        $selisih = $now['total_pengeluaran'] - $prev['total_pengeluaran'];
        if ($prev['total_pengeluaran'] > 0) {
            $persenBanding = round(($selisih / $prev['total_pengeluaran']) * 100, 1);
            if ($selisih > 0) {
                $teksBanding = 'Pengeluaran naik ' . abs($persenBanding) . '% (' . rupiah($selisih) . ') dibanding ' . NAMA_BULAN[$prevBulan] . '.';
                $statusBanding = 'warning';
            } elseif ($selisih < 0) {
                $teksBanding = 'Pengeluaran turun ' . abs($persenBanding) . '% (' . rupiah(abs($selisih)) . ') dibanding ' . NAMA_BULAN[$prevBulan] . '.';
                $statusBanding = 'success';
            } else {
                $teksBanding = 'Pengeluaran sama persis dengan bulan ' . NAMA_BULAN[$prevBulan] . '.';
                $statusBanding = 'info';
            }
        } elseif ($now['total_pengeluaran'] > 0) {
            $teksBanding = 'Belum ada catatan pengeluaran pada ' . NAMA_BULAN[$prevBulan] . ' sebagai pembanding.';
            $statusBanding = 'info';
        } else {
            $teksBanding = 'Belum ada transaksi pengeluaran tercatat pada bulan ini.';
            $statusBanding = 'info';
        }

        // 2. Kategori pengeluaran terbesar
        $stmtTop = $this->db->prepare(
            "SELECT k.nama, COALESCE(SUM(t.jumlah), 0) AS total
             FROM transaksi t
             INNER JOIN kategori k ON k.id = t.id_kategori
             WHERE t.id_pengguna = :uid
               AND t.jenis = 'PENGELUARAN'
               AND MONTH(t.tanggal) = :bln
               AND YEAR(t.tanggal) = :thn
             GROUP BY k.id, k.nama
             ORDER BY total DESC
             LIMIT 1"
        );
        $stmtTop->execute([':uid' => $idPengguna, ':bln' => $bulan, ':thn' => $tahun]);
        $topKat = $stmtTop->fetch();

        if ($topKat && $now['total_pengeluaran'] > 0) {
            $porsi = round(((float)$topKat['total'] / $now['total_pengeluaran']) * 100, 1);
            $teksTop = $topKat['nama'] . ' menyerap ' . $porsi . '% pengeluaran (' . rupiah((float)$topKat['total']) . ').';
        } else {
            $teksTop = 'Catat pengeluaran agar kategori terbesar dapat dianalisis.';
        }

        // 3. Perkiraan batas pengeluaran harian sampai akhir bulan
        $jumlahHariBulan = (int)date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $hariIniBulan = (int)date('n') === $bulan && (int)date('Y') === $tahun ? (int)date('j') : 1;
        $sisaHari = max(1, ($jumlahHariBulan - $hariIniBulan) + 1);

        // Perbaikan Bug Bagian 14: selalu hitung dari sisa dana dibagi sisa hari bulan berjalan
        // agar tidak jatuh ke Rp0 saat ada pengeluaran di luar kategori anggaran.
        $sisaSaldo = max(0, $now['sisa_saldo']);
        $batasHarian = $sisaSaldo / $sisaHari;
        $teksHarian = rupiah($batasHarian) . ' per hari (' . $sisaHari . ' hari tersisa).';

        // 4. Saran berbasis aturan sesuai profil pengguna
        if ($profil === 'UMKM') {
            $margin = $now['total_pemasukan'] > 0
                ? round(($now['sisa_saldo'] / $now['total_pemasukan']) * 100, 1)
                : 0.0;
            $teksProfil = $now['sisa_saldo'] >= 0
                ? 'Laba sederhana bulan ini ' . rupiah($now['sisa_saldo']) . ' (margin ' . $margin . '%). Pisahkan modal putar dari laba bersih.'
                : 'Biaya usaha melebihi penjualan sebesar ' . rupiah(abs($now['sisa_saldo'])) . '. Evaluasi pos biaya terbesar.';
        } elseif ($profil === 'PELAJAR_REMAJA') {
            $rasioTabung = $now['total_pemasukan'] > 0
                ? round(($now['sisa_saldo'] / $now['total_pemasukan']) * 100, 1)
                : 0.0;
            $teksProfil = $rasioTabung >= 20
                ? 'Bagus! Sisa uang saku ' . $rasioTabung . '% bisa langsung disetor ke Target Tabungan.'
                : 'Usahakan menyisihkan minimal 20% uang saku ke tabungan sebelum belanja jajan.';
        } else {
            $teksProfil = $now['sisa_saldo'] >= 0
                ? 'Sisa dana bulanan ' . rupiah($now['sisa_saldo']) . '. Pastikan sewa kos, listrik, dan internet sudah dianggarkan.'
                : 'Pengeluaran melebihi kiriman bulan ini sebesar ' . rupiah(abs($now['sisa_saldo'])) . '. Prioritaskan kebutuhan makan dan kos.';
        }

        return [
            'perbandingan'     => ['teks' => $teksBanding, 'status' => $statusBanding],
            'kategori_terbesar'=> $teksTop,
            'batas_harian'     => $batasHarian,
            'teks_harian'      => $teksHarian,
            'sisa_hari'        => $sisaHari,
            'saran_profil'     => $teksProfil,
            'prev_ringkasan'   => $prev,
        ];
    }

    public function getLaporanBulanan(string $idPengguna, int $bulan, int $tahun): array
    {
        $tglMulai = sprintf('%04d-%02d-01', $tahun, $bulan);
        $tglSelesai = date('Y-m-t', strtotime($tglMulai));
        return [
            'ringkasan' => $this->hitungRingkasan($idPengguna, $bulan, $tahun),
            'transaksi' => $this->cari($idPengguna, ['tgl_mulai' => $tglMulai, 'tgl_selesai' => $tglSelesai], 1000),
            'grafik'    => $this->dataGrafik($idPengguna, $bulan, $tahun),
        ];
    }
}
