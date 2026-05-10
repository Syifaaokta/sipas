-- ============================================================
-- SIPAS — Migrasi: Sistem Kode Surat Hierarki
-- Jalankan di phpMyAdmin setelah database sipas_lapas ada
-- ============================================================

USE `sipas_lapas`;

-- ============================================================
-- Tabel: kategori_surat
-- Menyimpan kategori utama (level 1), contoh: PK, TU, HK
-- ============================================================
CREATE TABLE IF NOT EXISTS `kategori_surat` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `kode`        VARCHAR(20) NOT NULL UNIQUE COMMENT 'Kode singkat, contoh: PK, TU, HK',
    `nama`        VARCHAR(100) NOT NULL COMMENT 'Nama kategori, contoh: Pemasyarakatan',
    `keterangan`  TEXT DEFAULT NULL,
    `urutan`      TINYINT DEFAULT 0 COMMENT 'Urutan tampil di dropdown',
    `aktif`       TINYINT(1) DEFAULT 1,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabel: sub_kode_surat
-- Menyimpan sub kode (level 2) dalam kategori utama
-- Setiap sub kode punya format nomor & instansi sendiri
-- ============================================================
CREATE TABLE IF NOT EXISTS `sub_kode_surat` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `kategori_id`     INT NOT NULL,
    `kode`            VARCHAR(30) NOT NULL COMMENT 'Kode sub, contoh: PK-ANAK, PK-DEWASA',
    `nama`            VARCHAR(150) NOT NULL COMMENT 'Nama lengkap sub kode',
    `format_nomor`    VARCHAR(200) DEFAULT '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}'
                      COMMENT 'Template format nomor surat',
    `instansi`        VARCHAR(100) DEFAULT 'LPMGL' COMMENT 'Singkatan instansi pada nomor surat',
    `nomor_awal`      INT DEFAULT 1 COMMENT 'Nomor urut mulai dari berapa',
    `pad_digit`       TINYINT DEFAULT 3 COMMENT 'Jumlah digit nomor: 3 = 001',
    `keterangan`      TEXT DEFAULT NULL,
    `urutan`          TINYINT DEFAULT 0,
    `aktif`           TINYINT(1) DEFAULT 1,
    `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (`kategori_id`) REFERENCES `kategori_surat`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tabel: nomor_surat_counter (pengganti surat_counter lama)
-- Counter per sub_kode + bulan + tahun, dilindungi FOR UPDATE
-- ============================================================
CREATE TABLE IF NOT EXISTS `nomor_surat_counter` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `sub_kode_id`   INT NOT NULL,
    `bulan`         TINYINT NOT NULL,
    `tahun`         SMALLINT NOT NULL,
    `counter`       INT NOT NULL DEFAULT 0,
    `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY `uk_sub_bulan_tahun` (`sub_kode_id`, `bulan`, `tahun`),
    FOREIGN KEY (`sub_kode_id`) REFERENCES `sub_kode_surat`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tambah kolom sub_kode_id ke tabel surat (jika belum ada)
-- ============================================================
ALTER TABLE `surat`
    ADD COLUMN IF NOT EXISTS `sub_kode_id` INT DEFAULT NULL AFTER `kode_surat`,
    ADD COLUMN IF NOT EXISTS `kategori_id` INT DEFAULT NULL AFTER `sub_kode_id`;

-- ============================================================
-- Data contoh: Kategori & Sub Kode Surat Lapas
-- ============================================================
INSERT IGNORE INTO `kategori_surat` (`kode`,`nama`,`keterangan`,`urutan`) VALUES
('PK',  'Pemasyarakatan',         'Surat-surat terkait pembinaan warga binaan',  1),
('TU',  'Tata Usaha',             'Surat-surat administrasi internal lapas',     2),
('HK',  'Hukum dan Kepegawaian',  'Surat terkait hukum, SK, dan kepegawaian',   3),
('KEU', 'Keuangan',               'Surat terkait anggaran dan keuangan lapas',  4);

-- Sub kode PK
INSERT IGNORE INTO `sub_kode_surat`
    (`kategori_id`,`kode`,`nama`,`instansi`,`format_nomor`,`nomor_awal`,`pad_digit`,`urutan`)
VALUES
(
    (SELECT id FROM kategori_surat WHERE kode='PK'),
    'PK-DEWASA','PK Dewasa','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,1
),
(
    (SELECT id FROM kategori_surat WHERE kode='PK'),
    'PK-ANAK','PK Anak','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,2
),
(
    (SELECT id FROM kategori_surat WHERE kode='PK'),
    'PK-ASIMILASI','PK Asimilasi','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,3
),
(
    (SELECT id FROM kategori_surat WHERE kode='PK'),
    'PK-PB','PK Pembebasan Bersyarat','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,4
);

-- Sub kode TU
INSERT IGNORE INTO `sub_kode_surat`
    (`kategori_id`,`kode`,`nama`,`instansi`,`format_nomor`,`nomor_awal`,`pad_digit`,`urutan`)
VALUES
(
    (SELECT id FROM kategori_surat WHERE kode='TU'),
    'TU-IN','Surat Masuk Tata Usaha','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,1
),
(
    (SELECT id FROM kategori_surat WHERE kode='TU'),
    'TU-OUT','Surat Keluar Tata Usaha','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,2
),
(
    (SELECT id FROM kategori_surat WHERE kode='TU'),
    'TU-DISP','Disposisi','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,3
);

-- Sub kode HK
INSERT IGNORE INTO `sub_kode_surat`
    (`kategori_id`,`kode`,`nama`,`instansi`,`format_nomor`,`nomor_awal`,`pad_digit`,`urutan`)
VALUES
(
    (SELECT id FROM kategori_surat WHERE kode='HK'),
    'SK','Surat Keputusan','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,1
),
(
    (SELECT id FROM kategori_surat WHERE kode='HK'),
    'ST','Surat Tugas','LPMGL',
    '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',1,3,2
);

SELECT 'Migrasi kode surat selesai!' AS INFO;
