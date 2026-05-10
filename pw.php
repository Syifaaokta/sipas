<?php
if (!in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'])) die('Akses ditolak.');
$host='localhost';$db='sipas_lapas';$user='root';$pass='';
$msg='';$ok=false;
if(isset($_POST['go'])){
    try{
        $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $ha=password_hash('admin123',PASSWORD_DEFAULT);
        $hp=password_hash('pegawai123',PASSWORD_DEFAULT);
        // Cek ada user tidak
        $jml=(int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if($jml===0){
            // Insert baru
            $pdo->prepare("INSERT INTO users(username,password,nama_lengkap,jabatan,role)VALUES(?,?,?,?,?)")->execute(['admin',$ha,'Administrator SIPAS','Kepala Tata Usaha','admin']);
            $pdo->prepare("INSERT INTO users(username,password,nama_lengkap,jabatan,role)VALUES(?,?,?,?,?)")->execute(['pegawai1',$hp,'Budi Santoso','Staf Tata Usaha','pegawai']);
            $pdo->prepare("INSERT INTO users(username,password,nama_lengkap,jabatan,role)VALUES(?,?,?,?,?)")->execute(['pegawai2',$hp,'Siti Rahayu','Staf Tata Usaha','pegawai']);
            $msg='User baru dibuat!';
        } else {
            // Update password saja
            $pdo->prepare("UPDATE users SET password=? WHERE username='admin'")->execute([$ha]);
            $pdo->prepare("UPDATE users SET password=? WHERE username='pegawai1'")->execute([$hp]);
            $pdo->prepare("UPDATE users SET password=? WHERE username='pegawai2'")->execute([$hp]);
            // Jika admin tidak ada, insert
            $adaAdmin=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE username='admin'")->fetchColumn();
            if($adaAdmin===0) $pdo->prepare("INSERT INTO users(username,password,nama_lengkap,jabatan,role)VALUES(?,?,?,?,?)")->execute(['admin',$ha,'Administrator SIPAS','Kepala Tata Usaha','admin']);
            $msg='Password berhasil direset!';
        }
        // Verifikasi
        $row=$pdo->query("SELECT password FROM users WHERE username='admin'")->fetch(PDO::FETCH_ASSOC);
        $ok=password_verify('admin123',$row['password']);
    } catch(PDOException $e){ $msg='Error: '.$e->getMessage(); }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password SIPAS</title>
<style>
*{box-sizing:border-box;font-family:'Segoe UI',sans-serif;margin:0;padding:0}
body{background:linear-gradient(135deg,#1e3560,#406AAF);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:#fff;border-radius:16px;padding:32px;width:100%;max-width:400px;box-shadow:0 20px 60px rgba(0,0,0,.3)}
.logo{text-align:center;margin-bottom:24px}
.logo h1{color:#1e3560;font-size:20px;font-weight:800}
.logo p{color:#9ca3af;font-size:12px;margin-top:4px}
.success{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:16px;margin-bottom:20px;text-align:center}
.success h2{color:#166534;font-size:16px;font-weight:800}
.creds{background:#eef3fc;border:1px solid #c7d8f5;border-radius:12px;padding:16px;margin-bottom:20px}
.creds p{font-size:11px;font-weight:700;color:#2d4f87;margin-bottom:10px}
.cred-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #e2ecf9;font-size:12px}
.cred-row:last-child{border:none}
.cred-row span:first-child{color:#6b7280}
.cred-row strong{font-family:monospace;color:#1e3560;background:#f0f4fa;padding:2px 8px;border-radius:6px}
.btn{display:block;width:100%;padding:14px;background:linear-gradient(135deg,#1e3560,#406AAF);color:#fff;font-weight:800;font-size:14px;border:none;border-radius:10px;cursor:pointer;text-align:center;text-decoration:none;margin-top:4px}
.btn:hover{opacity:.9}
.btn-g{background:linear-gradient(135deg,#064e3b,#059669)}
.warn{background:#fffbea;border:1px solid #fde68a;border-radius:10px;padding:10px;font-size:11px;color:#92400e;margin-top:12px;text-align:center}
.err{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px;font-size:12px;color:#991b1b;margin-bottom:16px}
</style>
</head>
<body>
<div class="box">
  <div class="logo">
    <h1>🔑 Reset Password</h1>
    <p>SIPAS — Lapas Kelas IIA Magelang</p>
  </div>

  <?php if($ok): ?>
    <div class="success">
      <h2>✅ <?= htmlspecialchars($msg) ?></h2>
      <p style="color:#166534;font-size:12px;margin-top:6px">Hash password cocok — siap login!</p>
    </div>
    <div class="creds">
      <p>🔑 Akun yang tersedia:</p>
      <div class="cred-row"><span>admin</span><strong>admin123</strong></div>
      <div class="cred-row"><span>pegawai1</span><strong>pegawai123</strong></div>
      <div class="cred-row"><span>pegawai2</span><strong>pegawai123</strong></div>
    </div>
    <a href="login.php" class="btn btn-g">→ Login Sekarang</a>
    <div class="warn">⚠️ Hapus file <code>pw.php</code> setelah login!</div>

  <?php elseif($msg && !$ok): ?>
    <div class="err">❌ <?= htmlspecialchars($msg) ?></div>
    <form method="POST"><button name="go" class="btn">🔄 Coba Lagi</button></form>

  <?php else: ?>
    <div class="creds" style="margin-bottom:20px">
      <p>Yang akan dilakukan:</p>
      <div class="cred-row"><span>admin</span><strong>admin123</strong></div>
      <div class="cred-row"><span>pegawai1</span><strong>pegawai123</strong></div>
      <div class="cred-row"><span>pegawai2</span><strong>pegawai123</strong></div>
    </div>
    <form method="POST">
      <button name="go" class="btn">⚡ Reset Password Sekarang</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
