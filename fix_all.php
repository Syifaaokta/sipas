<?php
// fix_all.php — Perbaiki semua masalah database SIPAS sekaligus
// Akses: http://localhost/sipas/fix_all.php | Hapus setelah selesai!
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1'])) die('Akses ditolak.');

$host='localhost'; $dbname='sipas_lapas'; $user='root'; $pass='';
$steps=[]; $done=false;

function exec_safe($pdo, $sql, &$steps, $label) {
    try {
        $pdo->exec($sql);
        $steps[] = ['ok', $label];
        return true;
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        // Abaikan error "sudah ada" atau "tidak ada"
        if (str_contains($msg,'1060') || // duplicate column
            str_contains($msg,'1091') || // can't drop, doesn't exist
            str_contains($msg,'1068') || // multiple PK
            str_contains($msg,'1061')    // duplicate key name
        ) {
            $steps[] = ['info', "$label (sudah ada, dilewati)"];
            return true;
        }
        $steps[] = ['err', "$label — Error: " . htmlspecialchars($msg)];
        return false;
    }
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);

    // Info awal
    $jumlahSurat = (int)$pdo->query("SELECT COUNT(*) FROM surat")->fetchColumn();
    $maxNomor    = (int)$pdo->query(
        "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(nomor_surat,'/',1) AS UNSIGNED)),0) FROM surat"
    )->fetchColumn();

    if (isset($_POST['fix'])) {

        // ═══════════════════════════════════════════════════
        // LANGKAH 1: Pastikan tabel kategori_surat ada
        // ═══════════════════════════════════════════════════
        exec_safe($pdo, "CREATE TABLE IF NOT EXISTS `kategori_surat` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `kode`       VARCHAR(20) NOT NULL UNIQUE,
            `nama`       VARCHAR(100) NOT NULL,
            `keterangan` TEXT DEFAULT NULL,
            `urutan`     TINYINT DEFAULT 0,
            `aktif`      TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", $steps, 'Tabel kategori_surat dicek/dibuat');

        // ═══════════════════════════════════════════════════
        // LANGKAH 2: Pastikan tabel sub_kode_surat ada
        // ═══════════════════════════════════════════════════
        exec_safe($pdo, "CREATE TABLE IF NOT EXISTS `sub_kode_surat` (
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
            `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4", $steps, 'Tabel sub_kode_surat dicek/dibuat');

        // ═══════════════════════════════════════════════════
        // LANGKAH 3: Tabel nomor_surat_counter TANPA FK
        // ═══════════════════════════════════════════════════
        exec_safe($pdo, "DROP TABLE IF EXISTS `nomor_surat_counter`", $steps, 'Tabel counter lama dihapus');

        exec_safe($pdo, "CREATE TABLE `nomor_surat_counter` (
            `id`          INT AUTO_INCREMENT PRIMARY KEY,
            `sub_kode_id` INT NOT NULL DEFAULT 0 COMMENT '0=counter global untuk semua surat',
            `bulan`       TINYINT NOT NULL DEFAULT 0,
            `tahun`       SMALLINT NOT NULL DEFAULT 0,
            `counter`     INT NOT NULL DEFAULT 0,
            `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uk_sub_bulan_tahun` (`sub_kode_id`,`bulan`,`tahun`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tidak ada FK — sub_kode_id=0 untuk counter global'",
        $steps, 'Tabel counter baru dibuat (tanpa FK)');

        // ═══════════════════════════════════════════════════
        // LANGKAH 4: Tambah kolom ke tabel surat jika belum ada
        // ═══════════════════════════════════════════════════
        exec_safe($pdo,
            "ALTER TABLE `surat` ADD COLUMN `sub_kode_id` INT DEFAULT NULL AFTER `kode_surat`",
            $steps, 'Kolom sub_kode_id ditambah ke tabel surat');

        exec_safe($pdo,
            "ALTER TABLE `surat` ADD COLUMN `kategori_id` INT DEFAULT NULL AFTER `sub_kode_id`",
            $steps, 'Kolom kategori_id ditambah ke tabel surat');

        // ═══════════════════════════════════════════════════
        // LANGKAH 5: Isi data contoh kategori & sub kode jika kosong
        // ═══════════════════════════════════════════════════
        $jmlKat = (int)$pdo->query("SELECT COUNT(*) FROM kategori_surat")->fetchColumn();
        if ($jmlKat === 0) {
            $fmt = '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
            $pdo->exec("INSERT INTO kategori_surat (kode,nama,keterangan,urutan) VALUES
                ('PK','Pemasyarakatan','Surat terkait pembinaan warga binaan',1),
                ('TU','Tata Usaha','Surat administrasi internal lapas',2),
                ('HK','Hukum & Kepegawaian','SK, ST, dan surat kepegawaian',3)");

            $pkId = $pdo->query("SELECT id FROM kategori_surat WHERE kode='PK'")->fetchColumn();
            $tuId = $pdo->query("SELECT id FROM kategori_surat WHERE kode='TU'")->fetchColumn();
            $hkId = $pdo->query("SELECT id FROM kategori_surat WHERE kode='HK'")->fetchColumn();

            $ins = $pdo->prepare("INSERT IGNORE INTO sub_kode_surat
                (kategori_id,kode,nama,instansi,format_nomor,nomor_awal,pad_digit,urutan) VALUES (?,?,?,?,?,1,3,?)");
            $ins->execute([$pkId,'PK-DEWASA','PK Dewasa','LPMGL',$fmt,1]);
            $ins->execute([$pkId,'PK-ANAK','PK Anak','LPMGL',$fmt,2]);
            $ins->execute([$pkId,'PK-ASIMILASI','PK Asimilasi','LPMGL',$fmt,3]);
            $ins->execute([$pkId,'PK-PB','PK Pembebasan Bersyarat','LPMGL',$fmt,4]);
            $ins->execute([$tuId,'TU-IN','Surat Masuk TU','LPMGL',$fmt,1]);
            $ins->execute([$tuId,'TU-OUT','Surat Keluar TU','LPMGL',$fmt,2]);
            $ins->execute([$tuId,'TU-DISP','Disposisi','LPMGL',$fmt,3]);
            $ins->execute([$hkId,'SK','Surat Keputusan','LPMGL',$fmt,1]);
            $ins->execute([$hkId,'ST','Surat Tugas','LPMGL',$fmt,2]);
            $steps[] = ['ok','Data contoh: 3 kategori &amp; 9 sub kode diisi'];
        } else {
            $steps[] = ['info','Kategori &amp; sub kode sudah ada, dilewati'];
        }

        // ═══════════════════════════════════════════════════
        // LANGKAH 6: Set counter global berdasarkan nomor tertinggi
        // ═══════════════════════════════════════════════════
        $pdo->prepare(
            "INSERT INTO nomor_surat_counter (sub_kode_id,bulan,tahun,counter) VALUES (0,0,0,?)
             ON DUPLICATE KEY UPDATE counter=VALUES(counter)"
        )->execute([$maxNomor]);
        $next = str_pad($maxNomor+1,3,'0',STR_PAD_LEFT);
        $steps[] = ['ok',"Counter global: nilai=$maxNomor → nomor berikutnya <strong>$next</strong>"];

        // ═══════════════════════════════════════════════════
        // LANGKAH 7: Update sub_kode_id di surat lama
        // ═══════════════════════════════════════════════════
        $semuaSub = $pdo->query("SELECT id,kode FROM sub_kode_surat")->fetchAll();
        $upd = 0;
        foreach ($semuaSub as $s) {
            $q = $pdo->prepare(
                "UPDATE surat SET
                    sub_kode_id = ?,
                    kategori_id = (SELECT kategori_id FROM sub_kode_surat WHERE id=? LIMIT 1)
                 WHERE kode_surat = ? AND (sub_kode_id IS NULL OR sub_kode_id = 0)"
            );
            $q->execute([$s['id'],$s['id'],$s['kode']]);
            $upd += $q->rowCount();
        }
        if ($upd > 0) $steps[] = ['ok',"$upd surat lama: sub_kode_id &amp; kategori_id dilengkapi"];

        $steps[] = ['ok','✅ <strong>Semua perbaikan selesai!</strong>'];
        $done = true;
    }

    // Info kondisi database sekarang
    $colCheck = $pdo->query(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA='$dbname' AND TABLE_NAME='surat'
         AND COLUMN_NAME IN ('sub_kode_id','kategori_id')"
    )->fetchAll(PDO::FETCH_COLUMN);

    $counterRows = $pdo->query("SELECT * FROM nomor_surat_counter ORDER BY sub_kode_id,bulan,tahun LIMIT 10")->fetchAll();

    $fkCheck = $pdo->query(
        "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA='$dbname' AND TABLE_NAME='nomor_surat_counter'
         AND CONSTRAINT_TYPE='FOREIGN KEY'"
    )->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    $steps[] = ['err','Fatal: '.htmlspecialchars($e->getMessage())];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Fix All SIPAS</title>
<style>
*{box-sizing:border-box;font-family:'Segoe UI',sans-serif;margin:0;padding:0}
body{background:linear-gradient(160deg,#1e3560,#406AAF);min-height:100vh;padding:20px;display:flex;justify-content:center}
.wrap{width:100%;max-width:620px}
.card{background:#fff;border-radius:14px;box-shadow:0 20px 50px rgba(0,0,0,.25);overflow:hidden;margin-bottom:12px}
.hdr{background:linear-gradient(135deg,#1e3560,#406AAF);padding:14px 18px;position:relative}
.hdr::after{content:'';position:absolute;bottom:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,#F7DD7D,transparent)}
.hdr h1{color:#fff;font-size:14px;font-weight:800}
.hdr p{color:rgba(255,255,255,.5);font-size:11px;margin-top:2px}
.body{padding:16px 18px}
.step{display:flex;gap:8px;padding:7px 11px;border-radius:8px;font-size:12px;margin-bottom:5px;align-items:flex-start;line-height:1.5}
.ok  {background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.err {background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.info{background:#eef3fc;border:1px solid #c7d8f5;color:#1e3560}
.g3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px}
.ibox{background:#f5f8ff;border:1px solid #c7d8f5;border-radius:10px;padding:10px;text-align:center}
.inum{font-size:20px;font-weight:800;color:#1e3560;font-family:monospace}
.ilbl{font-size:10px;color:#6b7280;margin-top:2px}
.btn{display:block;width:100%;padding:12px;background:linear-gradient(135deg,#1e3560,#406AAF);color:#fff;font-weight:800;font-size:13px;border:none;border-radius:10px;cursor:pointer;text-align:center;text-decoration:none}
.btn-g{background:linear-gradient(135deg,#064e3b,#059669)}
.warn{background:#fffbea;border:1px solid #fde68a;border-radius:10px;padding:10px 14px;font-size:11px;color:#92400e;margin-top:10px}
table{width:100%;border-collapse:collapse;font-size:11px}
th{padding:5px 8px;text-align:left;font-size:9px;font-weight:700;color:#406AAF;text-transform:uppercase;border-bottom:1px solid #e2ecf9;background:#f5f8ff}
td{padding:6px 8px;border-bottom:1px solid #f0f4fa;color:#374151}
.b{background:#eef3fc;color:#1e3560;padding:1px 6px;border-radius:4px;font-family:monospace;font-size:10px;font-weight:700;border:1px solid #c7d8f5}
.bg{background:#f0fdf4;color:#166534;border-color:#bbf7d0}
.bw{background:#fef2f2;color:#991b1b;border-color:#fecaca}
code{background:#f0f4fa;padding:1px 4px;border-radius:3px;font-size:10px}
.chk{display:flex;align-items:center;gap:6px;padding:6px 0;font-size:12px;border-bottom:1px solid #f0f4fa}
.chk:last-child{border:none}
</style>
</head>
<body>
<div class="wrap">

<div class="card">
  <div class="hdr">
    <h1>🔧 Fix All — Perbaiki Semua Masalah Database SIPAS</h1>
    <p>Tambah kolom, buat tabel counter tanpa FK, isi data awal</p>
  </div>
  <div class="body">

    <!-- Stat -->
    <div class="g3">
      <div class="ibox">
        <div class="inum"><?= $jumlahSurat ?? 0 ?></div>
        <div class="ilbl">Total Surat</div>
      </div>
      <div class="ibox">
        <div class="inum"><?= $maxNomor ?? 0 ?></div>
        <div class="ilbl">Nomor Max</div>
      </div>
      <div class="ibox" style="background:#f0fdf4;border-color:#bbf7d0">
        <div class="inum" style="color:#166534"><?= str_pad(($maxNomor??0)+1,3,'0',STR_PAD_LEFT) ?></div>
        <div class="ilbl" style="color:#166534">Nomor Berikutnya</div>
      </div>
    </div>

    <!-- Cek kondisi saat ini -->
    <?php if (!$done): ?>
    <div style="background:#f8faff;border:1px solid #e2ecf9;border-radius:10px;padding:12px;margin-bottom:14px">
      <p style="font-size:11px;font-weight:700;color:#2d4f87;margin-bottom:8px">Kondisi Database Saat Ini:</p>
      <div class="chk">
        <?php $hasSub = in_array('sub_kode_id',$colCheck??[]); ?>
        <span><?= $hasSub?'✅':'❌' ?></span>
        <span style="color:<?= $hasSub?'#166534':'#991b1b' ?>">
          Kolom <code>sub_kode_id</code> di tabel surat: <?= $hasSub?'Ada':'Belum ada' ?>
        </span>
      </div>
      <div class="chk">
        <?php $hasKat = in_array('kategori_id',$colCheck??[]); ?>
        <span><?= $hasKat?'✅':'❌' ?></span>
        <span style="color:<?= $hasKat?'#166534':'#991b1b' ?>">
          Kolom <code>kategori_id</code> di tabel surat: <?= $hasKat?'Ada':'Belum ada' ?>
        </span>
      </div>
      <div class="chk">
        <?php $hasFk = !empty($fkCheck??[]); ?>
        <span><?= $hasFk?'⚠️':'✅' ?></span>
        <span style="color:<?= $hasFk?'#92400e':'#166534' ?>">
          Foreign Key di counter: <?= $hasFk?'Masih ada (akan dihapus)':'Tidak ada (sudah bersih)' ?>
        </span>
      </div>
      <div class="chk">
        <?php $hasGlobal = !empty(array_filter($counterRows??[], fn($r)=>$r['sub_kode_id']==0)); ?>
        <span><?= $hasGlobal?'✅':'❌' ?></span>
        <span style="color:<?= $hasGlobal?'#166534':'#991b1b' ?>">
          Counter global (sub_kode_id=0): <?= $hasGlobal?'Ada':'Belum ada' ?>
        </span>
      </div>
    </div>
    <?php endif; ?>

    <!-- Hasil langkah -->
    <?php foreach ($steps as $s): ?>
    <div class="step <?= $s[0] ?>">
      <span style="flex-shrink:0"><?= $s[0]==='ok'?'✅':($s[0]==='info'?'ℹ️':'❌') ?></span>
      <span><?= $s[1] ?></span>
    </div>
    <?php endforeach; ?>

    <?php if ($done): ?>
      <a href="surat.php?action=tambah" class="btn btn-g" style="margin-top:12px">
        → Coba Tambah Surat Sekarang
      </a>
      <div class="warn">⚠️ Segera hapus <code>fix_all.php</code> dari folder sipas!</div>
    <?php else: ?>
      <div class="warn" style="margin-bottom:12px">
        Akan memperbaiki: tambah kolom <code>sub_kode_id</code> &amp;
        <code>kategori_id</code> ke tabel surat, buat ulang tabel counter
        tanpa FK, isi data kategori, dan set counter global.
      </div>
      <form method="POST">
        <button type="submit" name="fix" class="btn">⚡ Perbaiki Semua Sekarang</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- Counter rows -->
<?php if (!empty($counterRows)): ?>
<div class="card">
  <div class="hdr"><h1>📊 Tabel Counter Sekarang</h1></div>
  <div class="body">
    <table>
      <thead><tr><th>sub_kode_id</th><th>bulan</th><th>tahun</th><th>counter</th><th>status</th></tr></thead>
      <tbody>
        <?php foreach ($counterRows as $r): ?>
        <tr>
          <td><span class="b <?= $r['sub_kode_id']==0?'bg':'' ?>"><?= $r['sub_kode_id']==0?'🌐 GLOBAL (0)':$r['sub_kode_id'] ?></span></td>
          <td style="font-family:monospace"><?= $r['bulan']==0?'—':$r['bulan'] ?></td>
          <td style="font-family:monospace"><?= $r['tahun']==0?'—':$r['tahun'] ?></td>
          <td style="font-family:monospace;font-weight:700;font-size:13px;color:#1e3560"><?= $r['counter'] ?></td>
          <td>
            <span class="b <?= ($r['sub_kode_id']==0)?'bg':'bw' ?>">
              <?= ($r['sub_kode_id']==0)?'✅ Global':'⚠️ Lama' ?>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

</div>
</body>
</html>
