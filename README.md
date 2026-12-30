# FINARA (Financial Insight, Notes, Analysis & Reporting Assistant)

FINARA adalah aplikasi web manajemen keuangan pribadi dan UMKM berbasis **Native PHP** dan **MySQL / MariaDB**. Aplikasi ini dirancang untuk membantu tiga profil pengguna utama, yaitu **Pelajar / Remaja**, **Mahasiswa / Anak Kos**, dan **Pelaku UMKM**, dalam mencatat transaksi harian, menjaga batas anggaran bulanan dengan peringatan otomatis di ambang 80%, memantau target tabungan dan tagihan rutin, serta mengunduh laporan bulanan dalam format PDF maupun CSV.

---

## Teknologi yang Digunakan

- **Backend:** Native PHP (OOP dengan arsitektur class terpisah, PDO Prepared Statements, Bcrypt password hashing, proteksi CSRF, dan isolasi data per akun)
- **Database:** MySQL / MariaDB (9 tabel relasional + 2 view ringkasan)
- **Frontend:** HTML5, CSS3 (design tokens CSS variables, responsif HP/tablet/desktop, View Transitions), Vanilla JavaScript (Fetch partial update, AJAX, dropdown & kalender kustom, formatter nominal Rupiah otomatis)
- **Visualisasi & Ekspor:** Chart.js 4 untuk grafik keuangan, generator PDF 1.4 bawaan PHP (`SimplePdfReport.php`) tanpa pustaka pihak ketiga, dan ekspor CSV UTF-8 BOM

---

## Fitur Utama

1. **Autentikasi & Multi-Profil:** Daftar, masuk, lupa kata sandi (token SHA-256 berlaku 60 menit), dan pemilihan profil (Pelajar, Mahasiswa/Anak Kos, UMKM) yang langsung menyiapkan kategori bawaan.
2. **Dashboard Ringkas:** Menampilkan sisa dana, pemasukan, pengeluaran, batas pengeluaran harian, pos pengeluaran terbesar, saran sesuai profil, grafik tren & per kategori, 5 transaksi terbaru, status anggaran, tagihan terdekat, serta progres tabungan.
3. **Pencatatan Transaksi:** Popup catat cepat dengan format ribuan otomatis, pengelompokan daftar per tanggal, serta filter langsung (pencarian, jenis, kategori, rentang tanggal).
4. **Anggaran Bulanan & Peringatan 80%:** Memantau pemakaian per kategori pengeluaran dengan penanda ambang 80% dan notifikasi otomatis saat mencapai 80% (Hampir habis) atau 100% (Melewati batas).
5. **Target Tabungan:** Membuat target dengan tenggat tanggal, mencatat setoran bertahap, melihat persentase progres, serta riwayat setoran.
6. **Pengingat Tagihan Rutin:** Mendukung tagihan bulanan maupun sekali bayar, notifikasi otomatis sejak H-3 jatuh tempo, serta aksi tandai lunas.
7. **Laporan & Ekspor:** Rekap bulanan yang dapat diunduh sebagai PDF A4 siap cetak, CSV untuk Excel, atau dicetak langsung lewat mode print bersih.
8. **Panel Administrator:** Memantau statistik sistem, mengaktifkan atau menonaktifkan akun pengguna, serta mengelola kategori bawaan per profil.

---

## Struktur Folder Proyek (49 File)

```text
finara-php/
├── README.md                              # Dokumentasi proyek & panduan instalasi
├── index.php                              # Landing page utama aplikasi
├── login.php                              # Halaman masuk akun (pengguna & admin)
├── register.php                           # Halaman pendaftaran akun & pilihan profil
├── forgot_password.php                    # Permintaan tautan reset kata sandi
├── reset_password.php                     # Pengaturan kata sandi baru memakai token
├── logout.php                             # Proses keluar & hapus sesi login
├── setup.php                              # Pembentuk akun Admin & data demo lokal
│
├── dashboard.php                          # Halaman ringkasan keuangan & grafik utama
├── transaksi.php                          # Daftar transaksi per tanggal, filter, & CRUD
├── anggaran.php                           # Manajemen batas anggaran bulanan (ambang 80%)
├── tabungan.php                           # Manajemen target tabungan & riwayat setoran
├── tagihan.php                            # Pengingat tagihan rutin & tandai lunas
├── laporan.php                            # Rekap bulanan, cetak, & ekspor PDF / CSV
├── notifikasi.php                         # Pusat notifikasi anggaran & tagihan per hari
├── kategori.php                           # Manajemen kategori pribadi & daftar bawaan
├── profil.php                             # Ubah data diri, kata sandi, & hapus akun
│
├── admin/                                 # Halaman khusus Administrator
│   ├── index.php                          # Dashboard statistik sistem & grafik admin
│   ├── pengguna.php                       # Kelola daftar pengguna (aktif / nonaktif)
│   └── kategori.php                       # Kelola kategori bawaan per profil
│
├── assets/                                # Aset tampilan, interaksi, font, & gambar
│   ├── css/
│   │   ├── style.css                      # Stylesheet utama aplikasi, auth, & admin
│   │   └── landing.css                    # Stylesheet khusus landing page
│   ├── js/
│   │   ├── app.js                         # Logika interaksi UI, AJAX, modal, kalender, & Rupiah
│   │   └── landing.js                     # Interaksi navbar kaca, drawer HP, & animasi scroll
│   ├── fonts/
│   │   └── README.txt                     # Panduan menaruh file woff2 IBM Plex Sans lokal
│   └── images/
│       ├── hero-dashboard.png             # Tangkapan layar utama dashboard (landing page)
│       ├── fitur-transaksi.png            # Tangkapan layar fitur transaksi
│       ├── fitur-anggaran.png             # Tangkapan layar fitur anggaran 80%
│       └── fitur-tagihan-laporan.png      # Tangkapan layar fitur tagihan & laporan
│
├── classes/                               # Lapisan logika bisnis berbasis OOP (11 class)
│   ├── Akun.php                           # Class induk autentikasi (login, logout, getById)
│   ├── Pengguna.php                       # Turunan Akun untuk registrasi, profil, reset sandi, hapus akun
│   ├── Admin.php                          # Turunan Akun untuk statistik & kelola akun/kategori bawaan
│   ├── Transaksi.php                      # Validasi, CRUD transaksi, ringkasan, grafik, insight, laporan
│   ├── Anggaran.php                       # CRUD anggaran, hitung terpakai, & cek peringatan 80%
│   ├── Kategori.php                       # Akses & CRUD kategori bawaan maupun pribadi
│   ├── TargetTabungan.php                 # CRUD target tabungan & hitung persentase progres
│   ├── SetoranTabungan.php                # Pencatatan & penghapusan setoran tabungan
│   ├── PengingatTagihan.php               # CRUD tagihan, tandai lunas, & cek jatuh tempo H-3
│   ├── Notifikasi.php                     # Pembuatan, pembacaan, hitung belum dibaca, & hapus notifikasi
│   └── SimplePdfReport.php                # Generator dokumen PDF 1.4 A4 murni PHP
│
├── config/                                # Konfigurasi aplikasi & koneksi database
│   ├── config.php                         # Konstanta DB, sesi, CSRF, autoloader, & fungsi bantuan
│   └── database.php                       # Koneksi PDO singleton ke MySQL / MariaDB
│
├── database/                              # Skema & seed awal database
│   └── finara_mysql.sql                   # DDL 9 tabel, 2 view, & seed kategori bawaan per profil
│
└── includes/                              # Komponen template bersama & proteksi akses
    ├── auth.php                           # Pengecekan login & peran (require_login, require_user, require_admin)
    ├── header.php                         # Pembuka HTML aplikasi, sidebar, topbar, & pesan alert
    ├── footer.php                         # Navigasi bawah HP, bottom sheet, modal Catat, konfirmasi, & toast
    ├── auth_head.php                      # Pembuka HTML & panel kiri hijau untuk halaman auth
    ├── auth_foot.php                      # Penutup HTML & pemuat app.js untuk halaman auth
    └── icons.php                          # Logo FINARA & kumpulan ikon garis SVG seragam
```

---

## Penjelasan Fungsi Setiap Folder

### 1. Folder Root (`finara-php/`)
Berisi halaman utama yang diakses langsung oleh pengguna melalui browser. Pemisahan halaman per modul membuat alur kode pendek dan mudah dilacak saat perbaikan bug.
- **Halaman publik & autentikasi:** `index.php`, `login.php`, `register.php`, `forgot_password.php`, `reset_password.php`, `logout.php`, dan `setup.php`.
- **Halaman fitur pengguna:** `dashboard.php`, `transaksi.php`, `anggaran.php`, `tabungan.php`, `tagihan.php`, `laporan.php`, `notifikasi.php`, `kategori.php`, dan `profil.php`.

### 2. Folder `admin/`
Menampung halaman yang hanya dapat dibuka oleh akun dengan peran `ADMIN` (dijaga fungsi `require_admin()` di `includes/auth.php`).
- `admin/index.php`: Menampilkan total pengguna, transaksi, nominal akumulasi, kategori bawaan, grafik tren 6 bulan, dan sebaran profil.
- `admin/pengguna.php`: Mencari akun pengguna berdasarkan nama/email/profil serta mengaktifkan atau menonaktifkan akses akun via AJAX.
- `admin/kategori.php`: Menambah, mengubah, dan menghapus kategori bawaan yang otomatis tersedia bagi profil Pelajar, Mahasiswa/Anak Kos, UMKM, atau Semua Profil.

### 3. Folder `assets/`
Menyimpan seluruh file statis untuk tampilan dan interaksi di sisi browser agar terpisah dari logika PHP.
- `assets/css/`: Memisahkan tampilan aplikasi (`style.css`) dan tampilan landing page (`landing.css`) sehingga halaman depan tetap ringan.
- `assets/js/`: Memisahkan interaksi aplikasi (`app.js` berisi modal focus trap, AJAX, prefetch aman, fetch filter tanpa reload, dropdown & kalender kustom, serta formatter nominal Rupiah) dan interaksi landing page (`landing.js`).
- `assets/fonts/`: Tempat menyimpan file font lokal `IBM Plex Sans` (`400`, `500`, `600`) untuk pemakaian offline.
- `assets/images/`: Menyimpan gambar tangkapan layar aplikasi yang ditampilkan pada landing page.

### 4. Folder `classes/`
Menyimpan logika bisnis dan akses database memakai pendekatan **Object-Oriented Programming (OOP)**. Semua class dimuat otomatis oleh `spl_autoload_register` di `config/config.php`.
- **Pewarisan Akun:** `Akun.php` menjadi class induk abstrak yang diturunkan ke `Pengguna.php` dan `Admin.php`.
- **Transaksi & Analitik:** `Transaksi.php` menangani validasi, CRUD, perhitungan ringkasan bulanan, data grafik, insight berbasis aturan, batas harian, dan rekap laporan.
- **Kontrol & Pengingat:** `Anggaran.php` memicu notifikasi otomatis melalui `Notifikasi.php` saat pengeluaran kategori mencapai 80% atau lebih. `PengingatTagihan.php` mengecek tagihan mendekati jatuh tempo (H-3) dan menggeser jadwal bulanan saat ditandai lunas.
- **Tabungan & Kategori:** `TargetTabungan.php` berelasi komposisi dengan `SetoranTabungan.php` untuk menghitung progres tabungan. `Kategori.php` memisahkan akses kategori bawaan dan pribadi.
- **Laporan PDF:** `SimplePdfReport.php` menyusun file PDF A4 langsung dari PHP tanpa instalasi library eksternal.

### 5. Folder `config/`
Pusat pengaturan global proyek agar mudah dipindahkan antar perangkat.
- `config/config.php`: Menyimpan kredensial database, pengaturan sesi cookie aman, proteksi CSRF (`csrf_token`, `csrf_field`, `require_csrf`), format Rupiah (`rupiah`), format tanggal Indonesia (`format_tanggal_id`), konversi input nominal (`parse_nominal`), dan autoloader class.
- `config/database.php`: Mengelola koneksi tunggal (**Singleton**) ke MySQL menggunakan PDO dengan prepared statements agar aman dari SQL Injection.

### 6. Folder `database/`
Menyimpan `finara_mysql.sql` berisi struktur database lengkap:
- **9 Tabel:** `akun`, `kategori`, `transaksi`, `anggaran`, `target_tabungan`, `setoran_tabungan`, `pengingat_tagihan`, `notifikasi`, dan `reset_password_tokens`.
- **2 View:** `v_ringkasan_bulanan` dan `v_progres_tabungan`.
- **Seed Awal:** Data kategori bawaan siap pakai untuk profil Pelajar/Remaja, Mahasiswa/Anak Kos, UMKM, dan Semua Profil.

### 7. Folder `includes/`
Menyimpan potongan template bersama dan penjaga hak akses agar tidak terjadi duplikasi kode di banyak halaman.
- `includes/auth.php`: Memastikan sesi masih valid dan akun berstatus aktif di database melalui `require_login()`, `require_user()`, dan `require_admin()`.
- `includes/header.php` & `includes/footer.php`: Kerangka utama halaman setelah login (sidebar, topbar kaca, navigasi bawah HP, bottom sheet menu, popup Catat Transaksi, konfirmasi hapus, dan toast).
- `includes/auth_head.php` & `includes/auth_foot.php`: Kerangka khusus halaman sebelum login (Masuk, Daftar, Lupa Sandi, Reset Sandi, Setup).
- `includes/icons.php`: Fungsi `finara_logo()` dan `finara_icon()` yang merender logo serta ikon garis SVG konsisten.

---

## Alur Singkat Cara Kerja Aplikasi (Bahan Presentasi)

1. Pengguna membuka halaman aplikasi (misalnya `dashboard.php` atau `transaksi.php`).
2. Baris awal halaman memuat `config/config.php` (sesi, helper, autoloader) lalu memanggil `require_user()` dari `includes/auth.php` untuk memastikan pengguna sudah login dan akunnya aktif.
3. Halaman memanggil class terkait di folder `classes/` (misalnya `Transaksi`, `Anggaran`, `Notifikasi`) yang berkomunikasi dengan MySQL lewat `config/database.php`.
4. Ketika pengguna menyimpan pengeluaran baru melalui popup Catat, `Transaksi::tambah()` memvalidasi input, menyimpan data ke tabel `transaksi`, lalu memanggil `Anggaran::cekPeringatan()` untuk mengecek apakah kategori tersebut menyentuh 80% batas bulanan. Jika ya, `Notifikasi::buat()` mencatat peringatan baru.
5. Halaman menyisipkan `includes/header.php` dan `includes/footer.php` untuk menampilkan antarmuka lengkap bersama `assets/css/style.css` dan `assets/js/app.js`.

---

## Cara Instalasi Lokal (XAMPP / Laragon)

1. Salin folder `finara-php` ke `C:\xampp\htdocs\` (XAMPP) atau `www\` (Laragon).
2. Jalankan layanan **Apache** dan **MySQL**.
3. Buka **phpMyAdmin**, lalu impor file `database/finara_mysql.sql`.
4. Sesuaikan pengaturan koneksi di `config/config.php` jika username atau password MySQL berbeda (bawaan: host `127.0.0.1`, user `root`, password kosong, database `finara_db`).
5. Buka `http://localhost/finara-php/setup.php` lalu klik tombol **Buat Akun Admin & Data Demo** untuk mengisi akun pengujian:
   - **Admin:** `admin@finara.local` / `Admin123!`
   - **Mahasiswa / Anak Kos (data sampel):** `mahasiswa@finara.local` / `Finara123!`
   - **Pelajar / Remaja:** `pelajar@finara.local` / `Finara123!`
   - **Pelaku UMKM:** `umkm@finara.local` / `Finara123!`
6. Buka `http://localhost/finara-php/` untuk melihat landing page atau `http://localhost/finara-php/login.php` untuk masuk.

### Menjalankan dengan PHP Built-in Server

```bash
cd finara-php
php -S localhost:8000
```

---

## Penyesuaian Opsional (Font Offline & Screenshot Asli)

- **Font Offline:** Letakkan `ibm-plex-sans-400.woff2`, `ibm-plex-sans-500.woff2`, dan `ibm-plex-sans-600.woff2` di `assets/fonts/`. Jika belum tersedia, aplikasi otomatis memakai Google Fonts dengan fallback font sistem.
- **Screenshot Landing Page:** Timpa 4 file PNG di `assets/images/` (`hero-dashboard.png`, `fitur-transaksi.png`, `fitur-anggaran.png`, `fitur-tagihan-laporan.png`) dengan tangkapan layar asli dari browser Anda.
