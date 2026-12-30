<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$db = Database::getConnection();
$messages = [];
$errors = [];

function get_kat_id(PDO $db, string $nama, string $profilTarget, string $jenis): ?string
{
    $stmt = $db->prepare(
        'SELECT id FROM kategori WHERE nama = :nama AND profil_target = :profil AND jenis = :jenis AND is_bawaan = 1 LIMIT 1'
    );
    $stmt->execute([':nama' => $nama, ':profil' => $profilTarget, ':jenis' => $jenis]);
    $val = $stmt->fetchColumn();
    return $val ? (string)$val : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $db->beginTransaction();

        // 1. Akun Admin
        $adminEmail = 'admin@finara.local';
        $cekAdmin = $db->prepare('SELECT id FROM akun WHERE email = :email LIMIT 1');
        $cekAdmin->execute([':email' => $adminEmail]);
        if (!$cekAdmin->fetch()) {
            $adminId = generate_uuid();
            $db->prepare(
                'INSERT INTO akun (id, nama, email, kata_sandi_hash, peran, profil, aktif)
                 VALUES (:id, :nama, :email, :hash, :peran, NULL, 1)'
            )->execute([
                ':id'    => $adminId,
                ':nama'  => 'Administrator Finara',
                ':email' => $adminEmail,
                ':hash'  => password_hash('Admin123!', PASSWORD_BCRYPT),
                ':peran' => 'ADMIN',
            ]);
            $messages[] = 'Akun Admin berhasil dibuat: admin@finara.local / Admin123!';
        } else {
            $messages[] = 'Akun Admin sudah tersedia (admin@finara.local).';
        }

        // 2. Akun Demo Pengguna (Mahasiswa / Anak Kos)
        $demoEmail = 'mahasiswa@finara.local';
        $cekDemo = $db->prepare('SELECT id FROM akun WHERE email = :email LIMIT 1');
        $cekDemo->execute([':email' => $demoEmail]);
        $existingDemo = $cekDemo->fetch();

        if (!$existingDemo) {
            $demoId = generate_uuid();
            $db->prepare(
                'INSERT INTO akun (id, nama, email, kata_sandi_hash, peran, profil, aktif)
                 VALUES (:id, :nama, :email, :hash, :peran, :profil, 1)'
            )->execute([
                ':id'     => $demoId,
                ':nama'   => 'Ageng Demo',
                ':email'  => $demoEmail,
                ':hash'   => password_hash('Finara123!', PASSWORD_BCRYPT),
                ':peran'  => 'PENGGUNA',
                ':profil' => 'MAHASISWA_KOS',
            ]);

            $katKiriman = get_kat_id($db, 'Kiriman Orang Tua', 'MAHASISWA_KOS', 'PEMASUKAN');
            $katPartTime = get_kat_id($db, 'Penghasilan Part-time', 'MAHASISWA_KOS', 'PEMASUKAN');
            $katMakan = get_kat_id($db, 'Makan & Minum', 'MAHASISWA_KOS', 'PENGELUARAN');
            $katKos = get_kat_id($db, 'Sewa Kos', 'MAHASISWA_KOS', 'PENGELUARAN');
            $katListrik = get_kat_id($db, 'Listrik & Air', 'MAHASISWA_KOS', 'PENGELUARAN');
            $katTransport = get_kat_id($db, 'Transportasi', 'MAHASISWA_KOS', 'PENGELUARAN');
            $katInternet = get_kat_id($db, 'Internet & Langganan', 'MAHASISWA_KOS', 'PENGELUARAN');
            $katKuliah = get_kat_id($db, 'Kebutuhan Kuliah', 'MAHASISWA_KOS', 'PENGELUARAN');

            $bulanIni = (int)date('n');
            $tahunIni = (int)date('Y');
            $prevTs = strtotime(date('Y-m-01') . ' -1 month');
            $blnLaluYm = date('Y-m', $prevTs);
            $blnIniYm = date('Y-m');

            $txInsert = $db->prepare(
                'INSERT INTO transaksi (id, id_pengguna, id_kategori, jenis, jumlah, tanggal, catatan)
                 VALUES (:id, :uid, :kat, :jenis, :jumlah, :tgl, :catatan)'
            );

            $sampleTx = [
                [$katKiriman, 'PEMASUKAN', 2000000, $blnLaluYm . '-01', 'Kiriman bulanan orang tua'],
                [$katKos, 'PENGELUARAN', 650000, $blnLaluYm . '-03', 'Bayar kos bulan lalu'],
                [$katMakan, 'PENGELUARAN', 620000, $blnLaluYm . '-15', 'Total makan bulan lalu'],
                [$katListrik, 'PENGELUARAN', 100000, $blnLaluYm . '-18', 'Token listrik kos'],
                [$katTransport, 'PENGELUARAN', 150000, $blnLaluYm . '-20', 'Bensin dan parkir'],
                [$katInternet, 'PENGELUARAN', 110000, $blnLaluYm . '-22', 'Paket internet bulanan'],
                [$katKiriman, 'PEMASUKAN', 2200000, $blnIniYm . '-01', 'Kiriman orang tua'],
                [$katPartTime, 'PEMASUKAN', 450000, $blnIniYm . '-06', 'Fee proyek web kecil'],
                [$katKos, 'PENGELUARAN', 650000, $blnIniYm . '-02', 'Sewa kos bulan ini'],
                [$katMakan, 'PENGELUARAN', 350000, $blnIniYm . '-05', 'Belanja makan minggu 1-2'],
                [$katMakan, 'PENGELUARAN', 340000, $blnIniYm . '-12', 'Makan harian dan kopi'],
                [$katListrik, 'PENGELUARAN', 105000, $blnIniYm . '-10', 'Token listrik'],
                [$katTransport, 'PENGELUARAN', 135000, $blnIniYm . '-11', 'Isi bensin dan ojek'],
                [$katKuliah, 'PENGELUARAN', 95000, $blnIniYm . '-14', 'Print laporan RPL'],
            ];

            foreach ($sampleTx as $tx) {
                if (!$tx[0]) continue;
                $txInsert->execute([
                    ':id'      => generate_uuid(),
                    ':uid'     => $demoId,
                    ':kat'     => $tx[0],
                    ':jenis'   => $tx[1],
                    ':jumlah'  => $tx[2],
                    ':tgl'     => $tx[3],
                    ':catatan' => $tx[4],
                ]);
            }

            $angInsert = $db->prepare(
                'INSERT INTO anggaran (id, id_pengguna, id_kategori, bulan, tahun, batas_jumlah)
                 VALUES (:id, :uid, :kat, :bln, :thn, :batas)'
            );
            if ($katMakan) {
                $angInsert->execute([':id' => generate_uuid(), ':uid' => $demoId, ':kat' => $katMakan, ':bln' => $bulanIni, ':thn' => $tahunIni, ':batas' => 800000]);
            }
            if ($katTransport) {
                $angInsert->execute([':id' => generate_uuid(), ':uid' => $demoId, ':kat' => $katTransport, ':bln' => $bulanIni, ':thn' => $tahunIni, ':batas' => 250000]);
            }
            if ($katInternet) {
                $angInsert->execute([':id' => generate_uuid(), ':uid' => $demoId, ':kat' => $katInternet, ':bln' => $bulanIni, ':thn' => $tahunIni, ':batas' => 150000]);
            }

            $targetId = generate_uuid();
            $db->prepare(
                'INSERT INTO target_tabungan (id, id_pengguna, nama, target_jumlah, tanggal_target)
                 VALUES (:id, :uid, :nama, :target, :tgl)'
            )->execute([
                ':id'     => $targetId,
                ':uid'    => $demoId,
                ':nama'   => 'Upgrade SSD & RAM Laptop',
                ':target' => 1200000,
                ':tgl'    => date('Y-m-d', strtotime('+60 days')),
            ]);
            $db->prepare('INSERT INTO setoran_tabungan (id, id_target, jumlah, tanggal) VALUES (:id, :tid, :jml, :tgl)')
               ->execute([':id' => generate_uuid(), ':tid' => $targetId, ':jml' => 300000, ':tgl' => $blnLaluYm . '-25']);
            $db->prepare('INSERT INTO setoran_tabungan (id, id_target, jumlah, tanggal) VALUES (:id, :tid, :jml, :tgl)')
               ->execute([':id' => generate_uuid(), ':tid' => $targetId, ':jml' => 250000, ':tgl' => $blnIniYm . '-08']);

            $db->prepare(
                'INSERT INTO pengingat_tagihan (id, id_pengguna, nama, jumlah, tanggal_jatuh_tempo, berulang, aktif)
                 VALUES (:id, :uid, :nama, :jml, :tgl, 1, 1)'
            )->execute([
                ':id'   => generate_uuid(),
                ':uid'  => $demoId,
                ':nama' => 'Langganan Internet Kos',
                ':jml'  => 110000,
                ':tgl'  => date('Y-m-d', strtotime('+2 days')),
            ]);
            $db->prepare(
                'INSERT INTO pengingat_tagihan (id, id_pengguna, nama, jumlah, tanggal_jatuh_tempo, berulang, aktif)
                 VALUES (:id, :uid, :nama, :jml, :tgl, 1, 1)'
            )->execute([
                ':id'   => generate_uuid(),
                ':uid'  => $demoId,
                ':nama' => 'Sewa Kos Bulan Depan',
                ':jml'  => 650000,
                ':tgl'  => date('Y-m-d', strtotime('+16 days')),
            ]);

            $db->prepare(
                'INSERT INTO notifikasi (id, id_pengguna, jenis, pesan, sudah_dibaca)
                 VALUES (:id, :uid, :jenis, :pesan, 0)'
            )->execute([
                ':id'    => generate_uuid(),
                ':uid'   => $demoId,
                ':jenis' => 'PERINGATAN_ANGGARAN',
                ':pesan' => 'Peringatan: Anggaran Makan & Minum hampir habis (86.3% terpakai, Rp 690.000 dari Rp 800.000).',
            ]);

            $messages[] = 'Akun Demo Mahasiswa berhasil dibuat: mahasiswa@finara.local / Finara123!';
        } else {
            $messages[] = 'Akun Demo Mahasiswa sudah tersedia (mahasiswa@finara.local).';
        }

        // 3. Akun Demo Pelajar & UMKM
        foreach ([
            ['nama' => 'Talitha Pelajar', 'email' => 'pelajar@finara.local', 'profil' => 'PELAJAR_REMAJA'],
            ['nama' => 'Bima UMKM Kopi', 'email' => 'umkm@finara.local', 'profil' => 'UMKM'],
        ] as $extra) {
            $cek = $db->prepare('SELECT id FROM akun WHERE email = :email LIMIT 1');
            $cek->execute([':email' => $extra['email']]);
            if (!$cek->fetch()) {
                $db->prepare(
                    'INSERT INTO akun (id, nama, email, kata_sandi_hash, peran, profil, aktif)
                     VALUES (:id, :nama, :email, :hash, :peran, :profil, 1)'
                )->execute([
                    ':id'     => generate_uuid(),
                    ':nama'   => $extra['nama'],
                    ':email'  => $extra['email'],
                    ':hash'   => password_hash('Finara123!', PASSWORD_BCRYPT),
                    ':peran'  => 'PENGGUNA',
                    ':profil' => $extra['profil'],
                ]);
                $messages[] = 'Akun Demo ' . $extra['profil'] . ' dibuat: ' . $extra['email'] . ' / Finara123!';
            }
        }

        $db->commit();
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $errors[] = 'Gagal membuat akun demo: ' . $ex->getMessage();
    }
}

$akunCount = (int)$db->query('SELECT COUNT(*) FROM akun')->fetchColumn();
$katCount = (int)$db->query('SELECT COUNT(*) FROM kategori WHERE is_bawaan = 1')->fetchColumn();

$authTitle = 'Setup Awal';
$authBenefit = 'Siapkan akun Admin dan akun demo di database lokal MySQL.';
$authWide = true;
require_once __DIR__ . '/includes/auth_head.php';
?>

<h1 class="auth-title">Setup Awal Database</h1>
<p class="auth-subtitle">Buat akun Admin serta data sampel Mahasiswa, Pelajar, dan UMKM.</p>

<div class="alert alert-info">
    <span class="alert-inner">
        <?= finara_icon('info', 16, 'alert-ico') ?>
        <span>Status DB: <strong><?= $katCount ?></strong> kategori bawaan &middot; <strong><?= $akunCount ?></strong> akun terdaftar.</span>
    </span>
</div>

<?php foreach ($messages as $m): ?>
    <div class="alert alert-success">
        <span class="alert-inner">
            <?= finara_icon('check_circle', 16, 'alert-ico') ?>
            <span><?= e($m) ?></span>
        </span>
    </div>
<?php endforeach; ?>

<?php foreach ($errors as $er): ?>
    <div class="alert alert-danger">
        <span class="alert-inner">
            <?= finara_icon('alert_triangle', 16, 'alert-ico') ?>
            <span><?= e($er) ?></span>
        </span>
    </div>
<?php endforeach; ?>

<table class="cred-table mb-2">
    <thead>
        <tr>
            <th>Peran / Profil</th>
            <th>Email</th>
            <th>Kata Sandi</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="fw-600">Admin</td>
            <td>admin@finara.local</td>
            <td class="tabular">Admin123!</td>
        </tr>
        <tr>
            <td class="fw-600">Mahasiswa (data sampel)</td>
            <td>mahasiswa@finara.local</td>
            <td class="tabular">Finara123!</td>
        </tr>
        <tr>
            <td class="fw-600">Pelajar / Remaja</td>
            <td>pelajar@finara.local</td>
            <td class="tabular">Finara123!</td>
        </tr>
        <tr>
            <td class="fw-600">Pelaku UMKM</td>
            <td>umkm@finara.local</td>
            <td class="tabular">Finara123!</td>
        </tr>
    </tbody>
</table>

<form method="post" class="form-stack mt-2">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-primary btn-block">
        <?= finara_icon('check', 16) ?>
        <span>Buat Akun Admin &amp; Data Demo</span>
    </button>
    <a href="<?= e(url('login.php')) ?>" class="btn btn-secondary btn-block">
        <span>Lanjut ke Halaman Login</span>
        <?= finara_icon('arrow_right', 16) ?>
    </a>
</form>

<p class="small text-soft mt-2 mb-0 text-center">Hapus <code>setup.php</code> bila aplikasi nantinya dipasang ke server publik.</p>

<?php require_once __DIR__ . '/includes/auth_foot.php'; ?>
