<?php
// ============================================================
// surat.php
// Halaman CRUD surat — Tambah, Edit, Hapus, Detail, List
// ============================================================

session_start();
require_once 'koneksi.php';
requireLogin();

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$msg    = '';
$msgType = 'success';

// ============================================================
// PROSES POST (Tambah / Edit / Hapus)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- TAMBAH SURAT (V2: sistem kode hierarki) ----
    if ($action === 'tambah') {
        try {
            $subKodeId  = (int)($_POST['sub_kode_id'] ?? 0);
            $kategoriId = (int)($_POST['kategori_id'] ?? 0);
            $jenis      = $_POST['jenis_surat']  ?? '';
            $tanggal    = $_POST['tanggal_surat'] ?? '';
            $perihal    = trim($_POST['perihal']  ?? '');
            $pengirim   = trim($_POST['pengirim'] ?? '');
            $tujuan     = trim($_POST['tujuan']   ?? '');
            $status     = $_POST['status']        ?? 'draft';
            $catatan    = trim($_POST['catatan']  ?? '');

            // Validasi field wajib
            if (!$subKodeId || !$jenis || !$tanggal || !$perihal || !$pengirim || !$tujuan) {
                throw new Exception('Semua field wajib diisi termasuk Kategori dan Sub Kode Surat.');
            }

            $validJenis  = ['masuk','keluar'];
            $validStatus = ['draft','diproses','selesai'];
            if (!in_array($jenis, $validJenis))   throw new Exception('Jenis surat tidak valid.');
            if (!in_array($status, $validStatus)) throw new Exception('Status tidak valid.');

            // === GENERATE NOMOR SURAT V2 (anti-duplikasi, dari sub kode) ===
            $tsBulan = (int)date('n', strtotime($tanggal));
            $tsTahun = (int)date('Y', strtotime($tanggal));
            $genResult  = generateNomorSuratV2($subKodeId, $tsBulan, $tsTahun);
            $nomorSurat = $genResult['nomor'];

            // Ambil kode_surat dari sub kode untuk backward-compat
            $subRow = $db->prepare("SELECT kode, kategori_id FROM sub_kode_surat WHERE id=?");
            $subRow->execute([$subKodeId]);
            $subInfo = $subRow->fetch();
            $kodeSurat = $subInfo['kode'] ?? '';
            $kategoriId= $subInfo['kategori_id'] ?? 0;

            // === UPLOAD FILE ===
            $namaFile = null;
            if (!empty($_FILES['file_surat']['name'])) {
                $namaFile = uploadFile($_FILES['file_surat']);
            }

            // Simpan ke database
            $stmt = $db->prepare(
                "INSERT INTO surat
                    (nomor_surat, kode_surat, sub_kode_id, kategori_id,
                     jenis_surat, tanggal_surat, perihal, pengirim, tujuan,
                     status, file_surat, catatan, dibuat_oleh)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $nomorSurat, $kodeSurat, $subKodeId, $kategoriId,
                $jenis, $tanggal, $perihal, $pengirim, $tujuan,
                $status, $namaFile, $catatan, $_SESSION['user_id']
            ]);

            $msg    = "✅ Surat berhasil dibuat! Nomor: <strong>{$nomorSurat}</strong>";
            $action = 'list';

        } catch (Exception $e) {
            $msg     = '❌ ' . $e->getMessage();
            $msgType = 'error';
        }
    }

    // ---- EDIT SURAT ----
    elseif ($action === 'edit' && $id > 0) {
        try {
            $jenis   = $_POST['jenis_surat']  ?? '';
            $tanggal = $_POST['tanggal_surat'] ?? '';
            $perihal = trim($_POST['perihal']  ?? '');
            $pengirim= trim($_POST['pengirim'] ?? '');
            $tujuan  = trim($_POST['tujuan']   ?? '');
            $status  = $_POST['status']        ?? 'draft';
            $catatan = trim($_POST['catatan']  ?? '');

            if (!$jenis || !$tanggal || !$perihal || !$pengirim || !$tujuan) {
                throw new Exception('Semua field wajib diisi.');
            }

            // Cek surat ada
            $existing = $db->prepare("SELECT * FROM surat WHERE id = ?");
            $existing->execute([$id]);
            $suratLama = $existing->fetch();
            if (!$suratLama) throw new Exception('Surat tidak ditemukan.');

            // ============================================================
            // CEK HAK AKSES EDIT
            // - Admin   : bisa edit surat siapapun + bisa ubah kode_surat
            // - Pegawai : HANYA bisa edit surat miliknya sendiri
            // ============================================================
            $isAdmin      = ($_SESSION['role'] === 'admin');
            $isMilikSendiri = ((int)$suratLama['dibuat_oleh'] === (int)$_SESSION['user_id']);

            if (!$isAdmin && !$isMilikSendiri) {
                throw new Exception('Anda tidak memiliki izin mengedit surat ini. Hanya pembuat surat atau admin yang dapat mengedit.');
            }

            // Upload file baru jika ada
            $namaFile = $suratLama['file_surat'];
            if (!empty($_FILES['file_surat']['name'])) {
                if ($namaFile && file_exists(UPLOAD_DIR . $namaFile)) {
                    unlink(UPLOAD_DIR . $namaFile);
                }
                $namaFile = uploadFile($_FILES['file_surat']);
            }

            if ($isAdmin) {
                // Admin boleh ubah kode_surat
                $kodeBaru  = $_POST['kode_surat'] ?? $suratLama['kode_surat'];
                $validKode = ['UND','SK','ST','INT'];
                if (!in_array($kodeBaru, $validKode)) throw new Exception('Kode surat tidak valid.');

                if ($kodeBaru !== $suratLama['kode_surat']) {
                    // Kode berubah → nomor surat harus di-generate ulang
                    $tsBulan   = (int)date('n', strtotime($tanggal));
                    $tsTahun   = (int)date('Y', strtotime($tanggal));
                    $nomorBaru = generateNomorSurat($kodeBaru, $tsBulan, $tsTahun);
                    $db->prepare(
                        "UPDATE surat SET nomor_surat=?, kode_surat=?, jenis_surat=?, tanggal_surat=?,
                         perihal=?, pengirim=?, tujuan=?, status=?, file_surat=?, catatan=? WHERE id=?"
                    )->execute([$nomorBaru, $kodeBaru, $jenis, $tanggal,
                                $perihal, $pengirim, $tujuan, $status, $namaFile, $catatan, $id]);
                    $msg = "✅ Surat diperbarui. Nomor baru: <strong>{$nomorBaru}</strong>";
                } else {
                    // Kode sama → update biasa
                    $db->prepare(
                        "UPDATE surat SET kode_surat=?, jenis_surat=?, tanggal_surat=?,
                         perihal=?, pengirim=?, tujuan=?, status=?, file_surat=?, catatan=? WHERE id=?"
                    )->execute([$kodeBaru, $jenis, $tanggal,
                                $perihal, $pengirim, $tujuan, $status, $namaFile, $catatan, $id]);
                    $msg = '✅ Surat berhasil diperbarui.';
                }
            } else {
                // Pegawai: tidak boleh ubah kode_surat
                $db->prepare(
                    "UPDATE surat SET jenis_surat=?, tanggal_surat=?, perihal=?,
                     pengirim=?, tujuan=?, status=?, file_surat=?, catatan=? WHERE id=?"
                )->execute([$jenis, $tanggal, $perihal,
                            $pengirim, $tujuan, $status, $namaFile, $catatan, $id]);
                $msg = '✅ Surat berhasil diperbarui.';
            }

            $action = 'list';

        } catch (Exception $e) {
            $msg     = '❌ ' . $e->getMessage();
            $msgType = 'error';
        }
    }

    // ---- HAPUS SURAT ----
    elseif ($action === 'hapus' && $id > 0) {
        // Hanya admin yang bisa hapus
        if ($_SESSION['role'] !== 'admin') {
            $msg     = '❌ Anda tidak memiliki izin untuk menghapus surat.';
            $msgType = 'error';
        } else {
            try {
                // Hapus file jika ada
                $row = $db->prepare("SELECT file_surat FROM surat WHERE id = ?");
                $row->execute([$id]);
                $f = $row->fetchColumn();
                if ($f && file_exists(UPLOAD_DIR . $f)) unlink(UPLOAD_DIR . $f);

                $db->prepare("DELETE FROM surat WHERE id = ?")->execute([$id]);
                $msg    = '✅ Surat berhasil dihapus.';
                $action = 'list';

            } catch (Exception $e) {
                $msg     = '❌ ' . $e->getMessage();
                $msgType = 'error';
            }
        }
    }
}

// ============================================================
// Fungsi upload file
// ============================================================
function uploadFile(array $file): string {
    $allowedTypes = ['application/pdf', 'application/msword',
                     'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $allowedExts  = ['pdf', 'doc', 'docx'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Upload gagal. Kode error: ' . $file['error']);
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception('File terlalu besar. Maksimal 5MB.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        throw new Exception('Format file tidak didukung. Gunakan PDF, DOC, atau DOCX.');
    }

    // Buat nama file unik untuk mencegah overwrite
    $namaFile = uniqid('surat_', true) . '.' . $ext;
    $tujuan   = UPLOAD_DIR . $namaFile;

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        throw new Exception('Gagal menyimpan file. Periksa izin folder uploads.');
    }

    return $namaFile;
}

// ============================================================
// AMBIL DATA untuk tampilan
// ============================================================

// Ambil satu surat untuk edit / detail
$suratData = null;
if (in_array($action, ['edit', 'detail']) && $id > 0) {
    $stmt = $db->prepare(
        "SELECT s.*, u.nama_lengkap AS dibuat_nama
         FROM surat s LEFT JOIN users u ON s.dibuat_oleh = u.id
         WHERE s.id = ?"
    );
    $stmt->execute([$id]);
    $suratData = $stmt->fetch();
    if (!$suratData) {
        $msg    = '❌ Surat tidak ditemukan.';
        $msgType = 'error';
        $action  = 'list';
    } elseif ($action === 'edit') {
        // Cek hak akses tampil form edit (server-side guard)
        $isAdmin      = ($_SESSION['role'] === 'admin');
        $isMilikSendiri = ((int)$suratData['dibuat_oleh'] === (int)$_SESSION['user_id']);
        if (!$isAdmin && !$isMilikSendiri) {
            $msg     = '❌ Anda tidak memiliki izin mengedit surat ini. Hanya pembuat surat atau admin yang dapat mengedit.';
            $msgType = 'error';
            $action  = 'detail'; // Redirect ke detail saja
        }
    }
}

// Query list dengan filter & pencarian
$search      = trim($_GET['search'] ?? '');
$filterJenis = $_GET['jenis']  ?? '';
$filterStatus= $_GET['status_filter'] ?? '';
$filterTglMulai = $_GET['tgl_mulai'] ?? '';
$filterTglAkhir = $_GET['tgl_akhir'] ?? '';
$page        = max(1, (int)($_GET['page'] ?? 1));
$perPage     = 15;
$offset      = ($page - 1) * $perPage;

// Bangun query dinamis berdasarkan filter
$where  = [];
$params = [];

if ($search) {
    $where[]  = "(s.nomor_surat LIKE ? OR s.perihal LIKE ? OR s.pengirim LIKE ? OR s.tujuan LIKE ?)";
    $like     = "%{$search}%";
    $params   = array_merge($params, [$like, $like, $like, $like]);
}
if ($filterJenis)  { $where[] = "s.jenis_surat = ?";  $params[] = $filterJenis; }
if ($filterStatus) { $where[] = "s.status = ?";        $params[] = $filterStatus; }
if ($filterTglMulai) { $where[] = "s.tanggal_surat >= ?"; $params[] = $filterTglMulai; }
if ($filterTglAkhir) { $where[] = "s.tanggal_surat <= ?"; $params[] = $filterTglAkhir; }

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Hitung total untuk pagination
$totalRows = $db->prepare("SELECT COUNT(*) FROM surat s {$whereSql}");
$totalRows->execute($params);
$totalRows = (int)$totalRows->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

// Ambil data surat
$listSurat = $db->prepare(
    "SELECT s.*, u.nama_lengkap AS dibuat_nama
     FROM surat s LEFT JOIN users u ON s.dibuat_oleh = u.id
     {$whereSql}
     ORDER BY s.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}"
);
$listSurat->execute($params);
$listSurat = $listSurat->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= match($action) {
            'tambah' => 'Tambah Surat',
            'edit'   => 'Edit Surat',
            'detail' => 'Detail Surat',
            default  => 'Data Surat'
        } ?> — SIPAS
    </title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        :root { --biru:#406AAF; --biru-tua:#2d4f87; --biru-gelap:#1e3560; --kuning:#F7DD7D; }
        body { background: #f0f4fa; }
        @media (min-width: 1024px) { .main-content { margin-left: 256px; } }
        .input-field {
            width: 100%;
            padding: 0.625rem 1rem;
            border: 1.5px solid #dce8f8;
            border-radius: 10px;
            background: #f8faff;
            font-size: 0.875rem;
            color: #1e3560;
            transition: all 0.2s;
        }
        .input-field:focus {
            outline: none;
            border-color: #406AAF;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(64,106,175,0.12);
        }
        .btn-primary {
            background: linear-gradient(135deg, #1e3560, #406AAF);
            color: #fff;
            padding: 0.625rem 1.5rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.875rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            text-decoration: none;
        }
        .btn-primary:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(64,106,175,0.35); }
        .btn-secondary {
            background: #f0f4fa;
            color: #406AAF;
            padding: 0.625rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s;
            border: 1.5px solid #c7d8f5;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }
        .btn-secondary:hover { background:#e2ecf9; }
        .label { display:block; font-size:0.8125rem; font-weight:700; color:#2d4f87; margin-bottom:0.375rem; }
        .form-group { margin-bottom: 1.25rem; }
        .tbl-head-row { background: linear-gradient(135deg, #1e3560, #2d4f87); }
        .tbl-head-row th { color: #F7DD7D !important; }
        .badge-no { background:#eef3fc; color:#1e3560; font-family:monospace; font-size:11px; font-weight:700; padding:3px 8px; border-radius:6px; border:1px solid #c7d8f5; white-space:nowrap; }
        .page-header-bar {
            background: linear-gradient(135deg, #1e3560, #406AAF);
            border-radius: 14px; padding: 18px 24px;
            position: relative; overflow: hidden; margin-bottom: 20px;
        }
        .page-header-bar::after {
            content:''; position:absolute; bottom:0; left:0; right:0; height:2px;
            background: linear-gradient(90deg, transparent, #F7DD7D, transparent);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

    <?php require_once 'includes/sidebar.php'; ?>

    <main class="main-content pt-16 min-h-screen">
        <div class="p-6 max-w-7xl mx-auto">

            <!-- Notifikasi pesan -->
            <?php if ($msg): ?>
            <div class="mb-6 p-4 rounded-xl border flex items-start gap-3
                <?= $msgType === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' ?>">
                <span class="flex-shrink-0 mt-0.5">
                    <?= $msgType === 'error' ? '⚠️' : '✅' ?>
                </span>
                <p class="text-sm font-medium"><?= $msg ?></p>
            </div>
            <?php endif; ?>

            <?php
            // ================================================================
            // VIEW: FORM TAMBAH
            // ================================================================
            if ($action === 'tambah'):
            ?>
            <div class="mb-6 flex items-center gap-4">
                <a href="surat.php" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Kembali
                </a>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Tambah Surat Baru</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Nomor surat akan digenerate otomatis oleh sistem</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-3xl">

                <!-- Info anti duplikasi -->
                <div class="mb-5 p-4 rounded-xl flex gap-3" style="background:#eef3fc;border:1px solid #c7d8f5">
                    <span style="font-size:18px;flex-shrink:0">&#128274;</span>
                    <div>
                        <p class="text-sm font-bold" style="color:#1e3560">Sistem Anti Tabrakan Aktif</p>
                        <p class="text-xs mt-0.5" style="color:#406AAF">
                            Pilih kategori lalu sub kode surat. Nomor akan di-generate otomatis dan unik
                            menggunakan database transaction lock — aman untuk banyak pengguna bersamaan.
                        </p>
                    </div>
                </div>

                <?php
                // Ambil semua kategori + sub kode untuk dropdown bertingkat
                $katList = getKategoriDenganSub();
                ?>

                <form method="POST" action="surat.php?action=tambah" enctype="multipart/form-data" novalidate>

                    <!-- ── STEP 1: Pilih Kategori + Sub Kode (bertingkat) ─── -->
                    <div class="p-4 rounded-xl mb-5" style="background:#f5f8ff;border:1.5px solid #c7d8f5">
                        <p class="text-xs font-bold mb-3" style="color:#2d4f87">
                            &#128196; Langkah 1 — Pilih Kategori &amp; Jenis Surat
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                            <!-- Dropdown Kategori Utama -->
                            <div class="form-group" style="margin-bottom:0">
                                <label class="label">Kategori Surat <span class="text-red-500">*</span></label>
                                <select id="sel-kategori" class="input-field" onchange="loadSubKode(this.value)" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($katList as $kat): ?>
                                    <?php if (!empty($kat['sub'])): ?>
                                    <option value="<?= $kat['id'] ?>"
                                        data-sub='<?= htmlspecialchars(json_encode($kat['sub']), ENT_QUOTES) ?>'>
                                        <?= sanitize($kat['kode']) ?> — <?= sanitize($kat['nama']) ?>
                                    </option>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Dropdown Sub Kode (diisi oleh JS) -->
                            <div class="form-group" style="margin-bottom:0">
                                <label class="label">Sub Kode / Jenis Surat <span class="text-red-500">*</span></label>
                                <select id="sel-sub" name="sub_kode_id" class="input-field"
                                    onchange="updatePreviewNomor(this)" required disabled>
                                    <option value="">-- Pilih Kategori dulu --</option>
                                </select>
                                <input type="hidden" name="kategori_id" id="inp-kat-id">
                            </div>
                        </div>

                        <!-- Preview nomor surat -->
                        <div id="preview-wrap" class="mt-4 hidden">
                            <div class="flex items-center gap-3 p-3 rounded-xl"
                                style="background:#fff;border:1.5px solid #c7d8f5">
                                <svg class="w-4 h-4 flex-shrink-0" style="color:#406AAF"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                </svg>
                                <div>
                                    <p class="text-xs" style="color:#9ca3af">Preview nomor surat berikutnya:</p>
                                    <p id="preview-nomor" class="font-mono font-bold text-sm" style="color:#1e3560">—</p>
                                </div>
                                <span class="ml-auto text-xs px-2 py-0.5 rounded-full font-semibold"
                                    style="background:#f0fdf4;color:#166534;border:1px solid #bbf7d0">
                                    Realtime
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- ── STEP 2: Data Surat ──────────────────────────── -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">

                        <!-- Jenis Surat -->
                        <div class="form-group">
                            <label class="label">Jenis Surat <span class="text-red-500">*</span></label>
                            <select name="jenis_surat" class="input-field" required>
                                <option value="">-- Pilih Jenis --</option>
                                <option value="masuk">Surat Masuk</option>
                                <option value="keluar">Surat Keluar</option>
                            </select>
                        </div>

                        <!-- Tanggal Surat -->
                        <div class="form-group">
                            <label class="label">Tanggal Surat <span class="text-red-500">*</span></label>
                            <input type="date" name="tanggal_surat" class="input-field"
                                value="<?= date('Y-m-d') ?>" required>
                            <p class="text-xs mt-1" style="color:#9ca3af">
                                Bulan &amp; tahun menentukan counter nomor
                            </p>
                        </div>

                        <!-- Pengirim -->
                        <div class="form-group">
                            <label class="label">Pengirim <span class="text-red-500">*</span></label>
                            <input type="text" name="pengirim" class="input-field"
                                placeholder="Nama / instansi pengirim" required>
                        </div>

                        <!-- Tujuan -->
                        <div class="form-group">
                            <label class="label">Tujuan <span class="text-red-500">*</span></label>
                            <input type="text" name="tujuan" class="input-field"
                                placeholder="Nama / instansi tujuan" required>
                        </div>

                        <!-- Status -->
                        <div class="form-group md:col-span-2">
                            <label class="label">Status</label>
                            <div class="flex gap-3">
                                <?php foreach (['draft'=>'Draft','diproses'=>'Diproses','selesai'=>'Selesai'] as $v=>$l): ?>
                                <label class="flex items-center gap-2 cursor-pointer px-3 py-2 rounded-xl flex-1"
                                    style="border:1.5px solid #e2ecf9;background:#f8faff">
                                    <input type="radio" name="status" value="<?= $v ?>"
                                        <?= $v==='draft'?'checked':'' ?> class="accent-blue-700">
                                    <span class="text-xs font-semibold" style="color:#1e3560"><?= $l ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>

                    <!-- Perihal -->
                    <div class="form-group">
                        <label class="label">Perihal <span class="text-red-500">*</span></label>
                        <input type="text" name="perihal" class="input-field"
                            placeholder="Perihal / isi singkat surat" required>
                    </div>

                    <!-- Catatan -->
                    <div class="form-group">
                        <label class="label">Catatan Tambahan</label>
                        <textarea name="catatan" rows="2" class="input-field"
                            placeholder="Catatan opsional..."></textarea>
                    </div>

                    <!-- Upload File -->
                    <div class="form-group">
                        <label class="label">Upload Dokumen</label>
                        <div class="border-2 border-dashed rounded-xl p-5 text-center cursor-pointer transition-all"
                            style="border-color:#c7d8f5;background:#f8faff"
                            onmouseover="this.style.borderColor='#406AAF';this.style.background='#eef3fc'"
                            onmouseout="this.style.borderColor='#c7d8f5';this.style.background='#f8faff'"
                            onclick="document.getElementById('file_surat').click()">
                            <input type="file" id="file_surat" name="file_surat"
                                accept=".pdf,.doc,.docx" class="hidden"
                                onchange="showFileName(this)">
                            <svg class="w-7 h-7 mx-auto mb-2" style="color:#c7d8f5"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                            <p id="file-name-display" class="text-sm" style="color:#9ca3af">
                                Klik untuk pilih file PDF/DOC/DOCX
                            </p>
                            <p class="text-xs mt-1" style="color:#c7d8f5">Maks. 5MB</p>
                        </div>
                    </div>

                    <!-- Tombol aksi -->
                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="btn-primary flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Simpan Surat
                        </button>
                        <a href="surat.php" class="btn-secondary">Batal</a>
                    </div>
                </form>
            </div>


            <script>
            // Fungsi loadSubKode & updatePreviewNomor ada di bawah (script utama)
            </script>


            <?php
            // ================================================================
            // VIEW: FORM EDIT
            // ================================================================
            elseif ($action === 'edit' && $suratData):
            ?>
            <div class="mb-6 flex items-center gap-4">
                <a href="surat.php" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Kembali
                </a>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Edit Surat</h2>
                    <p class="text-xs font-mono text-blue-600 mt-0.5"><?= sanitize($suratData['nomor_surat']) ?></p>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-3xl">

                <?php
                $_isAdmin = ($_SESSION['role'] === 'admin');
                $_isMilik = ((int)$suratData['dibuat_oleh'] === (int)$_SESSION['user_id']);
                ?>

                <!-- Info hak akses -->
                <?php if ($_isAdmin): ?>
                <div class="mb-5 p-4 rounded-xl flex gap-3" style="background:#eef3fc;border:1px solid #c7d8f5">
                    <span style="font-size:18px;flex-shrink:0">&#128273;</span>
                    <div>
                        <p class="text-sm font-bold" style="color:#1e3560">Hak Akses Admin</p>
                        <p class="text-xs mt-0.5" style="color:#406AAF">
                            Anda dapat mengedit semua field termasuk <strong>Kode Surat</strong>.
                            Jika kode diubah, nomor surat akan di-generate ulang otomatis.
                        </p>
                    </div>
                </div>
                <?php else: ?>
                <div class="mb-5 p-4 rounded-xl flex gap-3" style="background:#fffbea;border:1px solid #fde68a">
                    <span style="font-size:18px;flex-shrink:0">&#9998;</span>
                    <div>
                        <p class="text-sm font-bold" style="color:#92400e">Surat Milik Anda</p>
                        <p class="text-xs mt-0.5" style="color:#b45309">
                            Anda dapat mengedit surat ini karena Anda adalah pembuatnya.
                            Kode surat hanya dapat diubah oleh admin.
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Nomor surat — selalu read-only -->
                <div class="form-group">
                    <label class="label">Nomor Surat</label>
                    <div class="input-field font-mono font-bold cursor-not-allowed"
                        style="background:#f5f8ff;color:#1e3560;border-color:#c7d8f5">
                        <?= sanitize($suratData['nomor_surat']) ?>
                    </div>
                    <p class="text-xs mt-1" style="color:#9ca3af">Nomor surat tidak dapat diubah langsung</p>
                </div>

                <form method="POST" action="surat.php?action=edit&id=<?= $id ?>" enctype="multipart/form-data">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">

                        <!-- Kode Surat: admin bisa ubah, pegawai tidak -->
                        <?php if ($_isAdmin): ?>
                        <div class="form-group">
                            <label class="label">
                                Kode Surat
                                <span class="ml-1 text-xs font-normal px-1.5 py-0.5 rounded"
                                    style="background:#eef3fc;color:#406AAF;border:1px solid #c7d8f5">
                                    Admin Only
                                </span>
                            </label>
                            <select name="kode_surat" class="input-field">
                                <option value="UND" <?= $suratData['kode_surat']==='UND'?'selected':''?>>UND &mdash; Undangan</option>
                                <option value="SK"  <?= $suratData['kode_surat']==='SK' ?'selected':''?>>SK &mdash; Surat Keputusan</option>
                                <option value="ST"  <?= $suratData['kode_surat']==='ST' ?'selected':''?>>ST &mdash; Surat Tugas</option>
                                <option value="INT" <?= $suratData['kode_surat']==='INT'?'selected':''?>>INT &mdash; Internal</option>
                            </select>
                            <p class="text-xs mt-1" style="color:#406AAF">
                                Mengubah kode akan men-generate nomor surat baru otomatis
                            </p>
                        </div>
                        <?php else: ?>
                        <div class="form-group">
                            <label class="label">Kode Surat</label>
                            <div class="input-field cursor-not-allowed"
                                style="background:#f5f8ff;color:#6b7280;border-color:#e5e7eb">
                                <?= sanitize($suratData['kode_surat']) ?>
                                &mdash;
                                <?php
                                $namaKode = ['UND'=>'Undangan','SK'=>'Surat Keputusan','ST'=>'Surat Tugas','INT'=>'Internal'];
                                echo $namaKode[$suratData['kode_surat']] ?? '';
                                ?>
                            </div>
                            <p class="text-xs mt-1" style="color:#9ca3af">Hanya admin yang dapat mengubah kode surat</p>
                        </div>
                        <?php endif; ?>


                        <div class="form-group">
                            <label class="label">Tanggal Surat <span class="text-red-500">*</span></label>
                            <input type="date" name="tanggal_surat" class="input-field"
                                value="<?= sanitize($suratData['tanggal_surat']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="label">Pengirim <span class="text-red-500">*</span></label>
                            <input type="text" name="pengirim" class="input-field"
                                value="<?= sanitize($suratData['pengirim']) ?>" required>
                        </div>

                        <div class="form-group md:col-span-2">
                            <label class="label">Tujuan <span class="text-red-500">*</span></label>
                            <input type="text" name="tujuan" class="input-field"
                                value="<?= sanitize($suratData['tujuan']) ?>" required>
                        </div>

                    </div>

                    <div class="form-group">
                        <label class="label">Perihal <span class="text-red-500">*</span></label>
                        <input type="text" name="perihal" class="input-field"
                            value="<?= sanitize($suratData['perihal']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="label">Catatan</label>
                        <textarea name="catatan" rows="3" class="input-field"><?= sanitize($suratData['catatan'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="label">Upload Dokumen Baru <span class="text-gray-400 font-normal">(opsional, akan mengganti file lama)</span></label>
                        <?php if ($suratData['file_surat']): ?>
                        <div class="mb-2 p-3 bg-green-50 rounded-lg border border-green-200 flex items-center gap-3">
                            <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="text-sm text-green-700 font-medium">File saat ini: <?= sanitize($suratData['file_surat']) ?></span>
                            <a href="<?= UPLOAD_URL . sanitize($suratData['file_surat']) ?>" target="_blank"
                                class="text-xs text-blue-600 hover:underline ml-auto">Lihat</a>
                        </div>
                        <?php endif; ?>
                        <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center cursor-pointer hover:border-blue-400 transition-all"
                            onclick="document.getElementById('file_edit').click()">
                            <input type="file" id="file_edit" name="file_surat" accept=".pdf,.doc,.docx" class="hidden" onchange="showFileName(this)">
                            <p id="file-name-display" class="text-sm text-gray-400">Klik untuk pilih file baru (PDF/DOC/DOCX, maks 5MB)</p>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="btn-primary flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Simpan Perubahan
                        </button>
                        <a href="surat.php?action=detail&id=<?= $id ?>" class="btn-secondary">Batal</a>
                    </div>
                </form>
            </div>

            <?php
            // ================================================================
            // VIEW: DETAIL SURAT
            // ================================================================
            elseif ($action === 'detail' && $suratData):
            ?>
            <div class="mb-6 flex items-center gap-4">
                <a href="surat.php" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Kembali
                </a>
                <div class="flex-1">
                    <h2 class="text-xl font-bold text-gray-900">Detail Surat</h2>
                </div>
                <!-- Tombol aksi: Edit hanya untuk admin atau pembuat surat -->
                <?php
                $bisaEdit = ($_SESSION['role'] === 'admin') ||
                            ((int)$suratData['dibuat_oleh'] === (int)$_SESSION['user_id']);
                if ($bisaEdit): ?>
                <a href="surat.php?action=edit&id=<?= $id ?>"
                    class="btn-primary flex items-center gap-2 text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit
                </a>
                <?php endif; ?>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <form method="POST" action="surat.php?action=hapus&id=<?= $id ?>"
                    onsubmit="return confirm('Yakin hapus surat ini? Tindakan ini tidak dapat dibatalkan.')">
                    <button type="submit"
                        class="flex items-center gap-2 px-4 py-2.5 bg-red-50 text-red-600 rounded-xl text-sm font-semibold hover:bg-red-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Hapus
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden max-w-3xl">
                <!-- Header nomor surat -->
                <div class="p-6 bg-gradient-to-r from-[#1e3560] to-[#406AAF] text-white">
                    <p class="text-blue-200 text-xs font-semibold uppercase tracking-widest mb-2">Nomor Surat</p>
                    <p class="text-2xl font-bold font-mono"><?= sanitize($suratData['nomor_surat']) ?></p>
                    <div class="flex items-center gap-3 mt-3">
                        <?= jenisBadge($suratData['jenis_surat']) ?>
                        <?= statusBadge($suratData['status']) ?>
                    </div>
                </div>

                <!-- Detail isi -->
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

                    <?php
                    $fields = [
                        ['label'=>'Perihal',    'value'=>$suratData['perihal'],   'full'=>true],
                        ['label'=>'Pengirim',   'value'=>$suratData['pengirim']],
                        ['label'=>'Tujuan',     'value'=>$suratData['tujuan']],
                        ['label'=>'Kode Surat', 'value'=>$suratData['kode_surat']],
                        ['label'=>'Tanggal Surat','value'=>formatTanggalIndonesia($suratData['tanggal_surat'])],
                        ['label'=>'Dibuat Oleh','value'=>$suratData['dibuat_nama'] ?? '-'],
                        ['label'=>'Dibuat Pada','value'=>date('d/m/Y H:i', strtotime($suratData['created_at']))],
                    ];
                    foreach ($fields as $f):
                        $colClass = !empty($f['full']) ? 'md:col-span-2' : '';
                    ?>
                    <div class="<?= $colClass ?>">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1"><?= $f['label'] ?></p>
                        <p class="text-sm font-medium text-gray-900"><?= sanitize($f['value'] ?? '-') ?></p>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($suratData['catatan']): ?>
                    <div class="md:col-span-2">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Catatan</p>
                        <p class="text-sm text-gray-700 bg-gray-50 rounded-xl p-3"><?= nl2br(sanitize($suratData['catatan'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($suratData['file_surat']): ?>
                    <div class="md:col-span-2">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Dokumen Terlampir</p>
                        <a href="<?= UPLOAD_URL . sanitize($suratData['file_surat']) ?>" target="_blank"
                            class="inline-flex items-center gap-3 p-4 bg-blue-50 border border-blue-200 rounded-xl hover:bg-blue-100 transition-colors">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <div>
                                <p class="text-sm font-semibold text-blue-700"><?= sanitize($suratData['file_surat']) ?></p>
                                <p class="text-xs text-blue-500">Klik untuk buka/download</p>
                            </div>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php
            // ================================================================
            // VIEW: LIST SURAT (default)
            // ================================================================
            else:
            ?>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Data Surat</h2>
                    <p class="text-sm text-gray-500 mt-0.5">Total <?= number_format($totalRows) ?> surat ditemukan</p>
                </div>
                <a href="surat.php?action=tambah" class="btn-primary flex items-center gap-2 self-start">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Surat
                </a>
            </div>

            <!-- Filter & Pencarian -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-5">
                <form method="GET" action="surat.php" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <input type="hidden" name="action" value="list">

                    <div class="lg:col-span-2">
                        <div class="relative">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" name="search" placeholder="Cari nomor, perihal, pengirim..."
                                value="<?= sanitize($search) ?>"
                                class="input-field pl-10">
                        </div>
                    </div>

                    <select name="jenis" class="input-field">
                        <option value="">Semua Jenis</option>
                        <option value="masuk"  <?= $filterJenis==='masuk'  ?'selected':''?>>📥 Masuk</option>
                        <option value="keluar" <?= $filterJenis==='keluar' ?'selected':''?>>📤 Keluar</option>
                    </select>

                    <select name="status_filter" class="input-field">
                        <option value="">Semua Status</option>
                        <option value="draft"    <?= $filterStatus==='draft'    ?'selected':''?>>📝 Draft</option>
                        <option value="diproses" <?= $filterStatus==='diproses' ?'selected':''?>>⚙️ Diproses</option>
                        <option value="selesai"  <?= $filterStatus==='selesai'  ?'selected':''?>>✅ Selesai</option>
                    </select>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary flex-1 flex items-center justify-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            Filter
                        </button>
                        <?php if ($search || $filterJenis || $filterStatus): ?>
                        <a href="surat.php" class="btn-secondary px-3">✕</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Tabel data surat -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="tbl-head-row border-b border-blue-900">
                                <th class="text-left px-5 py-3 text-xs font-bold uppercase tracking-wider">No. Surat</th>
                                <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Perihal</th>
                                <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Pengirim</th>
                                <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Tujuan</th>
                                <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Jenis</th>
                                <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Status</th>
                                <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Tanggal</th>
                                <th class="text-center px-4 py-3 text-xs font-bold uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (empty($listSurat)): ?>
                            <tr>
                                <td colspan="8" class="py-14 text-center text-gray-400">
                                    <svg class="w-10 h-10 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="font-medium">Tidak ada data surat</p>
                                    <p class="text-xs mt-1">
                                        <?= $search || $filterJenis || $filterStatus ? 'Coba ubah filter pencarian' : 'Mulai tambah surat baru' ?>
                                    </p>
                                </td>
                            </tr>
                            <?php else: foreach ($listSurat as $s): ?>
                            <tr class="hover:bg-gray-50/70 transition-colors">
                                <td class="px-5 py-3.5">
                                    <span class="badge-no">
                                        <?= sanitize($s['nomor_surat']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-gray-900 max-w-[200px] truncate" title="<?= sanitize($s['perihal']) ?>">
                                    <?= sanitize($s['perihal']) ?>
                                </td>
                                <td class="px-4 py-3.5 text-gray-600 max-w-[150px] truncate"><?= sanitize($s['pengirim']) ?></td>
                                <td class="px-4 py-3.5 text-gray-600 max-w-[150px] truncate"><?= sanitize($s['tujuan']) ?></td>
                                <td class="px-4 py-3.5"><?= jenisBadge($s['jenis_surat']) ?></td>
                                <td class="px-4 py-3.5"><?= statusBadge($s['status']) ?></td>
                                <td class="px-4 py-3.5 text-gray-500 text-xs whitespace-nowrap">
                                    <?= formatTanggalIndonesia($s['tanggal_surat']) ?>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Detail -->
                                        <a href="surat.php?action=detail&id=<?= $s['id'] ?>"
                                            title="Detail"
                                            class="w-7 h-7 flex items-center justify-center bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>
                                        <!-- Edit: tampil jika admin atau pembuat surat -->
                                        <?php if ($_SESSION['role']==='admin' || (int)$s['dibuat_oleh']===(int)$_SESSION['user_id']): ?>
                                        <a href="surat.php?action=edit&id=<?= $s['id'] ?>"
                                            title="Edit Surat"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-amber-100 transition-colors"
                                            style="background:#fff8ed;color:#b45309;border:1px solid #fde68a">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                        <?php else: ?>
                                        <span title="Hanya pembuat surat atau admin yang dapat mengedit"
                                            class="w-7 h-7 flex items-center justify-center rounded-lg cursor-not-allowed"
                                            style="background:#f5f5f5;color:#d1d5db;border:1px solid #e5e7eb">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                        </span>
                                        <?php endif; ?>
                                        <!-- Hapus (admin only) -->
                                        <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <form method="POST" action="surat.php?action=hapus&id=<?= $s['id'] ?>"
                                            onsubmit="return confirm('Hapus surat <?= addslashes(sanitize($s['nomor_surat'])) ?>?')">
                                            <button type="submit" title="Hapus"
                                                class="w-7 h-7 flex items-center justify-center bg-red-50 text-red-500 rounded-lg hover:bg-red-100 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="flex items-center justify-between px-5 py-4 border-t border-gray-100">
                    <p class="text-xs text-gray-500">
                        Halaman <?= $page ?> dari <?= $totalPages ?>
                        (<?= number_format($totalRows) ?> data)
                    </p>
                    <div class="flex gap-1">
                        <?php
                        $qp = http_build_query(array_merge($_GET, ['page' => null]));
                        for ($p = 1; $p <= $totalPages; $p++):
                            if ($totalPages > 7 && abs($p - $page) > 2 && $p !== 1 && $p !== $totalPages) {
                                if ($p === 2 || $p === $totalPages - 1) echo '<span class="px-2 py-1 text-gray-400 text-sm">…</span>';
                                continue;
                            }
                        ?>
                        <a href="surat.php?<?= $qp ?>&page=<?= $p ?>"
                            class="w-8 h-8 flex items-center justify-center rounded-lg text-xs font-semibold transition-colors
                            <?= $p === $page ? 'bg-blue-700 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
                            <?= $p ?>
                        </a>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php endif; ?>

        </div>
    </main>

    <script>
    // ── Tampilkan nama file upload ──────────────────────────────
    function showFileName(input) {
        const display = document.getElementById('file-name-display');
        if (display && input.files.length > 0) {
            display.textContent = '📎 ' + input.files[0].name;
            display.style.color = '#406AAF';
            display.style.fontWeight = '600';
        }
    }

    // ── Dropdown Sub Kode bertingkat ────────────────────────────
    function loadSubKode(katId) {
        const selKat = document.getElementById('sel-kategori');
        const selSub = document.getElementById('sel-sub');
        const inpKat = document.getElementById('inp-kat-id');
        const prev   = document.getElementById('preview-wrap');

        if (!selKat || !selSub) return;

        // Reset sub dropdown
        selSub.innerHTML = '<option value="">-- Pilih Sub Kode --</option>';
        selSub.disabled  = true;
        if (prev) prev.classList.add('hidden');
        if (inpKat) inpKat.value = katId;

        if (!katId) return;

        // Ambil data sub dari attribute data-sub
        const selectedOpt = selKat.querySelector('option[value="'+katId+'"]');
        if (!selectedOpt) return;

        const subs = JSON.parse(selectedOpt.getAttribute('data-sub') || '[]');
        subs.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.kode + ' — ' + s.nama;
            opt.dataset.kode     = s.kode;
            opt.dataset.instansi = s.instansi || 'LPMGL';
            opt.dataset.format   = s.format_nomor || '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
            opt.dataset.pad      = s.pad_digit || 3;
            selSub.appendChild(opt);
        });

        selSub.disabled = subs.length === 0;
        if (subs.length === 0) {
            selSub.innerHTML = '<option value="">Tidak ada sub kode aktif</option>';
        }
    }

    // Fetch preview nomor dari server (realtime counter)
    function updatePreviewNomor(selSub) {
        const prev = document.getElementById('preview-wrap');
        const text = document.getElementById('preview-nomor');
        if (!prev || !text) return;

        const subId = selSub.value;
        if (!subId) { prev.classList.add('hidden'); return; }

        // Ambil tanggal surat yang dipilih
        const tgl = document.querySelector('input[name="tanggal_surat"]');
        const tglVal = tgl ? tgl.value : '';
        const url = 'api_preview_nomor.php?sub_kode_id=' + subId + (tglVal ? '&tanggal=' + tglVal : '');

        prev.classList.remove('hidden');
        text.textContent = 'Memuat...';

        fetch(url)
            .then(r => r.json())
            .then(data => {
                text.textContent = data.preview || '—';
                text.style.color = data.error ? '#dc2626' : '#1e3560';
            })
            .catch(() => {
                text.textContent = 'Gagal memuat preview';
                text.style.color = '#dc2626';
            });
    }

    // Update preview juga saat tanggal berubah
    document.addEventListener('DOMContentLoaded', () => {
        const tgl = document.querySelector('input[name="tanggal_surat"]');
        const sel = document.getElementById('sel-sub');
        if (tgl && sel) {
            tgl.addEventListener('change', () => {
                if (sel.value) updatePreviewNomor(sel);
            });
        }
    });
    </script>
</body>
</html>
