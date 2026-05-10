-- ============================================================
-- SIPAS - Sistem Informasi Persuratan Lapas Kelas IIA Magelang
-- Script Database MySQL
--
-- CARA PAKAI:
-- 1. Buka phpMyAdmin → http://localhost/phpmyadmin
-- 2. Buat database baru bernama: sipas_lapas
-- 3. Pilih database sipas_lapas → tab SQL
-- 4. Copy-paste seluruh isi file ini → klik Go
-- 5. Setelah itu akses: http://localhost/sipas/setup_password.php
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sipas_lapas`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `sipas_lapas`;

-- Hapus tabel lama jika ada
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `surat`;
DROP TABLE IF EXISTS `surat_counter`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Tabel: users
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
-- Tabel: surat_counter  (KUNCI ANTI TABRAKAN)
-- ============================================================
CREATE TABLE `surat_counter` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `kode_surat` VARCHAR(10) NOT NULL,
    `bulan`      TINYINT NOT NULL,
    `tahun`      SMALLINT NOT NULL,
    `counter`    INT NOT NULL DEFAULT 0,
    UNIQUE KEY `uk_kode_bulan_tahun` (`kode_surat`, `bulan`, `tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabel: surat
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
    CONSTRAINT `fk_surat_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SELESAI. Selanjutnya akses:
-- http://localhost/sipas/setup_password.php
-- untuk membuat akun user default dengan hash yang benar.
-- ============================================================
SELECT 'Tabel berhasil dibuat! Akses setup_password.php untuk buat akun.' AS INFO;
