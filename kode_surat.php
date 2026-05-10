<?php
// ============================================================
// kode_surat.php
// Manajemen Kode Surat Hierarki — Khusus Admin
// Struktur: Kategori Utama → Sub Kode Surat
// ============================================================

session_start();
require_once 'koneksi.php';
requireLogin();

// Hanya admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$db      = getDB();
$action  = $_GET['action']  ?? 'list';
$type    = $_GET['type']    ?? '';   // 'kategori' | 'sub'
$id      = (int)($_GET['id'] ?? 0);
$katId   = (int)($_GET['kat_id'] ?? 0);
$msg     = $_SESSION['flash_msg']  ?? '';
$msgType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// Helper flash redirect
function flashRedirect(string $url, string $msg, string $type='success'): void {
    $_SESSION['flash_msg']  = $msg;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit;
}

// ============================================================
// PROSES POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ─── SIMPAN KATEGORI UTAMA ───────────────────────────────
    if ($type === 'kategori') {
        $kode       = strtoupper(trim($_POST['kode']       ?? ''));
        $nama       = trim($_POST['nama']       ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $urutan     = (int)($_POST['urutan']    ?? 0);

        if (!$kode || !$nama) {
            flashRedirect("kode_surat.php?action=$action&type=kategori&id=$id",
                '❌ Kode dan Nama wajib diisi.', 'error');
        }

        try {
            if ($action === 'tambah') {
                $db->prepare(
                    "INSERT INTO kategori_surat (kode,nama,keterangan,urutan) VALUES (?,?,?,?)"
                )->execute([$kode, $nama, $keterangan ?: null, $urutan]);
                flashRedirect('kode_surat.php', '✅ Kategori berhasil ditambahkan.');
            } else {
                $db->prepare(
                    "UPDATE kategori_surat SET kode=?,nama=?,keterangan=?,urutan=? WHERE id=?"
                )->execute([$kode, $nama, $keterangan ?: null, $urutan, $id]);
                flashRedirect('kode_surat.php', '✅ Kategori berhasil diperbarui.');
            }
        } catch (PDOException $e) {
            $duplikat = str_contains($e->getMessage(), '1062');
            flashRedirect("kode_surat.php?action=$action&type=kategori&id=$id",
                '❌ ' . ($duplikat ? "Kode '$kode' sudah digunakan." : $e->getMessage()), 'error');
        }
    }

    // ─── SIMPAN SUB KODE SURAT ──────────────────────────────
    elseif ($type === 'sub') {
        $kategoriId  = (int)($_POST['kategori_id']  ?? 0);
        $kode        = strtoupper(trim($_POST['kode']        ?? ''));
        $nama        = trim($_POST['nama']        ?? '');
        $instansi    = strtoupper(trim($_POST['instansi']    ?? 'LPMGL'));
        $formatNomor = trim($_POST['format_nomor'] ?? '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}');
        $nomorAwal   = max(1, (int)($_POST['nomor_awal']  ?? 1));
        $padDigit    = max(1, min(6, (int)($_POST['pad_digit'] ?? 3)));
        $keterangan  = trim($_POST['keterangan'] ?? '');
        $urutan      = (int)($_POST['urutan']    ?? 0);

        if (!$kategoriId || !$kode || !$nama) {
            flashRedirect("kode_surat.php?action=$action&type=sub&id=$id&kat_id=$kategoriId",
                '❌ Kategori, Kode, dan Nama wajib diisi.', 'error');
        }

        try {
            if ($action === 'tambah') {
                $db->prepare(
                    "INSERT INTO sub_kode_surat
                     (kategori_id,kode,nama,instansi,format_nomor,nomor_awal,pad_digit,keterangan,urutan)
                     VALUES (?,?,?,?,?,?,?,?,?)"
                )->execute([$kategoriId,$kode,$nama,$instansi,$formatNomor,$nomorAwal,$padDigit,$keterangan?:null,$urutan]);
                flashRedirect('kode_surat.php', "✅ Sub kode <strong>$kode</strong> berhasil ditambahkan.");
            } else {
                $db->prepare(
                    "UPDATE sub_kode_surat SET
                     kategori_id=?,kode=?,nama=?,instansi=?,format_nomor=?,
                     nomor_awal=?,pad_digit=?,keterangan=?,urutan=?
                     WHERE id=?"
                )->execute([$kategoriId,$kode,$nama,$instansi,$formatNomor,$nomorAwal,$padDigit,$keterangan?:null,$urutan,$id]);
                flashRedirect('kode_surat.php', "✅ Sub kode <strong>$kode</strong> berhasil diperbarui.");
            }
        } catch (PDOException $e) {
            $duplikat = str_contains($e->getMessage(), '1062');
            flashRedirect("kode_surat.php?action=$action&type=sub&id=$id&kat_id=$kategoriId",
                '❌ ' . ($duplikat ? "Kode '$kode' sudah digunakan." : $e->getMessage()), 'error');
        }
    }

    // ─── RESET COUNTER SUB KODE ─────────────────────────────
    elseif ($type === 'reset_counter' && $id > 0) {
        // Counter tidak pernah reset — bulan=0, tahun=0 adalah baris permanen
        $nilaiReset = max(0, (int)($_POST['nilai_reset'] ?? 0));

        $cek = $db->prepare(
            "SELECT id FROM nomor_surat_counter WHERE sub_kode_id=? AND bulan=0 AND tahun=0"
        );
        $cek->execute([$id]);

        if ($cek->fetch()) {
            $db->prepare(
                "UPDATE nomor_surat_counter SET counter=? WHERE sub_kode_id=? AND bulan=0 AND tahun=0"
            )->execute([$nilaiReset, $id]);
        } else {
            $db->prepare(
                "INSERT INTO nomor_surat_counter (sub_kode_id, bulan, tahun, counter) VALUES (?, 0, 0, ?)"
            )->execute([$id, $nilaiReset]);
        }
        flashRedirect('kode_surat.php', "✅ Counter berhasil diset ke {$nilaiReset}. Nomor berikutnya: " . ($nilaiReset + 1) . ".");
    }
}

// ─── HAPUS ──────────────────────────────────────────────────
if ($action === 'hapus') {
    if ($type === 'kategori' && $id > 0) {
        // Cek apakah ada sub kode
        $jumlahSub = $db->prepare("SELECT COUNT(*) FROM sub_kode_surat WHERE kategori_id=?");
        $jumlahSub->execute([$id]);
        if ($jumlahSub->fetchColumn() > 0) {
            flashRedirect('kode_surat.php',
                '❌ Kategori tidak dapat dihapus karena masih memiliki sub kode surat. Hapus sub kode dulu.','error');
        }
        $db->prepare("DELETE FROM kategori_surat WHERE id=?")->execute([$id]);
        flashRedirect('kode_surat.php', '✅ Kategori berhasil dihapus.');

    } elseif ($type === 'sub' && $id > 0) {
        // Cek apakah dipakai di surat
        $dipakai = $db->prepare("SELECT COUNT(*) FROM surat WHERE sub_kode_id=?");
        $dipakai->execute([$id]);
        if ($dipakai->fetchColumn() > 0) {
            flashRedirect('kode_surat.php',
                '❌ Sub kode tidak dapat dihapus karena sudah digunakan pada data surat.','error');
        }
        $db->prepare("DELETE FROM sub_kode_surat WHERE id=?")->execute([$id]);
        flashRedirect('kode_surat.php', '✅ Sub kode berhasil dihapus.');
    }
}

// ─── TOGGLE AKTIF ───────────────────────────────────────────
if ($action === 'toggle') {
    if ($type === 'kategori') {
        $db->prepare("UPDATE kategori_surat SET aktif = 1-aktif WHERE id=?")->execute([$id]);
    } elseif ($type === 'sub') {
        $db->prepare("UPDATE sub_kode_surat SET aktif = 1-aktif WHERE id=?")->execute([$id]);
    }
    flashRedirect('kode_surat.php', '✅ Status berhasil diubah.');
}

// ─── AMBIL DATA ──────────────────────────────────────────────
// Semua kategori beserta sub kode dan counter bulan ini
$semua = $db->query(
    "SELECT k.*,
            (SELECT COUNT(*) FROM sub_kode_surat s WHERE s.kategori_id = k.id) AS jml_sub
     FROM kategori_surat k
     ORDER BY k.urutan ASC, k.kode ASC"
)->fetchAll();

// Counter tidak pernah reset: satu baris permanen per sub kode (bulan=0, tahun=0)
$subKodeAll = $db->query(
    "SELECT s.*,
            k.kode AS kat_kode, k.nama AS kat_nama,
            COALESCE(
                (SELECT c.counter FROM nomor_surat_counter c
                 WHERE c.sub_kode_id = s.id
                   AND c.bulan = 0
                   AND c.tahun = 0
                 LIMIT 1), 0
            ) AS counter_bulan_ini,
            COALESCE(
                (SELECT c.counter FROM nomor_surat_counter c
                 WHERE c.sub_kode_id = s.id
                   AND c.bulan = 0
                   AND c.tahun = 0
                 LIMIT 1), 0
            ) AS counter_max
     FROM sub_kode_surat s
     JOIN kategori_surat k ON s.kategori_id = k.id
     ORDER BY k.urutan ASC, s.urutan ASC, s.kode ASC"
)->fetchAll();

// Index sub kode per kategori
$subByKat = [];
foreach ($subKodeAll as $sub) {
    $subByKat[$sub['kategori_id']][] = $sub;
}

// Data form edit
$editKategori = null;
$editSub      = null;
if ($action === 'edit' && $id > 0) {
    if ($type === 'kategori') {
        $q = $db->prepare("SELECT * FROM kategori_surat WHERE id=?");
        $q->execute([$id]); $editKategori = $q->fetch();
    } elseif ($type === 'sub') {
        $q = $db->prepare("SELECT * FROM sub_kode_surat WHERE id=?");
        $q->execute([$id]); $editSub = $q->fetch();
        if ($editSub) $katId = $editSub['kategori_id'];
    }
}

// Semua kategori untuk dropdown
$semuaKategori = $db->query("SELECT id,kode,nama FROM kategori_surat WHERE aktif=1 ORDER BY urutan,kode")->fetchAll();

// Preview nomor surat
function previewNomor(array $sub, int $counter = 1): string {
    $roman = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',
              7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
    $nomor = str_pad($counter, $sub['pad_digit'], '0', STR_PAD_LEFT);
    $bulan = $roman[(int)date('n')];
    $tahun = date('Y');
    return str_replace(
        ['{NOMOR}','{KODE}','{INSTANSI}','{BULAN_ROMAWI}','{TAHUN}'],
        [$nomor, $sub['kode'], $sub['instansi'], $bulan, $tahun],
        $sub['format_nomor']
    );
}

// Counter detail per sub kode (untuk modal reset)
$subReset = null;
if ($action === 'reset' && $id > 0) {
    $q = $db->prepare("SELECT s.*, k.kode AS kat_kode FROM sub_kode_surat s JOIN kategori_surat k ON s.kategori_id=k.id WHERE s.id=?");
    $q->execute([$id]); $subReset = $q->fetch();
    $counters = $db->prepare(
        "SELECT * FROM nomor_surat_counter WHERE sub_kode_id=? ORDER BY tahun DESC, bulan DESC LIMIT 24"
    );
    $counters->execute([$id]); $counterList = $counters->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Kode Surat — SIPAS</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
* { font-family: 'Plus Jakarta Sans', sans-serif; }
:root { --biru:#406AAF; --biru-tua:#2d4f87; --biru-gelap:#1e3560; --kuning:#F7DD7D; }
body { background: #f0f4fa; }
@media (min-width: 1024px) { .main-content { margin-left: 256px; } }

/* Input & Button */
.inp { width:100%; padding:9px 14px; border:1.5px solid #dce8f8; border-radius:10px; background:#f8faff; font-size:13px; color:#1e3560; transition:all .2s; }
.inp:focus { outline:none; border-color:#406AAF; background:#fff; box-shadow:0 0 0 3px rgba(64,106,175,.1); }
.inp-sm { padding:6px 10px; font-size:12px; border-radius:8px; }
.btn { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:10px; font-weight:700; font-size:13px; cursor:pointer; border:none; transition:all .2s; text-decoration:none; }
.btn-primary { background:linear-gradient(135deg,#1e3560,#406AAF); color:#fff; }
.btn-primary:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(64,106,175,.3); }
.btn-secondary { background:#f0f4fa; color:#406AAF; border:1.5px solid #c7d8f5; }
.btn-secondary:hover { background:#e2ecf9; }
.btn-danger { background:#fef2f2; color:#991b1b; border:1.5px solid #fecaca; }
.btn-danger:hover { background:#fee2e2; }
.btn-success { background:#f0fdf4; color:#166534; border:1.5px solid #bbf7d0; }
.btn-success:hover { background:#dcfce7; }
.btn-sm { padding:5px 10px; font-size:11px; border-radius:8px; }
.btn-xs { padding:3px 8px; font-size:10px; border-radius:6px; }
.lbl { display:block; font-size:12px; font-weight:700; color:#2d4f87; margin-bottom:5px; }
.fg { margin-bottom:14px; }

/* Card */
.card { background:#fff; border-radius:14px; border:1px solid #e2ecf9; overflow:hidden; }
.card-hdr {
    background:linear-gradient(135deg,#1e3560,#2d4f87);
    padding:14px 20px; position:relative; overflow:hidden;
}
.card-hdr::after {
    content:''; position:absolute; bottom:0; left:0; right:0; height:2px;
    background:linear-gradient(90deg,transparent,#F7DD7D,transparent);
}
.card-hdr-title { color:#fff; font-size:14px; font-weight:700; }
.card-hdr-sub   { color:rgba(255,255,255,.55); font-size:11px; margin-top:2px; }

/* Page header */
.page-hdr {
    background:linear-gradient(135deg,#1e3560,#406AAF);
    border-radius:14px; padding:18px 22px; margin-bottom:18px;
    position:relative; overflow:hidden;
}
.page-hdr::after {
    content:''; position:absolute; bottom:0; left:0; right:0; height:2px;
    background:linear-gradient(90deg,transparent,#F7DD7D,transparent);
}

/* Kategori accordion */
.kat-row {
    border:1px solid #e2ecf9; border-radius:12px; margin-bottom:10px;
    overflow:hidden; background:#fff;
    transition: box-shadow .2s;
}
.kat-row:hover { box-shadow:0 2px 12px rgba(64,106,175,.1); }
.kat-header {
    display:flex; align-items:center; gap:12px;
    padding:14px 18px; cursor:pointer;
    background:linear-gradient(135deg,rgba(30,53,96,.04),rgba(64,106,175,.06));
    user-select:none;
}
.kat-header:hover { background:linear-gradient(135deg,rgba(30,53,96,.08),rgba(64,106,175,.1)); }
.kat-kode {
    font-size:13px; font-weight:800; color:#fff;
    background:linear-gradient(135deg,#1e3560,#406AAF);
    padding:4px 12px; border-radius:8px; flex-shrink:0; min-width:50px; text-align:center;
}
.kat-nama { font-size:14px; font-weight:700; color:#1e3560; flex:1; }
.kat-meta { font-size:11px; color:#9ca3af; }
.kat-toggle { font-size:16px; color:#406AAF; transition:transform .25s; flex-shrink:0; }
.kat-toggle.open { transform:rotate(90deg); }

/* Sub kode tabel */
.sub-tbl-wrap { padding:0 0 8px 0; }
.sub-tbl { width:100%; border-collapse:collapse; font-size:12px; }
.sub-tbl thead tr { background:#f5f8ff; }
.sub-tbl thead th {
    padding:8px 14px; text-align:left;
    font-size:10px; font-weight:700; color:#406AAF;
    text-transform:uppercase; letter-spacing:.5px;
    border-bottom:1px solid #e2ecf9;
}
.sub-tbl tbody tr { border-bottom:1px solid #f0f4fa; transition:background .1s; }
.sub-tbl tbody tr:last-child { border-bottom:none; }
.sub-tbl tbody tr:hover { background:#f8faff; }
.sub-tbl td { padding:10px 14px; color:#374151; }
.sub-kode-badge {
    background:#eef3fc; color:#1e3560; font-family:monospace;
    font-size:11px; font-weight:800; padding:3px 8px;
    border-radius:6px; border:1px solid #c7d8f5;
}
.counter-badge {
    background:#f0fdf4; color:#166534; font-family:monospace;
    font-size:11px; font-weight:700; padding:2px 7px;
    border-radius:6px; border:1px solid #bbf7d0;
    display:inline-flex; align-items:center; gap:4px;
}
.counter-badge.zero { background:#fff7ed; color:#92400e; border-color:#fed7aa; }

/* Nomor preview */
.nomor-preview {
    font-family:monospace; font-size:11px; color:#406AAF;
    background:#eef3fc; padding:3px 8px; border-radius:6px;
    border:1px solid #c7d8f5;
}

/* Status badge */
.badge-aktif    { background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px; }
.badge-nonaktif { background:#fef2f2;color:#991b1b;border:1px solid #fecaca;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px; }

/* Modal */
.modal-backdrop {
    position:fixed;inset:0;background:rgba(15,23,42,.5);backdrop-filter:blur(4px);
    z-index:100;display:flex;align-items:center;justify-content:center;padding:16px;
}
.modal-box {
    background:#fff;border-radius:16px;
    box-shadow:0 25px 60px rgba(0,0,0,.25);
    width:100%;max-width:520px;max-height:90vh;overflow-y:auto;
}
.modal-hdr {
    background:linear-gradient(135deg,#1e3560,#406AAF);
    padding:16px 20px; border-radius:16px 16px 0 0;
    position:relative;
}
.modal-hdr::after {
    content:'';position:absolute;bottom:0;left:0;right:0;height:2px;
    background:linear-gradient(90deg,transparent,#F7DD7D,transparent);
}
.modal-body { padding:20px; }

/* Search highlight */
.hl { background:#F7DD7D; border-radius:3px; padding:0 2px; }

/* Realtime counter blink */
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.5} }
.realtime-dot { width:6px;height:6px;border-radius:50%;background:#22c55e;display:inline-block;animation:blink 2s ease-in-out infinite; }

/* Separator keterangan row */
.add-sub-row {
    border-top:1px dashed #e2ecf9;
    background:#fafcff;
    padding:10px 18px;
    display:flex;align-items:center;justify-content:space-between;
}

/* Responsive */
@media(max-width:768px){
    .sub-tbl thead { display:none; }
    .sub-tbl tbody tr { display:block; padding:10px 14px; margin-bottom:4px; }
    .sub-tbl td { display:block; padding:3px 0; }
    .sub-tbl td::before { content:attr(data-label); font-size:10px; color:#9ca3af; display:block; }
}
</style>
</head>
<body class="min-h-screen">
<?php require_once 'includes/sidebar.php'; ?>

<main class="main-content pt-14 min-h-screen">
<div class="p-5 max-w-7xl mx-auto">

    <!-- Page Header -->
    <div class="page-hdr relative z-10">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <p class="text-xs font-bold tracking-widest uppercase mb-1" style="color:#F7DD7D;opacity:.9">
                    Manajemen Admin
                </p>
                <h2 class="text-xl font-bold text-white">Kode Surat &amp; Penomoran</h2>
                <p class="text-white/55 text-xs mt-1">Kelola kategori, sub kode, format, dan counter nomor surat</p>
            </div>
            <div class="flex gap-2 flex-wrap">
                <button onclick="openModal('modal-tambah-kat')" class="btn btn-primary text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Kategori
                </button>
                <button onclick="openModal('modal-tambah-sub')" class="btn text-xs"
                    style="background:rgba(247,221,125,.15);color:#F7DD7D;border:1px solid rgba(247,221,125,.3)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    + Sub Kode
                </button>
            </div>
        </div>
    </div>

    <!-- Flash message -->
    <?php if ($msg): ?>
    <div class="mb-4 p-4 rounded-xl border flex items-center gap-3
        <?= $msgType==='error'?'bg-red-50 border-red-200':'bg-emerald-50 border-emerald-200' ?>">
        <p class="text-sm font-semibold <?= $msgType==='error'?'text-red-700':'text-emerald-700' ?>">
            <?= $msg ?>
        </p>
    </div>
    <?php endif; ?>

    <!-- Search & info bar -->
    <div class="flex flex-col sm:flex-row gap-3 mb-5">
        <div class="relative flex-1">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color:#9ca3af"
                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" id="searchInput" placeholder="Cari kode, nama, keterangan..."
                class="inp" style="padding-left:36px"
                oninput="filterKode(this.value)">
        </div>
        <div class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold"
            style="background:#eef3fc;color:#406AAF;border:1px solid #c7d8f5">
            <span class="realtime-dot"></span>
            Counter realtime aktif
        </div>
        <div class="flex items-center gap-2 text-xs" style="color:#6b7280">
            <span class="font-bold" style="color:#1e3560"><?= count($semua) ?></span> kategori,
            <span class="font-bold" style="color:#1e3560"><?= count($subKodeAll) ?></span> sub kode
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ACCORDION KATEGORI + SUB KODE                                 -->
    <!-- ============================================================ -->
    <div id="accordionWrap">
        <?php if (empty($semua)): ?>
        <div class="text-center py-20" style="color:#9ca3af">
            <svg class="w-12 h-12 mx-auto mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2"/>
            </svg>
            <p class="font-semibold">Belum ada kategori kode surat</p>
            <p class="text-xs mt-1">Mulai dengan menambah kategori utama</p>
        </div>
        <?php else: ?>
        <?php foreach ($semua as $i => $kat): ?>
        <div class="kat-row" id="kat-<?= $kat['id'] ?>" data-search="<?= strtolower(sanitize($kat['kode'].' '.$kat['nama'].' '.($kat['keterangan']??''))) ?>">

            <!-- Header kategori (klik untuk buka/tutup) -->
            <div class="kat-header" onclick="toggleKat(<?= $kat['id'] ?>)">
                <!-- Ikon folder -->
                <svg id="folder-<?= $kat['id'] ?>" class="w-5 h-5 flex-shrink-0 transition-all"
                    style="color:#F7DD7D" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/>
                </svg>

                <span class="kat-kode"><?= sanitize($kat['kode']) ?></span>
                <div class="flex-1 min-w-0">
                    <div class="kat-nama"><?= sanitize($kat['nama']) ?></div>
                    <?php if ($kat['keterangan']): ?>
                    <div class="kat-meta truncate"><?= sanitize($kat['keterangan']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Jumlah sub -->
                <span class="text-xs font-bold px-2 py-1 rounded-lg flex-shrink-0"
                    style="background:rgba(64,106,175,.12);color:#406AAF">
                    <?= $kat['jml_sub'] ?> sub kode
                </span>

                <!-- Status aktif -->
                <span class="<?= $kat['aktif'] ? 'badge-aktif' : 'badge-nonaktif' ?> flex-shrink-0">
                    <?= $kat['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                </span>

                <!-- Aksi kategori -->
                <div class="flex gap-1.5 flex-shrink-0" onclick="event.stopPropagation()">
                    <button onclick="editKategori(<?= $kat['id'] ?>,
                        '<?= addslashes(sanitize($kat['kode'])) ?>',
                        '<?= addslashes(sanitize($kat['nama'])) ?>',
                        '<?= addslashes(sanitize($kat['keterangan'] ?? '')) ?>',
                        <?= $kat['urutan'] ?>)"
                        class="btn btn-sm" style="background:#eef3fc;color:#406AAF;border:1px solid #c7d8f5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </button>
                    <a href="kode_surat.php?action=toggle&type=kategori&id=<?= $kat['id'] ?>"
                        class="btn btn-sm <?= $kat['aktif']?'btn-danger':'btn-success' ?>"
                        onclick="return confirm('Ubah status kategori ini?')">
                        <?= $kat['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </a>
                    <?php if ($kat['jml_sub'] == 0): ?>
                    <a href="kode_surat.php?action=hapus&type=kategori&id=<?= $kat['id'] ?>"
                        class="btn btn-sm btn-danger"
                        onclick="return confirm('Hapus kategori <?= addslashes(sanitize($kat['kode'])) ?>?')">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Toggle arrow -->
                <svg id="arrow-<?= $kat['id'] ?>" class="kat-toggle w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </div>

            <!-- Body sub kode (expandable) -->
            <div id="body-<?= $kat['id'] ?>" class="hidden">

                <?php $subs = $subByKat[$kat['id']] ?? []; ?>

                <?php if (empty($subs)): ?>
                <div class="py-8 text-center" style="color:#9ca3af">
                    <p class="text-sm font-medium">Belum ada sub kode di kategori ini</p>
                    <button onclick="tambahSubDariKat(<?= $kat['id'] ?>, '<?= addslashes(sanitize($kat['kode'])) ?>')"
                        class="btn btn-primary text-xs mt-3">
                        + Tambah Sub Kode
                    </button>
                </div>
                <?php else: ?>

                <div class="sub-tbl-wrap">
                    <table class="sub-tbl">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama / Jenis Surat</th>
                                <th>Format Nomor</th>
                                <th>Counter Total</th>
                                <th>Preview Nomor</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subs as $sub): ?>
                            <tr id="sub-<?= $sub['id'] ?>"
                                data-search="<?= strtolower(sanitize($sub['kode'].' '.$sub['nama'].' '.($sub['keterangan']??''))) ?>">
                                <td data-label="Kode">
                                    <span class="sub-kode-badge"><?= sanitize($sub['kode']) ?></span>
                                </td>
                                <td data-label="Nama">
                                    <div class="font-semibold text-xs" style="color:#1e3560">
                                        <?= sanitize($sub['nama']) ?>
                                    </div>
                                    <?php if ($sub['keterangan']): ?>
                                    <div class="text-xs mt-0.5" style="color:#9ca3af">
                                        <?= sanitize($sub['keterangan']) ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Format">
                                    <div class="text-xs font-mono" style="color:#6b7280">
                                        <?= sanitize($sub['format_nomor']) ?>
                                    </div>
                                    <div class="text-xs mt-0.5" style="color:#9ca3af">
                                        Pad: <?= $sub['pad_digit'] ?> digit
                                        · Instansi: <?= sanitize($sub['instansi']) ?>
                                    </div>
                                </td>
                                <td data-label="Counter">
                                    <span class="counter-badge <?= $sub['counter_bulan_ini'] == 0 ? 'zero' : '' ?>"
                                        id="counter-<?= $sub['id'] ?>">
                                        <span class="realtime-dot" style="width:5px;height:5px"></span>
                                        <?= number_format($sub['counter_bulan_ini']) ?>
                                        <span style="color:inherit;opacity:.6">/ total</span>
                                    </span>
                                    <?php if ($sub['counter_max'] !== null && $sub['counter_max'] > 0): ?>
                                    <div class="text-xs mt-0.5" style="color:#9ca3af">
                                        Maks: <?= number_format($sub['counter_max']) ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Preview">
                                    <span class="nomor-preview" id="preview-<?= $sub['id'] ?>">
                                        <?= sanitize(previewNomor($sub, $sub['counter_bulan_ini'] + 1)) ?>
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <span class="<?= $sub['aktif'] ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                        <?= $sub['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td data-label="Aksi">
                                    <div class="flex gap-1.5 flex-wrap">
                                        <!-- Edit sub -->
                                        <button onclick='editSub(<?= json_encode([
                                            "id"           => $sub["id"],
                                            "kategori_id"  => $sub["kategori_id"],
                                            "kode"         => $sub["kode"],
                                            "nama"         => $sub["nama"],
                                            "instansi"     => $sub["instansi"],
                                            "format_nomor" => $sub["format_nomor"],
                                            "nomor_awal"   => $sub["nomor_awal"],
                                            "pad_digit"    => $sub["pad_digit"],
                                            "keterangan"   => $sub["keterangan"] ?? "",
                                            "urutan"       => $sub["urutan"],
                                        ]) ?>)'
                                            class="btn btn-xs" style="background:#eef3fc;color:#406AAF;border:1px solid #c7d8f5">
                                            Edit
                                        </button>
                                        <!-- Reset counter -->
                                        <button onclick="openResetCounter(<?= $sub['id'] ?>, '<?= addslashes(sanitize($sub['kode'])) ?>')"
                                            class="btn btn-xs" style="background:#fffbea;color:#92400e;border:1px solid #fde68a">
                                            Counter
                                        </button>
                                        <!-- Toggle aktif -->
                                        <a href="kode_surat.php?action=toggle&type=sub&id=<?= $sub['id'] ?>"
                                            onclick="return confirm('Ubah status sub kode ini?')"
                                            class="btn btn-xs <?= $sub['aktif']?'btn-danger':'btn-success' ?>">
                                            <?= $sub['aktif']?'Nonaktif':'Aktifkan' ?>
                                        </a>
                                        <!-- Hapus -->
                                        <a href="kode_surat.php?action=hapus&type=sub&id=<?= $sub['id'] ?>"
                                            onclick="return confirm('Hapus sub kode <?= addslashes(sanitize($sub['kode'])) ?>?')"
                                            class="btn btn-xs btn-danger">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php endif; ?>

                <!-- Baris tambah sub kode -->
                <div class="add-sub-row">
                    <span class="text-xs" style="color:#9ca3af">
                        Kategori <strong><?= sanitize($kat['kode']) ?></strong>
                        · Urutan <?= $kat['urutan'] ?>
                    </span>
                    <button onclick="tambahSubDariKat(<?= $kat['id'] ?>, '<?= addslashes(sanitize($kat['kode'])) ?>')"
                        class="btn btn-xs btn-primary">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        + Tambah Sub Kode
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>
</main>

<!-- ============================================================ -->
<!-- MODAL: TAMBAH / EDIT KATEGORI                                  -->
<!-- ============================================================ -->
<div id="modal-tambah-kat" class="modal-backdrop hidden">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3 class="text-white font-bold text-sm" id="modal-kat-title">Tambah Kategori Utama</h3>
            <p class="text-white/50 text-xs mt-0.5">Kategori adalah pengelompokan jenis surat (level 1)</p>
        </div>
        <div class="modal-body">
            <form method="POST" id="form-kat">
                <input type="hidden" name="type" value="kategori">
                <input type="hidden" id="kat-id-hidden" name="id" value="">

                <div class="grid grid-cols-2 gap-4">
                    <div class="fg">
                        <label class="lbl">Kode Kategori <span style="color:red">*</span></label>
                        <input type="text" name="kode" id="inp-kat-kode" class="inp"
                            placeholder="Contoh: PK, TU, HK"
                            style="text-transform:uppercase"
                            oninput="this.value=this.value.toUpperCase()" required>
                        <p class="text-xs mt-1" style="color:#9ca3af">Huruf kapital, singkat, unik</p>
                    </div>
                    <div class="fg">
                        <label class="lbl">Urutan Tampil</label>
                        <input type="number" name="urutan" id="inp-kat-urutan" class="inp"
                            placeholder="0" min="0" value="0">
                    </div>
                </div>

                <div class="fg">
                    <label class="lbl">Nama Kategori <span style="color:red">*</span></label>
                    <input type="text" name="nama" id="inp-kat-nama" class="inp"
                        placeholder="Contoh: Pemasyarakatan, Tata Usaha" required>
                </div>

                <div class="fg">
                    <label class="lbl">Keterangan <span style="color:#9ca3af;font-weight:400">(opsional)</span></label>
                    <textarea name="keterangan" id="inp-kat-ket" class="inp" rows="2"
                        placeholder="Deskripsi singkat kategori ini..."></textarea>
                </div>

                <div class="flex gap-3 justify-end mt-2">
                    <button type="button" onclick="closeModal('modal-tambah-kat')" class="btn btn-secondary">Batal</button>
                    <button type="submit" id="btn-kat-submit" class="btn btn-primary">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: TAMBAH / EDIT SUB KODE                                  -->
<!-- ============================================================ -->
<div id="modal-tambah-sub" class="modal-backdrop hidden">
    <div class="modal-box" style="max-width:600px">
        <div class="modal-hdr">
            <h3 class="text-white font-bold text-sm" id="modal-sub-title">Tambah Sub Kode Surat</h3>
            <p class="text-white/50 text-xs mt-0.5">Sub kode adalah jenis surat spesifik dalam kategori (level 2)</p>
        </div>
        <div class="modal-body">
            <form method="POST" id="form-sub">
                <input type="hidden" name="type" value="sub">
                <input type="hidden" id="sub-id-hidden" name="id" value="">

                <div class="fg">
                    <label class="lbl">Kategori Utama <span style="color:red">*</span></label>
                    <select name="kategori_id" id="inp-sub-kat" class="inp" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($semuaKategori as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= sanitize($k['kode']) ?> — <?= sanitize($k['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="fg">
                        <label class="lbl">Kode Sub Surat <span style="color:red">*</span></label>
                        <input type="text" name="kode" id="inp-sub-kode" class="inp"
                            placeholder="Contoh: PK-ANAK"
                            oninput="this.value=this.value.toUpperCase();updatePreviewLive()" required>
                        <p class="text-xs mt-1" style="color:#9ca3af">Unik, akan muncul di nomor surat</p>
                    </div>
                    <div class="fg">
                        <label class="lbl">Singkatan Instansi <span style="color:red">*</span></label>
                        <input type="text" name="instansi" id="inp-sub-instansi" class="inp"
                            placeholder="Contoh: LPMGL"
                            oninput="this.value=this.value.toUpperCase();updatePreviewLive()">
                    </div>
                </div>

                <div class="fg">
                    <label class="lbl">Nama / Jenis Surat <span style="color:red">*</span></label>
                    <input type="text" name="nama" id="inp-sub-nama" class="inp"
                        placeholder="Contoh: PK Anak, Surat Masuk Tata Usaha" required>
                </div>

                <div class="fg">
                    <label class="lbl">
                        Format Nomor Surat
                        <span class="ml-1 text-xs font-normal px-1.5 py-0.5 rounded" style="background:#eef3fc;color:#406AAF">
                            Variabel tersedia
                        </span>
                    </label>
                    <input type="text" name="format_nomor" id="inp-sub-format" class="inp font-mono text-xs"
                        value="{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}"
                        oninput="updatePreviewLive()" required>
                    <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                        <?php
                        $vars = ['{NOMOR}','{KODE}','{INSTANSI}','{BULAN_ROMAWI}','{TAHUN}','{BULAN}'];
                        foreach ($vars as $v):
                        ?>
                        <span onclick="insertVar('<?= $v ?>')"
                            class="cursor-pointer px-2 py-0.5 rounded font-mono"
                            style="background:#f0f4fa;color:#406AAF;border:1px solid #c7d8f5">
                            <?= $v ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <div class="fg">
                        <label class="lbl">Nomor Awal</label>
                        <input type="number" name="nomor_awal" id="inp-sub-nomor-awal" class="inp"
                            value="1" min="1" oninput="updatePreviewLive()">
                    </div>
                    <div class="fg">
                        <label class="lbl">Jumlah Digit</label>
                        <select name="pad_digit" id="inp-sub-pad" class="inp" onchange="updatePreviewLive()">
                            <option value="2">2 (01)</option>
                            <option value="3" selected>3 (001)</option>
                            <option value="4">4 (0001)</option>
                            <option value="5">5 (00001)</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label class="lbl">Urutan</label>
                        <input type="number" name="urutan" id="inp-sub-urutan" class="inp" value="0" min="0">
                    </div>
                </div>

                <!-- Preview nomor live -->
                <div class="p-3 rounded-xl mb-4" style="background:#f5f8ff;border:1px solid #c7d8f5">
                    <p class="text-xs font-bold mb-1" style="color:#2d4f87">Preview Nomor Surat:</p>
                    <p id="live-preview" class="font-mono text-sm font-bold" style="color:#1e3560">
                        001/KODE/INSTANSI/V/<?= date('Y') ?>
                    </p>
                </div>

                <div class="fg">
                    <label class="lbl">Keterangan <span style="color:#9ca3af;font-weight:400">(opsional)</span></label>
                    <textarea name="keterangan" id="inp-sub-ket" class="inp" rows="2"
                        placeholder="Catatan atau keterangan tambahan..."></textarea>
                </div>

                <div class="flex gap-3 justify-end mt-2">
                    <button type="button" onclick="closeModal('modal-tambah-sub')" class="btn btn-secondary">Batal</button>
                    <button type="submit" id="btn-sub-submit" class="btn btn-primary">Simpan Sub Kode</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: RESET / ATUR COUNTER                                    -->
<!-- ============================================================ -->
<div id="modal-counter" class="modal-backdrop hidden">
    <div class="modal-box" style="max-width:480px">
        <div class="modal-hdr">
            <h3 class="text-white font-bold text-sm">Atur Counter Nomor Surat</h3>
            <p class="text-white/50 text-xs mt-0.5" id="counter-sub-label">—</p>
        </div>
        <div class="modal-body">
            <div class="p-3 rounded-xl mb-4" style="background:#fffbea;border:1px solid #fde68a">
                <p class="text-xs text-amber-700">
                    ⚠️ Mengubah counter akan mempengaruhi nomor surat berikutnya.
                    Pastikan tidak ada nomor ganda sebelum menyimpan.
                </p>
            </div>
            <form method="POST" id="form-reset-counter">
                <input type="hidden" name="type" value="reset_counter">
                <input type="hidden" id="reset-sub-id" name="id" value="">

                <!-- Counter tidak pernah reset — hanya set nilai manual -->
                <input type="hidden" name="bulan_reset" value="0">
                <input type="hidden" name="tahun_reset" value="0">

                <div class="p-3 rounded-xl mb-4" style="background:#eef3fc;border:1px solid #c7d8f5">
                    <p class="text-xs font-bold" style="color:#2d4f87">ℹ️ Mode: Tidak Pernah Reset</p>
                    <p class="text-xs mt-1" style="color:#406AAF">
                        Nomor urut terus naik selamanya tanpa reset.
                        Gunakan form ini hanya untuk koreksi counter jika terjadi kesalahan data.
                    </p>
                </div>

                <div class="fg">
                    <label class="lbl">Set Counter ke Nilai</label>
                    <input type="number" name="nilai_reset" id="inp-nilai-reset" class="inp"
                        value="0" min="0" placeholder="Contoh: 24 → nomor berikutnya 025">
                    <p class="text-xs mt-1" style="color:#9ca3af">
                        Nomor berikutnya = nilai ini + 1.
                        Contoh: isi 24 → surat berikutnya bernomor 025.
                    </p>
                </div>

                <div class="flex gap-3 justify-end mt-2">
                    <button type="button" onclick="closeModal('modal-counter')" class="btn btn-secondary">Batal</button>
                    <button type="submit"
                        onclick="return confirm('Yakin ingin mengubah counter nomor surat ini?')"
                        class="btn" style="background:#fffbea;color:#92400e;border:1px solid #fde68a">
                        Simpan Counter
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- JAVASCRIPT                                                      -->
<!-- ============================================================ -->
<script>
// ── Accordion ──────────────────────────────────────────────────
const openKats = new Set();

function toggleKat(id) {
    const body   = document.getElementById('body-'+id);
    const arrow  = document.getElementById('arrow-'+id);
    const folder = document.getElementById('folder-'+id);
    const isOpen = !body.classList.contains('hidden');

    if (isOpen) {
        body.classList.add('hidden');
        arrow.classList.remove('open');
        folder.innerHTML = '<path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/>';
        openKats.delete(id);
    } else {
        body.classList.remove('hidden');
        arrow.classList.add('open');
        folder.innerHTML = '<path d="M20 6H12l-2-2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2z"/>';
        openKats.add(id);
    }
}

// Buka semua di-load jika hanya 1-3 kategori
document.addEventListener('DOMContentLoaded', () => {
    const allKats = document.querySelectorAll('[id^="body-"]');
    if (allKats.length <= 3) {
        allKats.forEach(b => {
            const id = b.id.replace('body-','');
            if (!openKats.has(parseInt(id))) toggleKat(parseInt(id));
        });
    }

    // Auto-refresh counter setiap 15 detik
    setInterval(refreshCounters, 15000);
});

// ── Refresh Counter Realtime ────────────────────────────────────
function refreshCounters() {
    fetch('api_counter.php')
        .then(r => r.json())
        .then(data => {
            data.forEach(row => {
                const el = document.getElementById('counter-'+row.id);
                const pr = document.getElementById('preview-'+row.id);
                if (el) {
                    el.innerHTML = `<span class="realtime-dot" style="width:5px;height:5px"></span>
                        ${row.counter} <span style="opacity:.6">/ total</span>`;
                    el.className = 'counter-badge' + (row.counter == 0 ? ' zero' : '');
                }
                if (pr) pr.textContent = row.preview;
            });
        })
        .catch(() => {}); // Gagal silent
}

// ── Modal helpers ───────────────────────────────────────────────
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

// Tutup modal klik backdrop
document.querySelectorAll('.modal-backdrop').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); });
});

// ── Modal Kategori ──────────────────────────────────────────────
function editKategori(id, kode, nama, ket, urutan) {
    document.getElementById('modal-kat-title').textContent = 'Edit Kategori';
    document.getElementById('btn-kat-submit').textContent  = 'Simpan Perubahan';
    document.getElementById('form-kat').action = 'kode_surat.php?action=edit&type=kategori&id='+id;
    document.getElementById('kat-id-hidden').value = id;
    document.getElementById('inp-kat-kode').value   = kode;
    document.getElementById('inp-kat-nama').value   = nama;
    document.getElementById('inp-kat-ket').value    = ket;
    document.getElementById('inp-kat-urutan').value = urutan;
    openModal('modal-tambah-kat');
}

// Reset modal kategori ke mode tambah
document.getElementById('modal-tambah-kat').addEventListener('click', e => {
    if (e.target.id === 'modal-tambah-kat') return;
});
document.querySelector('[onclick="openModal(\'modal-tambah-kat\')"]')
    ?.addEventListener('click', () => {
    document.getElementById('modal-kat-title').textContent = 'Tambah Kategori Utama';
    document.getElementById('btn-kat-submit').textContent  = 'Simpan Kategori';
    document.getElementById('form-kat').action = 'kode_surat.php?action=tambah&type=kategori';
    document.getElementById('kat-id-hidden').value = '';
    document.getElementById('form-kat').reset();
});

// ── Modal Sub Kode ──────────────────────────────────────────────
function editSub(data) {
    document.getElementById('modal-sub-title').textContent = 'Edit Sub Kode Surat';
    document.getElementById('btn-sub-submit').textContent  = 'Simpan Perubahan';
    document.getElementById('form-sub').action = 'kode_surat.php?action=edit&type=sub&id='+data.id;
    document.getElementById('sub-id-hidden').value       = data.id;
    document.getElementById('inp-sub-kat').value          = data.kategori_id;
    document.getElementById('inp-sub-kode').value         = data.kode;
    document.getElementById('inp-sub-nama').value         = data.nama;
    document.getElementById('inp-sub-instansi').value     = data.instansi;
    document.getElementById('inp-sub-format').value       = data.format_nomor;
    document.getElementById('inp-sub-nomor-awal').value   = data.nomor_awal;
    document.getElementById('inp-sub-pad').value          = data.pad_digit;
    document.getElementById('inp-sub-ket').value          = data.keterangan || '';
    document.getElementById('inp-sub-urutan').value       = data.urutan;
    updatePreviewLive();
    openModal('modal-tambah-sub');
}

function tambahSubDariKat(katId, katKode) {
    document.getElementById('modal-sub-title').textContent = 'Tambah Sub Kode — ' + katKode;
    document.getElementById('btn-sub-submit').textContent  = 'Simpan Sub Kode';
    document.getElementById('form-sub').action = 'kode_surat.php?action=tambah&type=sub';
    document.getElementById('sub-id-hidden').value = '';
    document.getElementById('form-sub').reset();
    document.getElementById('inp-sub-kat').value    = katId;
    document.getElementById('inp-sub-format').value = '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
    document.getElementById('inp-sub-instansi').value = 'LPMGL';
    document.getElementById('inp-sub-pad').value    = '3';
    document.getElementById('inp-sub-nomor-awal').value = '1';
    updatePreviewLive();
    openModal('modal-tambah-sub');
}

document.querySelector('[onclick="openModal(\'modal-tambah-sub\')"]')
    ?.addEventListener('click', () => {
    document.getElementById('modal-sub-title').textContent = 'Tambah Sub Kode Surat';
    document.getElementById('btn-sub-submit').textContent  = 'Simpan Sub Kode';
    document.getElementById('form-sub').action = 'kode_surat.php?action=tambah&type=sub';
    document.getElementById('sub-id-hidden').value = '';
    document.getElementById('form-sub').reset();
    document.getElementById('inp-sub-format').value   = '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
    document.getElementById('inp-sub-instansi').value = 'LPMGL';
    document.getElementById('inp-sub-pad').value      = '3';
    document.getElementById('inp-sub-nomor-awal').value = '1';
    updatePreviewLive();
});

// Preview nomor live
function updatePreviewLive() {
    const kode     = document.getElementById('inp-sub-kode').value || 'KODE';
    const instansi = document.getElementById('inp-sub-instansi').value || 'INSTANSI';
    const format   = document.getElementById('inp-sub-format').value || '{NOMOR}/{KODE}/{INSTANSI}/{BULAN_ROMAWI}/{TAHUN}';
    const pad      = parseInt(document.getElementById('inp-sub-pad').value) || 3;
    const awal     = parseInt(document.getElementById('inp-sub-nomor-awal').value) || 1;
    const roman    = ['','I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    const bln      = new Date().getMonth() + 1;
    const thn      = new Date().getFullYear();
    const nomor    = String(awal).padStart(pad, '0');
    const result   = format
        .replace('{NOMOR}', nomor)
        .replace('{KODE}', kode)
        .replace('{INSTANSI}', instansi)
        .replace('{BULAN_ROMAWI}', roman[bln])
        .replace('{BULAN}', String(bln).padStart(2,'0'))
        .replace('{TAHUN}', thn);
    document.getElementById('live-preview').textContent = result;
}

function insertVar(v) {
    const inp = document.getElementById('inp-sub-format');
    const pos = inp.selectionStart;
    const val = inp.value;
    inp.value = val.slice(0,pos) + v + val.slice(inp.selectionEnd);
    inp.focus();
    inp.setSelectionRange(pos+v.length, pos+v.length);
    updatePreviewLive();
}

// ── Modal Counter Reset ─────────────────────────────────────────
function openResetCounter(subId, kode) {
    document.getElementById('reset-sub-id').value = subId;
    document.getElementById('counter-sub-label').textContent = 'Sub kode: ' + kode;
    document.getElementById('form-reset-counter').action = 'kode_surat.php';
    openModal('modal-counter');
}

// ── Search / Filter ─────────────────────────────────────────────
function filterKode(q) {
    q = q.toLowerCase().trim();
    document.querySelectorAll('.kat-row').forEach(row => {
        const katSearch = row.dataset.search || '';
        const subRows   = row.querySelectorAll('tbody tr');
        let katMatch    = !q || katSearch.includes(q);
        let subMatch    = false;

        subRows.forEach(sr => {
            const match = !q || (sr.dataset.search || '').includes(q);
            sr.style.display = match || !q ? '' : 'none';
            if (match) subMatch = true;
        });

        const visible = !q || katMatch || subMatch;
        row.style.display = visible ? '' : 'none';

        // Auto-buka jika ada sub yang match
        if (q && subMatch) {
            const id  = row.id.replace('kat-','');
            const body= document.getElementById('body-'+id);
            if (body && body.classList.contains('hidden')) toggleKat(parseInt(id));
        }
    });
}
</script>
</body>
</html>
