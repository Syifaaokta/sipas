<?php
// ============================================================
// install.php — Installer SIPAS (jalankan sekali, lalu hapus)
// Akses: http://localhost/sipas/install.php
// ============================================================
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) die('Akses ditolak.');

// Koneksi langsung tanpa require koneksi.php agar mandiri
$host   = 'localhost';
$dbname = 'sipas_lapas';
$user   = 'root';
$pass   = ''; // ganti jika MySQL Anda punya password

$steps  = [];
$sukses = true;

try {
    // ── Koneksi ke MySQL (tanpa pilih DB dulu) ──────────────
    $pdo = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $steps[] = ['ok', 'Koneksi MySQL berhasil'];

    // ── Buat database jika belum ada ─────────────────────────
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`
                CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    $steps[] = ['ok', "Database `$dbname` siap"];

    // ── Hapus tabel lama (aman dengan FK off) ────────────────
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("DROP TABLE IF EXISTS `surat`");
    $pdo->exec("DROP TABLE IF EXISTS `nomor_surat_counter`");
    $pdo->exec("DROP TABLE IF EXISTS `sub_kode_surat`");
    $pdo->exec("DROP TABLE IF EXISTS `kategori_surat`");
    $pdo->exec("DROP TABLE IF EXISTS `surat`");
    $pdo->exec("DROP TABLE IF EXISTS `nomor_surat_counter`");
    $pdo->exec("DROP TABLE IF EXISTS `sub_kode_surat`");
    $pdo->exec("DROP TABLE IF EXISTS `kategori_surat`");
    $pdo->exec("DROP TABLE IF EXISTS `surat_counter`");
    $pdo->exec("DROP TABLE IF EXISTS `users`");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    $steps[] = ['ok', 'Tabel lama dihapus'];

    // ── Buat tabel users ─────────────────────────────────────
    $pdo->exec("CREATE TABLE `users` (
        `id`           INT AUTO_INCREMENT PRIMARY KEY,
        `username`     VARCHAR(50) NOT NULL UNIQUE,
        `password`     VARCHAR(255) NOT NULL,
        `nama_lengkap` VARCHAR(100) NOT NULL,
        `jabatan`      VARCHAR(100) DEFAULT NULL,
        `role`         ENUM('admin','pegawai') DEFAULT 'pegawai',
        `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['ok', 'Tabel `users` dibuat'];

    // ── Buat tabel kategori_surat ──────────────────────────────
    $pdo->exec("CREATE TABLE `kategori_surat` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `kode`       VARCHAR(20) NOT NULL UNIQUE,
        `nama`       VARCHAR(100) NOT NULL,
        `keterangan` TEXT DEFAULT NULL,
        `urutan`     TINYINT DEFAULT 0,
        `aktif`      TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['ok', 'Tabel `kategori_surat` dibuat'];

    // ── Buat tabel sub_kode_surat ───────────────────────────────
    $pdo->exec("CREATE TABLE `sub_kode_surat` (
        `id`           INT AUTO_INCREMENT PRIMARY KEY,
        `kategori_id`  INT NOT NULL,
        `kode`         VARCHAR(30) NOT NULL UNIQUE,
        `nama`         VARCHAR(150) NOT NULL,
        `format_nomor` VARCHAR(200) DEFAULT '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',
        `instansi`     VARCHAR(100) DEFAULT 'LPMGL',
        `nomor_awal`   INT DEFAULT 1,
        `pad_digit`    TINYINT DEFAULT 3,
        `keterangan`   TEXT DEFAULT NULL,
        `urutan`       TINYINT DEFAULT 0,
        `aktif`        TINYINT(1) DEFAULT 1,
        `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`kategori_id`) REFERENCES `kategori_surat`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['ok', 'Tabel `sub_kode_surat` dibuat'];

    // ── Buat tabel nomor_surat_counter ─────────────────────────
    $pdo->exec("CREATE TABLE `nomor_surat_counter` (
        `id`          INT AUTO_INCREMENT PRIMARY KEY,
        `sub_kode_id` INT NOT NULL,
        `bulan`       TINYINT NOT NULL,
        `tahun`       SMALLINT NOT NULL,
        `counter`     INT NOT NULL DEFAULT 0,
        `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_sub_bulan_tahun` (`sub_kode_id`,`bulan`,`tahun`),
        FOREIGN KEY (`sub_kode_id`) REFERENCES `sub_kode_surat`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['ok', 'Tabel `nomor_surat_counter` dibuat'];

    // ── Buat tabel surat ────────────────────────────────────────
    $pdo->exec("CREATE TABLE `surat` (
        `id`            INT AUTO_INCREMENT PRIMARY KEY,
        `nomor_surat`   VARCHAR(100) NOT NULL UNIQUE,
        `kode_surat`    VARCHAR(50) NOT NULL,
        `sub_kode_id`   INT DEFAULT NULL,
        `kategori_id`   INT DEFAULT NULL,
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
            FOREIGN KEY (`dibuat_oleh`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['ok', 'Tabel `surat` dibuat'];


    // ── Insert user — hash dibuat PHP versi ini ───────────────
    $hAdmin   = password_hash('admin123',   PASSWORD_DEFAULT);
    $hPegawai = password_hash('pegawai123', PASSWORD_DEFAULT);

    $ins = $pdo->prepare(
        "INSERT INTO `users` (username, password, nama_lengkap, jabatan, role)
         VALUES (?, ?, ?, ?, ?)"
    );
    $ins->execute(['admin',    $hAdmin,   'Administrator SIPAS', 'Kepala Tata Usaha', 'admin']);
    $ins->execute(['pegawai1', $hPegawai, 'Budi Santoso',        'Staf Tata Usaha',  'pegawai']);
    $ins->execute(['pegawai2', $hPegawai, 'Siti Rahayu',         'Staf Tata Usaha',  'pegawai']);
    $steps[] = ['ok', '3 akun user dibuat (admin, pegawai1, pegawai2)'];
    // ── Insert data contoh kategori & sub kode surat ──────────
    $katData = [
        ['PK','Pemasyarakatan','Surat terkait pembinaan warga binaan',1],
        ['TU','Tata Usaha','Surat administrasi internal lapas',2],
        ['HK','Hukum & Kepegawaian','SK, ST, dan surat kepegawaian',3],
    ];
    foreach ($katData as $k) {
        $pdo->prepare("INSERT IGNORE INTO kategori_surat (kode,nama,keterangan,urutan) VALUES (?,?,?,?)")
            ->execute($k);
    }
    $katIds = [];
    foreach (['PK','TU','HK'] as $kd) {
        $r = $pdo->prepare("SELECT id FROM kategori_surat WHERE kode=?");
        $r->execute([$kd]);
        $katIds[$kd] = (int)$r->fetchColumn();
    }
    $fmt = '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
    $subData = [
        [$katIds['PK'],'PK-DEWASA','PK Dewasa','LPMGL',1],
        [$katIds['PK'],'PK-ANAK','PK Anak','LPMGL',2],
        [$katIds['PK'],'PK-ASIMILASI','PK Asimilasi','LPMGL',3],
        [$katIds['PK'],'PK-PB','PK Pembebasan Bersyarat','LPMGL',4],
        [$katIds['TU'],'TU-IN','Surat Masuk TU','LPMGL',1],
        [$katIds['TU'],'TU-OUT','Surat Keluar TU','LPMGL',2],
        [$katIds['TU'],'TU-DISP','Disposisi','LPMGL',3],
        [$katIds['HK'],'SK','Surat Keputusan','LPMGL',1],
        [$katIds['HK'],'ST','Surat Tugas','LPMGL',2],
    ];
    foreach ($subData as $s) {
        $pdo->prepare("INSERT IGNORE INTO sub_kode_surat
            (kategori_id,kode,nama,instansi,format_nomor,nomor_awal,pad_digit,urutan)
            VALUES (?,?,?,?,?,1,3,?)")
            ->execute([$s[0],$s[1],$s[2],$s[3],$fmt,$s[4]]);
    }
    $steps[] = ['ok', 'Data contoh 3 kategori & 9 sub kode surat diisi'];


    // ── Verifikasi hash ───────────────────────────────────────
    $row = $pdo->query("SELECT password FROM users WHERE username='admin'")->fetch(PDO::FETCH_ASSOC);
    $ok  = password_verify('admin123', $row['password']);
    $steps[] = $ok
        ? ['ok',  'Verifikasi password admin123 ✔ cocok']
        : ['err', 'Verifikasi password GAGAL — coba refresh halaman ini'];

    if (!$ok) $sukses = false;

} catch (PDOException $e) {
    $steps[] = ['err', 'ERROR: ' . $e->getMessage()];
    $sukses  = false;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install SIPAS</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>* { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 w-full max-w-lg">

    <div class="text-center mb-8">
        <div class="w-16 h-16 bg-gradient-to-br from-blue-700 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold text-gray-900">Instalasi SIPAS</h1>
        <p class="text-gray-500 text-sm mt-1">Membuat database, tabel, dan akun pengguna</p>
    </div>

    <!-- Hasil setiap langkah -->
    <div class="space-y-2 mb-6">
        <?php foreach ($steps as $s): ?>
        <div class="flex items-center gap-3 p-3 rounded-xl
            <?= $s[0]==='ok' ? 'bg-emerald-50 border border-emerald-200' : 'bg-red-50 border border-red-200' ?>">
            <span class="text-lg flex-shrink-0"><?= $s[0]==='ok' ? '✅' : '❌' ?></span>
            <p class="text-sm font-medium <?= $s[0]==='ok' ? 'text-emerald-700' : 'text-red-700' ?>">
                <?= htmlspecialchars($s[1]) ?>
            </p>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($sukses): ?>
        <!-- SUKSES -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6">
            <p class="text-blue-800 font-bold text-sm mb-3">🎉 Instalasi berhasil! Akun siap digunakan:</p>
            <table class="w-full text-xs">
                <thead><tr class="text-blue-600">
                    <th class="text-left py-1">Username</th>
                    <th class="text-left py-1">Password</th>
                    <th class="text-left py-1">Role</th>
                </tr></thead>
                <tbody class="font-mono text-blue-900">
                    <tr><td class="py-1 font-bold">admin</td><td class="py-1">admin123</td><td class="py-1">Admin</td></tr>
                    <tr><td class="py-1 font-bold">pegawai1</td><td class="py-1">pegawai123</td><td class="py-1">Pegawai</td></tr>
                    <tr><td class="py-1 font-bold">pegawai2</td><td class="py-1">pegawai123</td><td class="py-1">Pegawai</td></tr>
                </tbody>
            </table>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-xl p-3 mb-6">
            <p class="text-red-600 text-xs font-semibold">
                ⚠️ Setelah login berhasil, <strong>hapus file install.php</strong> dari folder sipas!
            </p>
        </div>
        <a href="login.php"
            class="block w-full py-3.5 text-center font-bold text-white rounded-xl
                   bg-gradient-to-r from-blue-700 to-blue-600 hover:from-blue-800 transition-all">
            → Lanjut ke Halaman Login
        </a>
    <?php else: ?>
        <!-- GAGAL -->
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6 text-xs text-amber-700">
            <p class="font-bold mb-2">Kemungkinan penyebab error:</p>
            <ul class="list-disc list-inside space-y-1">
                <li>MySQL belum jalan di XAMPP → buka XAMPP Control Panel, klik Start MySQL</li>
                <li>Password MySQL bukan kosong → edit baris <code>$pass = ''</code> di file install.php</li>
                <li>Port MySQL bentrok → coba restart XAMPP</li>
            </ul>
        </div>
        <a href="install.php"
            class="block w-full py-3.5 text-center font-bold text-white rounded-xl
                   bg-gradient-to-r from-red-600 to-red-500 hover:from-red-700 transition-all">
            🔄 Coba Lagi
        </a>
    <?php endif; ?>

</div>
</body>
</html>
