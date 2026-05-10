<?php
session_start();
require_once 'koneksi.php';
requireLogin();
$db = getDB();
$totalSurat   = $db->query("SELECT COUNT(*) FROM surat")->fetchColumn();
$totalMasuk   = $db->query("SELECT COUNT(*) FROM surat WHERE jenis_surat='masuk'")->fetchColumn();
$totalKeluar  = $db->query("SELECT COUNT(*) FROM surat WHERE jenis_surat='keluar'")->fetchColumn();
$totalDiproses= $db->query("SELECT COUNT(*) FROM surat WHERE status='diproses'")->fetchColumn();
$totalSelesai = $db->query("SELECT COUNT(*) FROM surat WHERE status='selesai'")->fetchColumn();
$totalDraft   = $db->query("SELECT COUNT(*) FROM surat WHERE status='draft'")->fetchColumn();
$hariIni      = $db->query("SELECT COUNT(*) FROM surat WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$suratTerbaru = $db->query(
    "SELECT s.*, u.nama_lengkap AS dibuat_nama FROM surat s
     LEFT JOIN users u ON s.dibuat_oleh=u.id
     ORDER BY s.created_at DESC LIMIT 10"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — SIPAS</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
* { font-family: 'Plus Jakarta Sans', sans-serif; }
:root { --biru:#406AAF; --biru-tua:#2d4f87; --biru-gelap:#1e3560; --kuning:#F7DD7D; }
body { background: #f0f4fa; }
.stat-card { animation: fadeUp .4s ease both; }
@keyframes fadeUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
.stat-card:nth-child(1){animation-delay:.05s}
.stat-card:nth-child(2){animation-delay:.10s}
.stat-card:nth-child(3){animation-delay:.15s}
.stat-card:nth-child(4){animation-delay:.20s}
.stat-card:nth-child(5){animation-delay:.25s}
.stat-card:nth-child(6){animation-delay:.30s}
.card-biru {
    background: linear-gradient(135deg, #1e3560, #406AAF);
    color: white;
}
.tbl-head { background: linear-gradient(135deg, #1e3560, #2d4f87); }
.badge-no {
    background: #eef3fc;
    color: #1e3560;
    font-family: monospace;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    border: 1px solid #c7d8f5;
}
.page-header {
    background: linear-gradient(135deg, #1e3560 0%, #406AAF 100%);
    border-radius: 16px;
    padding: 24px 28px;
    position: relative;
    overflow: hidden;
    margin-bottom: 24px;
}
.page-header::before {
    content:'';
    position:absolute; bottom:0; left:0; right:0; height:3px;
    background: linear-gradient(90deg, transparent, #F7DD7D, transparent);
}
.page-header::after {
    content:'';
    position:absolute; top:-40px; right:-40px;
    width:150px; height:150px; border-radius:50%;
    border: 30px solid rgba(247,221,125,0.1);
}
</style>
</head>
<body class="min-h-screen">
<?php require_once 'includes/sidebar.php'; ?>

<main class="main-content pt-14 min-h-screen">
<div class="p-5 max-w-7xl mx-auto">

    <!-- Page header -->
    <div class="page-header">
        <div class="flex items-start justify-between relative z-10">
            <div>
                <p class="text-xs font-bold tracking-widest uppercase mb-1" style="color:#F7DD7D;opacity:.9">
                    Selamat Datang
                </p>
                <h2 class="text-xl font-bold text-white">
                    <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? '') ?>
                </h2>
                <p class="text-white/60 text-sm mt-1"><?= date('l, d F Y') ?></p>
            </div>
            <div class="text-right hidden sm:block">
                <div class="text-xs font-semibold uppercase tracking-wider" style="color:#F7DD7D;opacity:.8">
                    Lapas Kelas IIA Magelang
                </div>
                <div class="text-white/50 text-xs mt-0.5">Sistem Informasi Persuratan</div>
            </div>
        </div>
    </div>

    <!-- STAT CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">

        <!-- Total -->
        <div class="stat-card card-biru rounded-2xl p-4 shadow-sm relative overflow-hidden">
            <div class="absolute top-2 right-2 w-12 h-12 rounded-full"
                style="background:rgba(247,221,125,0.15)"></div>
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-3"
                style="background:rgba(247,221,125,0.2)">
                <svg class="w-4 h-4" style="color:#F7DD7D" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2"/>
                </svg>
            </div>
            <div class="text-2xl font-bold"><?= number_format($totalSurat) ?></div>
            <div class="text-white/70 text-xs mt-0.5">Total Surat</div>
        </div>

        <!-- Masuk -->
        <div class="stat-card bg-white rounded-2xl p-4 shadow-sm border" style="border-color:#e2ecf9">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-3"
                style="background:#eef3fc">
                <svg class="w-4 h-4" style="color:#406AAF" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16l-4-4m0 0l4-4m-4 4h18"/>
                </svg>
            </div>
            <div class="text-2xl font-bold" style="color:#1e3560"><?= number_format($totalMasuk) ?></div>
            <div class="text-xs mt-0.5" style="color:#406AAF">Surat Masuk</div>
        </div>

        <!-- Keluar -->
        <div class="stat-card bg-white rounded-2xl p-4 shadow-sm border" style="border-color:#e2ecf9">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-3" style="background:#eef3fc">
                <svg class="w-4 h-4" style="color:#406AAF" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                </svg>
            </div>
            <div class="text-2xl font-bold" style="color:#1e3560"><?= number_format($totalKeluar) ?></div>
            <div class="text-xs mt-0.5" style="color:#406AAF">Surat Keluar</div>
        </div>

        <!-- Draft -->
        <div class="stat-card bg-white rounded-2xl p-4 shadow-sm border" style="border-color:#e2ecf9">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-3"
                style="background:#fffbea">
                <svg class="w-4 h-4" style="color:#b45309" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <div class="text-2xl font-bold" style="color:#1e3560"><?= number_format($totalDraft) ?></div>
            <div class="text-xs mt-0.5 text-amber-600">Draft</div>
        </div>

        <!-- Diproses -->
        <div class="stat-card bg-white rounded-2xl p-4 shadow-sm border" style="border-color:#e2ecf9">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-3" style="background:#eff6ff">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="text-2xl font-bold" style="color:#1e3560"><?= number_format($totalDiproses) ?></div>
            <div class="text-xs mt-0.5 text-blue-500">Diproses</div>
        </div>

        <!-- Selesai -->
        <div class="stat-card bg-white rounded-2xl p-4 shadow-sm border" style="border-color:#e2ecf9">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center mb-3" style="background:#f0fdf4">
                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="text-2xl font-bold" style="color:#1e3560"><?= number_format($totalSelesai) ?></div>
            <div class="text-xs mt-0.5 text-green-500">Selesai</div>
        </div>
    </div>

    <!-- TABEL SURAT TERBARU -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden" style="border:1px solid #e2ecf9">

        <!-- Header tabel -->
        <div class="tbl-head flex items-center justify-between px-6 py-4 relative overflow-hidden">
            <div class="absolute bottom-0 left-0 right-0 h-0.5"
                style="background:linear-gradient(90deg,transparent,#F7DD7D,transparent)"></div>
            <div>
                <h3 class="text-sm font-bold text-white">Surat Terbaru</h3>
                <p class="text-white/50 text-xs mt-0.5">10 surat terakhir yang ditambahkan</p>
            </div>
            <a href="surat.php"
                class="text-xs font-bold px-3 py-1.5 rounded-lg transition-all flex items-center gap-1"
                style="background:rgba(247,221,125,0.15);color:#F7DD7D;border:1px solid rgba(247,221,125,0.3)">
                Lihat Semua
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background:#f5f8ff;border-bottom:1px solid #e2ecf9">
                        <th class="text-left px-5 py-3 text-xs font-bold uppercase tracking-wider" style="color:#406AAF">No. Surat</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider" style="color:#406AAF">Perihal</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider" style="color:#406AAF">Jenis</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider" style="color:#406AAF">Status</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider" style="color:#406AAF">Tanggal</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider" style="color:#406AAF">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($suratTerbaru)): ?>
                    <tr><td colspan="6" class="py-14 text-center" style="color:#9ca3af">
                        <svg class="w-10 h-10 mx-auto mb-3 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="font-semibold text-sm">Belum ada data surat</p>
                    </td></tr>
                    <?php else: foreach ($suratTerbaru as $s): ?>
                    <tr style="border-bottom:1px solid #f0f4fa" onmouseover="this.style.background='#f8faff'" onmouseout="this.style.background=''">
                        <td class="px-5 py-3.5">
                            <span class="badge-no"><?= htmlspecialchars($s['nomor_surat']) ?></span>
                        </td>
                        <td class="px-4 py-3.5 font-medium max-w-xs truncate" style="color:#1e3560">
                            <?= htmlspecialchars($s['perihal']) ?>
                        </td>
                        <td class="px-4 py-3.5"><?= jenisBadge($s['jenis_surat']) ?></td>
                        <td class="px-4 py-3.5"><?= statusBadge($s['status']) ?></td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap" style="color:#6b7280">
                            <?= formatTanggalIndonesia($s['tanggal_surat']) ?>
                        </td>
                        <td class="px-4 py-3.5">
                            <a href="surat.php?action=detail&id=<?= $s['id'] ?>"
                                class="text-xs font-bold px-2.5 py-1 rounded-lg"
                                style="color:#406AAF;background:#eef3fc;border:1px solid #c7d8f5">
                                Detail
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</main>
</body>
</html>
