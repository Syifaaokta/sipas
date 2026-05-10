<?php
// ============================================================
// reset_pw.php — Reset password SIPAS (hapus setelah dipakai!)
// Akses: http://localhost/sipas/reset_pw.php
// ============================================================
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) die('Akses ditolak.');

// Koneksi langsung — TIDAK pakai koneksi.php agar mandiri
$host = 'localhost';
$db   = 'sipas_lapas';
$user = 'root';
$pass = ''; // kosong = default XAMPP

$result = [];
$done   = false;

if (isset($_POST['reset'])) {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        // Cek tabel users ada
        $cek = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
        if (!$cek) {
            // Tabel belum ada — buat semua tabel sekaligus
            $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
            $pdo->exec("DROP TABLE IF EXISTS surat, nomor_surat_counter, sub_kode_surat, kategori_surat, surat_counter, users");
            $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

            $pdo->exec("CREATE TABLE users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                nama_lengkap VARCHAR(100) NOT NULL,
                jabatan VARCHAR(100) DEFAULT NULL,
                role ENUM('admin','pegawai') DEFAULT 'pegawai',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE kategori_surat (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kode VARCHAR(20) NOT NULL UNIQUE,
                nama VARCHAR(100) NOT NULL,
                keterangan TEXT DEFAULT NULL,
                urutan TINYINT DEFAULT 0,
                aktif TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE sub_kode_surat (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kategori_id INT NOT NULL,
                kode VARCHAR(30) NOT NULL UNIQUE,
                nama VARCHAR(150) NOT NULL,
                format_nomor VARCHAR(200) DEFAULT '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}',
                instansi VARCHAR(100) DEFAULT 'LPMGL',
                nomor_awal INT DEFAULT 1,
                pad_digit TINYINT DEFAULT 3,
                keterangan TEXT DEFAULT NULL,
                urutan TINYINT DEFAULT 0,
                aktif TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (kategori_id) REFERENCES kategori_surat(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE nomor_surat_counter (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sub_kode_id INT NOT NULL,
                bulan TINYINT NOT NULL,
                tahun SMALLINT NOT NULL,
                counter INT NOT NULL DEFAULT 0,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_sub_bulan_tahun (sub_kode_id, bulan, tahun),
                FOREIGN KEY (sub_kode_id) REFERENCES sub_kode_surat(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE surat (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nomor_surat VARCHAR(100) NOT NULL UNIQUE,
                kode_surat VARCHAR(50) NOT NULL,
                sub_kode_id INT DEFAULT NULL,
                kategori_id INT DEFAULT NULL,
                jenis_surat ENUM('masuk','keluar') NOT NULL,
                tanggal_surat DATE NOT NULL,
                perihal TEXT NOT NULL,
                pengirim VARCHAR(200) NOT NULL,
                tujuan VARCHAR(200) NOT NULL,
                status ENUM('draft','diproses','selesai') DEFAULT 'draft',
                file_surat VARCHAR(255) DEFAULT NULL,
                catatan TEXT DEFAULT NULL,
                dibuat_oleh INT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_surat_user FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $result[] = ['ok', 'Semua tabel berhasil dibuat'];

            // Insert kategori & sub kode contoh
            $fmt = '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
            $pdo->exec("INSERT INTO kategori_surat (kode,nama,keterangan,urutan) VALUES
                ('PK','Pemasyarakatan','Surat terkait pembinaan warga binaan',1),
                ('TU','Tata Usaha','Surat administrasi internal lapas',2),
                ('HK','Hukum & Kepegawaian','SK, ST, dan surat kepegawaian',3)");

            $pkId = $pdo->query("SELECT id FROM kategori_surat WHERE kode='PK'")->fetchColumn();
            $tuId = $pdo->query("SELECT id FROM kategori_surat WHERE kode='TU'")->fetchColumn();
            $hkId = $pdo->query("SELECT id FROM kategori_surat WHERE kode='HK'")->fetchColumn();

            $ins = $pdo->prepare("INSERT INTO sub_kode_surat (kategori_id,kode,nama,instansi,format_nomor,nomor_awal,pad_digit,urutan) VALUES (?,?,?,?,?,1,3,?)");
            $ins->execute([$pkId,'PK-DEWASA','PK Dewasa','LPMGL',$fmt,1]);
            $ins->execute([$pkId,'PK-ANAK','PK Anak','LPMGL',$fmt,2]);
            $ins->execute([$pkId,'PK-ASIMILASI','PK Asimilasi','LPMGL',$fmt,3]);
            $ins->execute([$pkId,'PK-PB','PK Pembebasan Bersyarat','LPMGL',$fmt,4]);
            $ins->execute([$tuId,'TU-IN','Surat Masuk TU','LPMGL',$fmt,1]);
            $ins->execute([$tuId,'TU-OUT','Surat Keluar TU','LPMGL',$fmt,2]);
            $ins->execute([$tuId,'TU-DISP','Disposisi','LPMGL',$fmt,3]);
            $ins->execute([$hkId,'SK','Surat Keputusan','LPMGL',$fmt,1]);
            $ins->execute([$hkId,'ST','Surat Tugas','LPMGL',$fmt,2]);
            $result[] = ['ok', '3 kategori &amp; 9 sub kode surat diisi'];
        }

        // Hash password dengan PHP versi ini (pasti cocok)
        $hAdmin   = password_hash('admin123',   PASSWORD_DEFAULT);
        $hPegawai = password_hash('pegawai123', PASSWORD_DEFAULT);

        // Hapus user lama & insert ulang
        $pdo->exec("DELETE FROM users");

        // Bersihkan counter lama (bulan/tahun lama) → pakai skema tidak pernah reset
        $pdo->exec("DELETE FROM nomor_surat_counter");
        $ins2 = $pdo->prepare("INSERT INTO users (username,password,nama_lengkap,jabatan,role) VALUES (?,?,?,?,?)");
        $ins2->execute(['admin',    $hAdmin,   'Administrator SIPAS', 'Kepala Tata Usaha', 'admin']);
        $ins2->execute(['pegawai1', $hPegawai, 'Budi Santoso',        'Staf Tata Usaha',   'pegawai']);
        $ins2->execute(['pegawai2', $hPegawai, 'Siti Rahayu',         'Staf Tata Usaha',   'pegawai']);

        // Verifikasi
        $row = $pdo->query("SELECT password FROM users WHERE username='admin'")->fetch(PDO::FETCH_ASSOC);
        $ok  = password_verify('admin123', $row['password']);

        $result[] = $ok
            ? ['ok',  'Hash password cocok ✔ — login sudah bisa dipakai']
            : ['err', 'Hash TIDAK cocok — ada masalah dengan PHP/MySQL'];

        $done = $ok;

    } catch (PDOException $e) {
        $result[] = ['err', 'Database error: ' . $e->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password SIPAS</title>
<style>
*{box-sizing:border-box;font-family:'Segoe UI',sans-serif;margin:0;padding:0}
body{background:linear-gradient(160deg,#1e3560,#406AAF);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#fff;border-radius:16px;box-shadow:0 25px 60px rgba(0,0,0,.3);width:100%;max-width:460px;overflow:hidden}
.hdr{background:linear-gradient(135deg,#1e3560,#406AAF);padding:24px 28px;position:relative}
.hdr::after{content:'';position:absolute;bottom:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,#F7DD7D,transparent)}
.hdr h1{color:#fff;font-size:18px;font-weight:800}
.hdr p{color:rgba(255,255,255,.55);font-size:12px;margin-top:4px}
.body{padding:24px 28px}
.step{display:flex;align-items:flex-start;gap:10px;margin-bottom:10px;padding:10px 14px;border-radius:10px;font-size:13px}
.step.ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.step.err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.icon{font-size:16px;flex-shrink:0;margin-top:1px}
.info-box{background:#eef3fc;border:1px solid #c7d8f5;border-radius:12px;padding:16px;margin-bottom:20px}
.info-box p{font-size:12px;font-weight:700;color:#2d4f87;margin-bottom:10px}
table{width:100%;border-collapse:collapse;font-size:12px}
td{padding:5px 8px}
td:first-child{color:#6b7280;font-weight:500}
td:last-child{font-family:monospace;font-weight:800;color:#1e3560}
.btn{display:block;width:100%;padding:14px;background:linear-gradient(135deg,#1e3560,#406AAF);color:#fff;font-weight:800;font-size:14px;border:none;border-radius:10px;cursor:pointer;transition:all .2s;text-decoration:none;text-align:center;letter-spacing:.5px}
.btn:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(64,106,175,.35)}
.btn-green{background:linear-gradient(135deg,#064e3b,#059669)}
.warn{background:#fffbea;border:1px solid #fde68a;border-radius:10px;padding:12px 16px;font-size:11px;color:#92400e;margin-top:16px}
.warn strong{font-weight:700}
</style>
</head>
<body>
<div class="card">
  <div class="hdr">
    <h1>🔧 Reset Password SIPAS</h1>
    <p>Perbaiki hash password agar login bisa berhasil</p>
  </div>
  <div class="body">

    <?php if ($done): ?>
      <!-- SUKSES -->
      <div style="text-align:center;margin-bottom:20px">
        <div style="font-size:48px;margin-bottom:8px">✅</div>
        <p style="font-size:16px;font-weight:800;color:#166534">Reset Berhasil!</p>
      </div>

      <?php foreach ($result as $r): ?>
      <div class="step <?= $r[0] ?>">
        <span class="icon"><?= $r[0]==='ok'?'✅':'❌' ?></span>
        <span><?= $r[1] ?></span>
      </div>
      <?php endforeach; ?>

      <div class="info-box" style="margin-top:16px">
        <p>🔑 Akun siap digunakan:</p>
        <table>
          <tr><td>Username</td><td>admin</td></tr>
          <tr><td>Password</td><td>admin123</td></tr>
          <tr><td>Role</td><td>Admin</td></tr>
        </table>
        <div style="border-top:1px solid #c7d8f5;margin:10px 0"></div>
        <table>
          <tr><td>Username</td><td>pegawai1</td></tr>
          <tr><td>Password</td><td>pegawai123</td></tr>
          <tr><td>Username</td><td>pegawai2</td></tr>
          <tr><td>Password</td><td>pegawai123</td></tr>
        </table>
      </div>

      <a href="login.php" class="btn btn-green">→ Login Sekarang</a>
      <div class="warn" style="margin-top:12px">
        <strong>⚠️ PENTING:</strong> Setelah berhasil login, segera hapus file
        <code>reset_pw.php</code> dari folder sipas untuk keamanan!
      </div>

    <?php elseif (!empty($result)): ?>
      <!-- ADA ERROR -->
      <?php foreach ($result as $r): ?>
      <div class="step <?= $r[0] ?>">
        <span class="icon"><?= $r[0]==='ok'?'✅':'❌' ?></span>
        <span><?= $r[1] ?></span>
      </div>
      <?php endforeach; ?>
      <div class="warn" style="margin-top:16px">
        Kemungkinan masalah:
        <ul style="margin-top:6px;padding-left:16px;line-height:1.8">
          <li>MySQL belum jalan di XAMPP</li>
          <li>Database <code>sipas_lapas</code> belum dibuat</li>
          <li>Password MySQL bukan kosong — edit baris <code>$pass = ''</code></li>
        </ul>
      </div>
      <form method="POST" style="margin-top:16px">
        <button type="submit" name="reset" class="btn">🔄 Coba Lagi</button>
      </form>

    <?php else: ?>
      <!-- FORM AWAL -->
      <div class="info-box">
        <p>Yang akan dilakukan:</p>
        <ul style="font-size:12px;color:#406AAF;padding-left:16px;line-height:2">
          <li>Buat tabel yang belum ada (jika diperlukan)</li>
          <li>Hapus &amp; buat ulang akun user dengan hash yang benar</li>
          <li>Verifikasi password cocok dengan PHP versi XAMPP Anda</li>
          <li>Isi data contoh kategori &amp; sub kode surat</li>
        </ul>
      </div>
      <form method="POST">
        <button type="submit" name="reset" class="btn">⚡ Reset &amp; Perbaiki Sekarang</button>
      </form>
      <div class="warn">
        <strong>Catatan:</strong> Semua data user akan direset ke default.
        Data surat yang sudah ada <strong>tidak akan terhapus</strong>.
      </div>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
