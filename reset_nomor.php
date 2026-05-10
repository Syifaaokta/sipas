<?php
// reset_nomor.php — Reset counter nomor surat ke 0 (surat berikutnya = 001)
// Akses: http://localhost/sipas/reset_nomor.php | Hapus setelah selesai!
if (!in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'])) die('Akses ditolak.');
$host='localhost';$dbname='sipas_lapas';$user='root';$pass='';
$done=false;$msg='';
try{
    $pdo=new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4",$user,$pass,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

    if(isset($_POST['reset'])){
        // Set counter global ke 0 → surat berikutnya dapat nomor 001
        $pdo->exec("DELETE FROM nomor_surat_counter");
        $pdo->exec("INSERT INTO nomor_surat_counter(sub_kode_id,bulan,tahun,counter) VALUES(0,0,0,0)");
        $done=true;
        $msg='Counter berhasil direset! Surat berikutnya akan bernomor 001.';
    }

    $counter=(int)$pdo->query(
        "SELECT counter FROM nomor_surat_counter WHERE sub_kode_id=0 AND bulan=0 AND tahun=0"
    )->fetchColumn();
    $jumlahSurat=(int)$pdo->query("SELECT COUNT(*) FROM surat")->fetchColumn();
}catch(PDOException $e){$msg='Error: '.$e->getMessage();}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Nomor Surat</title>
<style>
*{box-sizing:border-box;font-family:'Segoe UI',sans-serif;margin:0;padding:0}
body{background:linear-gradient(135deg,#1e3560,#406AAF);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:#fff;border-radius:16px;padding:28px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(0,0,0,.3)}
h1{color:#1e3560;font-size:18px;font-weight:800;margin-bottom:6px}
p.sub{color:#9ca3af;font-size:12px;margin-bottom:20px}
.stat{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px}
.sbox{background:#f5f8ff;border:1px solid #c7d8f5;border-radius:10px;padding:12px;text-align:center}
.snum{font-size:22px;font-weight:800;color:#1e3560;font-family:monospace}
.slbl{font-size:10px;color:#6b7280;margin-top:3px}
.warn{background:#fffbea;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:11px;color:#92400e;margin-bottom:16px;line-height:1.7}
.success{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;text-align:center;margin-bottom:16px}
.success h2{color:#166534;font-size:15px;font-weight:800}
.success p{color:#166534;font-size:11px;margin-top:4px}
.btn{display:block;width:100%;padding:13px;font-weight:800;font-size:13px;border:none;border-radius:10px;cursor:pointer;text-align:center;text-decoration:none;margin-top:4px}
.btn-r{background:linear-gradient(135deg,#7f1d1d,#dc2626);color:#fff}
.btn-g{background:linear-gradient(135deg,#064e3b,#059669);color:#fff}
.note{font-size:11px;color:#9ca3af;text-align:center;margin-top:12px}
</style>
</head>
<body>
<div class="box">
  <h1>🔄 Reset Nomor Surat</h1>
  <p class="sub">Reset counter ke 0 — surat berikutnya bernomor 001</p>

  <div class="stat">
    <div class="sbox">
      <div class="snum"><?= $jumlahSurat??0 ?></div>
      <div class="slbl">Total Surat di DB</div>
    </div>
    <div class="sbox" style="background:<?= ($counter??0)==0?'#f0fdf4':'#f5f8ff' ?>;border-color:<?= ($counter??0)==0?'#bbf7d0':'#c7d8f5' ?>">
      <div class="snum" style="color:<?= ($counter??0)==0?'#166534':'#1e3560' ?>">
        <?= str_pad(($counter??0)+1,3,'0',STR_PAD_LEFT) ?>
      </div>
      <div class="slbl">Nomor Berikutnya</div>
    </div>
  </div>

  <?php if($done): ?>
    <div class="success">
      <h2>✅ Berhasil!</h2>
      <p><?= htmlspecialchars($msg) ?></p>
    </div>
    <a href="surat.php?action=tambah" class="btn btn-g">→ Tambah Surat Baru</a>
  <?php else: ?>
    <div class="warn">
      ⚠️ <strong>Perhatian:</strong><br>
      Reset ini hanya mereset <em>counter penomoran</em>, bukan menghapus data surat.<br>
      Data surat yang sudah ada tetap aman.<br>
      Surat berikutnya akan mendapat nomor <strong>001</strong>.
    </div>
    <form method="POST" onsubmit="return confirm('Yakin reset counter ke 001? Data surat tidak terhapus.')">
      <button name="reset" class="btn btn-r">⚡ Reset ke Nomor 001</button>
    </form>
    <a href="surat.php" class="btn" style="background:#f0f4fa;color:#406AAF;margin-top:8px">← Kembali</a>
  <?php endif; ?>
  <p class="note">Hapus file ini setelah selesai digunakan</p>
</div>
</body>
</html>
