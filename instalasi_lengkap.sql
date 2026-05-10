-- ============================================================
-- SIPAS - Script Instalasi Lengkap
-- Cara pakai:
-- 1. Buka http://localhost/phpmyadmin
-- 2. Klik "New" → buat database: sipas_lapas
-- 3. Klik database sipas_lapas → tab SQL
-- 4. Copy SEMUA isi file ini → Paste → klik Go
-- ============================================================

USE `sipas_lapas`;

-- Matikan cek foreign key dulu agar tidak error
SET FOREIGN_KEY_CHECKS = 0;

-- Hapus tabel lama jika ada
DROP TABLE IF EXISTS `surat`;
DROP TABLE IF EXISTS `surat_counter`;
DROP TABLE IF EXISTS `users`;

-- ============================================================
-- Buat tabel users (HARUS PERTAMA sebelum surat)
-- ============================================================
CREATE TABLE `users` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `username`     VARCHAR(50) NOT NULL UNIQUE,
    `password`     VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `jabatan`      VARCHAR(100) DEFAULT NULL,
    `role`         ENUM('admin','pegawai') DEFAULT 'pegawai',
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Buat tabel surat_counter (anti-duplikasi nomor surat)
-- ============================================================
CREATE TABLE `surat_counter` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `kode_surat` VARCHAR(10) NOT NULL,
    `bulan`      TINYINT NOT NULL,
    `tahun`      SMALLINT NOT NULL,
    `counter`    INT NOT NULL DEFAULT 0,
    UNIQUE KEY `uk_kode_bulan_tahun` (`kode_surat`,`bulan`,`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Buat tabel surat (SETELAH users, karena FK ke users)
-- ============================================================
CREATE TABLE `surat` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `nomor_surat`   VARCHAR(100) NOT NULL UNIQUE,
    `kode_surat`    ENUM('UND','SK','ST','INT') NOT NULL,
    `jenis_surat`   ENUM('masuk','keluar') NOT NULL,
    `tanggal_surat` DATE NOT NULL,
    `perihal`       TEXT NOT NULL,
    `pengirim`      VARCHAR(200) NOT NULL,
    `tujuan`        VARCHAR(200) NOT NULL,
    `status`        ENUM('draft','diproses','selesai') DEFAULT 'draft',
    `file_surat`    VARCHAR(255) DEFAULT NULL,
    `catatan`       TEXT DEFAULT NULL,
    `dibuat_oleh`   INT DEFAULT NULL,
    `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_jenis`   (`jenis_surat`),
    KEY `idx_status`  (`status`),
    KEY `idx_tanggal` (`tanggal_surat`),
    KEY `idx_kode`    (`kode_surat`),
    CONSTRAINT `fk_surat_user`
        FOREIGN KEY (`dibuat_oleh`) REFERENCES `users`(`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aktifkan kembali cek foreign key
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Insert user default
-- Password admin    : admin123
-- Password pegawai  : pegawai123
--
-- Hash di bawah dibuat dengan bcrypt cost=10 (PHP default)
-- Jika login gagal, akses: http://localhost/sipas/debug_login.php
-- lalu klik tombol "Reset Password Sekarang"
-- ============================================================
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `jabatan`, `role`) VALUES
(
    'admin',
    '$2y$10$8K1p/a0dR1xTBW5o3vbRuuRPLHOjKlKwBfPHHHkGxQlKh2nI4Y5Aq',
    'Administrator SIPAS',
    'Kepala Tata Usaha',
    'admin'
),
(
    'pegawai1',
    '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p6GdCXqzGpnUFEqnKJHiUe',
    'Budi Santoso',
    'Staf Tata Usaha',
    'pegawai'
),
(
    'pegawai2',
    '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p6GdCXqzGpnUFEqnKJHiUe',
    'Siti Rahayu',
    'Staf Tata Usaha',
    'pegawai'
);

-- ============================================================
-- JIKA LOGIN GAGAL karena hash tidak cocok dengan versi PHP:
-- Jalankan query ini di phpMyAdmin untuk reset password:
--
-- UPDATE users SET password = (pilih salah satu dari bawah)
--
-- Untuk PHP 7.x dan 8.x, hash bisa berbeda.
-- Gunakan file debug_login.php untuk reset otomatis.
-- ============================================================

SELECT
    'Instalasi selesai!' AS STATUS,
    COUNT(*) AS jumlah_user
FROM users;
