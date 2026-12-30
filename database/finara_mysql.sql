-- =========================================================================
-- FINARA (Financial Insight, Notes, Analysis & Reporting Assistant)
-- DDL & Seed Kategori Bawaan untuk MySQL 5.7+ / MySQL 8.0+ / MariaDB
-- Berdasarkan Proposal Kelompok Nirmala / IF26A - Universitas Amikom Purwokerto
-- =========================================================================
-- Cara pakai:
-- 1. Import file ini di phpMyAdmin / MySQL CLI (XAMPP / Laragon).
-- 2. Buka http://localhost/finara-php/setup.php untuk membuat akun Admin & Demo
--    menggunakan hash Bcrypt PHP asli (password_hash).
-- =========================================================================

CREATE DATABASE IF NOT EXISTS finara_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE finara_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reset_password_tokens;
DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS pengingat_tagihan;
DROP TABLE IF EXISTS setoran_tabungan;
DROP TABLE IF EXISTS target_tabungan;
DROP TABLE IF EXISTS anggaran;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS akun;

-- 1. Tabel akun (Pewarisan Single-Table: Akun, Pengguna, Admin)
CREATE TABLE akun (
    id CHAR(36) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    kata_sandi_hash VARCHAR(255) NOT NULL,
    peran ENUM('PENGGUNA', 'ADMIN') NOT NULL DEFAULT 'PENGGUNA',
    profil ENUM('PELAJAR_REMAJA', 'MAHASISWA_KOS', 'UMKM') NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_akun_email (email),
    KEY idx_akun_peran_profil (peran, profil),
    KEY idx_akun_aktif (aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel kategori (Bawaan per profil & kategori buatan pengguna)
CREATE TABLE kategori (
    id CHAR(36) NOT NULL,
    nama VARCHAR(80) NOT NULL,
    jenis ENUM('PEMASUKAN', 'PENGELUARAN') NOT NULL,
    profil_target ENUM('PELAJAR_REMAJA', 'MAHASISWA_KOS', 'UMKM', 'SEMUA') NOT NULL DEFAULT 'SEMUA',
    is_bawaan TINYINT(1) NOT NULL DEFAULT 0,
    id_pengguna CHAR(36) NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_kategori_profil_jenis (profil_target, jenis, is_bawaan),
    KEY idx_kategori_pengguna (id_pengguna),
    CONSTRAINT fk_kategori_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel transaksi
CREATE TABLE transaksi (
    id CHAR(36) NOT NULL,
    id_pengguna CHAR(36) NOT NULL,
    id_kategori CHAR(36) NOT NULL,
    jenis ENUM('PEMASUKAN', 'PENGELUARAN') NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    tanggal DATE NOT NULL,
    catatan TEXT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_transaksi_user_tanggal (id_pengguna, tanggal),
    KEY idx_transaksi_user_jenis_tanggal (id_pengguna, jenis, tanggal),
    KEY idx_transaksi_kategori (id_kategori),
    CONSTRAINT fk_transaksi_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_transaksi_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_transaksi_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel anggaran (Anggaran bulanan per kategori pengeluaran)
CREATE TABLE anggaran (
    id CHAR(36) NOT NULL,
    id_pengguna CHAR(36) NOT NULL,
    id_kategori CHAR(36) NOT NULL,
    bulan TINYINT UNSIGNED NOT NULL,
    tahun SMALLINT UNSIGNED NOT NULL,
    batas_jumlah DECIMAL(15,2) NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_anggaran_user_kat_periode (id_pengguna, id_kategori, bulan, tahun),
    KEY idx_anggaran_periode (id_pengguna, tahun, bulan),
    KEY idx_anggaran_kategori (id_kategori),
    CONSTRAINT fk_anggaran_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_anggaran_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_anggaran_bulan CHECK (bulan BETWEEN 1 AND 12),
    CONSTRAINT chk_anggaran_tahun CHECK (tahun BETWEEN 2000 AND 2100),
    CONSTRAINT chk_anggaran_batas CHECK (batas_jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel target_tabungan
CREATE TABLE target_tabungan (
    id CHAR(36) NOT NULL,
    id_pengguna CHAR(36) NOT NULL,
    nama VARCHAR(120) NOT NULL,
    target_jumlah DECIMAL(15,2) NOT NULL,
    tanggal_target DATE NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_target_pengguna (id_pengguna),
    CONSTRAINT fk_target_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_target_jumlah CHECK (target_jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel setoran_tabungan (Komposisi dari target_tabungan)
CREATE TABLE setoran_tabungan (
    id CHAR(36) NOT NULL,
    id_target CHAR(36) NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    tanggal DATE NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_setoran_target_tanggal (id_target, tanggal),
    CONSTRAINT fk_setoran_target
        FOREIGN KEY (id_target) REFERENCES target_tabungan(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_setoran_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel pengingat_tagihan
CREATE TABLE pengingat_tagihan (
    id CHAR(36) NOT NULL,
    id_pengguna CHAR(36) NOT NULL,
    nama VARCHAR(120) NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    berulang TINYINT(1) NOT NULL DEFAULT 1,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tagihan_pengguna_jatuh_tempo (id_pengguna, aktif, tanggal_jatuh_tempo),
    CONSTRAINT fk_tagihan_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_tagihan_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel notifikasi
CREATE TABLE notifikasi (
    id CHAR(36) NOT NULL,
    id_pengguna CHAR(36) NOT NULL,
    jenis ENUM('PERINGATAN_ANGGARAN', 'PENGINGAT_TAGIHAN', 'INFO') NOT NULL,
    pesan TEXT NOT NULL,
    sudah_dibaca TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifikasi_user_baca (id_pengguna, sudah_dibaca, dibuat_pada),
    CONSTRAINT fk_notifikasi_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel reset_password_tokens (Pendukung FR-020 Lupa Kata Sandi)
CREATE TABLE reset_password_tokens (
    id CHAR(36) NOT NULL,
    id_pengguna CHAR(36) NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    kedaluwarsa_pada DATETIME NOT NULL,
    digunakan TINYINT(1) NOT NULL DEFAULT 0,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reset_pengguna (id_pengguna),
    KEY idx_reset_token (token_hash),
    CONSTRAINT fk_reset_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES akun(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed Data: Kategori Bawaan per Profil (FR-002 & FR-016)
INSERT INTO kategori (id, nama, jenis, profil_target, is_bawaan, id_pengguna) VALUES
('65247eb3-f4d2-5ad3-a430-1c7c55897c68', 'Uang Saku', 'PEMASUKAN', 'PELAJAR_REMAJA', 1, NULL),
('72d2cc86-a8d9-5cda-984c-fe786905aa13', 'Hadiah & Bonus', 'PEMASUKAN', 'PELAJAR_REMAJA', 1, NULL),
('1d5c6f3c-dce5-5335-a570-4cbc6de2158c', 'Tabungan Cair', 'PEMASUKAN', 'PELAJAR_REMAJA', 1, NULL),
('576dedbd-5a18-50bc-b736-38fb220b9c8a', 'Jajan & Makan', 'PENGELUARAN', 'PELAJAR_REMAJA', 1, NULL),
('4e4c6597-a965-5ff7-af3e-e590846a9bd5', 'Alat Tulis & Sekolah', 'PENGELUARAN', 'PELAJAR_REMAJA', 1, NULL),
('8bf57016-f22d-59a7-9ab7-118dbf2e7f1c', 'Transportasi Pelajar', 'PENGELUARAN', 'PELAJAR_REMAJA', 1, NULL),
('945ee49b-c7bf-589b-82a9-796e823956ac', 'Hiburan & Game', 'PENGELUARAN', 'PELAJAR_REMAJA', 1, NULL),
('90d64592-4f22-5a9f-9e2f-61d42a68e754', 'Pulsa & Paket Data', 'PENGELUARAN', 'PELAJAR_REMAJA', 1, NULL),
('8ed09b83-f8e2-5094-91f3-08926f214663', 'Kiriman Orang Tua', 'PEMASUKAN', 'MAHASISWA_KOS', 1, NULL),
('d01d55e1-3175-54cc-a20d-33e9ea52cf7a', 'Penghasilan Part-time', 'PEMASUKAN', 'MAHASISWA_KOS', 1, NULL),
('99cc4ed9-f836-5d80-9f2d-138b53eef7c3', 'Beasiswa', 'PEMASUKAN', 'MAHASISWA_KOS', 1, NULL),
('c5a2517e-5fe1-50b7-8dc4-fb4caec13228', 'Makan & Minum', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('224d8e18-a271-5fd7-b01f-bb92814bd76d', 'Sewa Kos', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('dd26ab70-196d-5cbe-8d8b-df529bfaf0ed', 'Listrik & Air', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('c985a55b-7d84-5e8f-b04c-fcea1a398c84', 'Transportasi', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('c1e2470b-7c59-5e98-977e-6e08132339cb', 'Internet & Langganan', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('429ea03b-ecc5-5a4c-9301-69dbbbb36dff', 'Kebutuhan Kuliah', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('a99803e9-481f-5534-ab9d-2acb611e52b2', 'Lain-lain Kos', 'PENGELUARAN', 'MAHASISWA_KOS', 1, NULL),
('3ce06d4b-b234-5190-825f-6c2785666322', 'Penjualan Produk', 'PEMASUKAN', 'UMKM', 1, NULL),
('ef8a60bb-4731-5ed5-8019-f3956b95a153', 'Pendapatan Jasa', 'PEMASUKAN', 'UMKM', 1, NULL),
('b4a62a3e-a261-530e-865a-e063d5974cc7', 'Lain-lain Usaha', 'PEMASUKAN', 'UMKM', 1, NULL),
('498c8cfb-78b5-530f-8cfb-aec9d760c77d', 'Bahan Baku & Stok', 'PENGELUARAN', 'UMKM', 1, NULL),
('488a1908-75b8-53ac-88dc-823d321ca51a', 'Operasional & Listrik', 'PENGELUARAN', 'UMKM', 1, NULL),
('af452f19-23e3-5eaf-87f5-561aadf81c43', 'Gaji Karyawan', 'PENGELUARAN', 'UMKM', 1, NULL),
('c4d10e29-1f49-5aa6-b8c5-cdbe1d5e451a', 'Pemasaran & Iklan', 'PENGELUARAN', 'UMKM', 1, NULL),
('31c1ef1a-6fbd-5724-88e2-45c485da7f26', 'Sewa Tempat', 'PENGELUARAN', 'UMKM', 1, NULL),
('0984e0d5-cd29-5365-973b-d0c0abc5714a', 'Pengiriman & Kemasan', 'PENGELUARAN', 'UMKM', 1, NULL),
('a5028555-2490-5e95-8e3e-921ba4a339ef', 'Pemasukan Lainnya', 'PEMASUKAN', 'SEMUA', 1, NULL),
('c5c8e8d4-cd70-5fa6-b92b-812656f3f3d8', 'Kesehatan', 'PENGELUARAN', 'SEMUA', 1, NULL),
('b3caf0e6-8821-568c-b554-0aac2029ece4', 'Sedekah & Sosial', 'PENGELUARAN', 'SEMUA', 1, NULL),
('bc35ce94-7011-5d43-b075-dea69b5da82e', 'Pengeluaran Lainnya', 'PENGELUARAN', 'SEMUA', 1, NULL);

-- View bantuan: Ringkasan bulanan & progres tabungan
CREATE OR REPLACE VIEW v_ringkasan_bulanan AS
SELECT
    t.id_pengguna,
    YEAR(t.tanggal) AS tahun,
    MONTH(t.tanggal) AS bulan,
    COALESCE(SUM(CASE WHEN t.jenis = 'PEMASUKAN' THEN t.jumlah ELSE 0 END), 0) AS total_pemasukan,
    COALESCE(SUM(CASE WHEN t.jenis = 'PENGELUARAN' THEN t.jumlah ELSE 0 END), 0) AS total_pengeluaran,
    COALESCE(SUM(CASE WHEN t.jenis = 'PEMASUKAN' THEN t.jumlah ELSE -t.jumlah END), 0) AS sisa_saldo
FROM transaksi t
GROUP BY t.id_pengguna, YEAR(t.tanggal), MONTH(t.tanggal);

CREATE OR REPLACE VIEW v_progres_tabungan AS
SELECT
    tt.id,
    tt.id_pengguna,
    tt.nama,
    tt.target_jumlah,
    tt.tanggal_target,
    COALESCE(SUM(st.jumlah), 0) AS terkumpul,
    LEAST(100, ROUND((COALESCE(SUM(st.jumlah), 0) / tt.target_jumlah) * 100, 2)) AS progres_persen
FROM target_tabungan tt
LEFT JOIN setoran_tabungan st ON st.id_target = tt.id
GROUP BY tt.id, tt.id_pengguna, tt.nama, tt.target_jumlah, tt.tanggal_target;
