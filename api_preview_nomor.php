<?php
// api_preview_nomor.php — Preview nomor surat berikutnya (realtime)
session_start();
require_once 'koneksi.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$subKodeId = (int)($_GET['sub_kode_id'] ?? 0);
$tanggal   = $_GET['tanggal'] ?? date('Y-m-d');

// Validasi tanggal, fallback ke hari ini
$ts    = strtotime($tanggal);
if (!$ts) $ts = time();
$bulan = (int)date('n', $ts);
$tahun = (int)date('Y', $ts);

$roman = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',
          7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];

if (!$subKodeId) {
    echo json_encode(['error'=>true,'preview'=>'—']);
    exit;
}

try {
    $db = getDB();

    // Ambil data sub kode
    $sub = $db->prepare("SELECT * FROM sub_kode_surat WHERE id = ?");
    $sub->execute([$subKodeId]);
    $subData = $sub->fetch();

    if (!$subData) {
        echo json_encode(['error'=>true,'preview'=>'Sub kode tidak ditemukan']);
        exit;
    }

    // Ambil counter global (sub_kode_id=0, bulan=0, tahun=0)
    $ctr = $db->query(
        "SELECT counter FROM nomor_surat_counter
         WHERE sub_kode_id=0 AND bulan=0 AND tahun=0 LIMIT 1"
    )->fetch();

    // Nomor berikutnya = counter saat ini + 1
    $next = $ctr ? ((int)$ctr['counter'] + 1) : 1;

    // Format nomor sesuai pad_digit & template
    $nomor   = str_pad($next, (int)$subData['pad_digit'], '0', STR_PAD_LEFT);
    $preview = str_replace(
        ['{NOMOR}','{KODE}','{INSTANSI}','{BULAN_ROMAWI}','{BULAN}','{TAHUN}'],
        [
            $nomor,
            $subData['kode'],
            $subData['instansi'],
            $roman[$bulan],
            str_pad($bulan, 2, '0', STR_PAD_LEFT),
            $tahun,
        ],
        $subData['format_nomor']
    );

    echo json_encode([
        'error'       => false,
        'preview'     => $preview,
        'next'        => $next,
        'counter_now' => $ctr ? (int)$ctr['counter'] : 0,
        'sub_kode'    => $subData['kode'],
        'bulan_romawi'=> $roman[$bulan],
        'tahun'       => $tahun,
    ]);

} catch (Exception $e) {
    echo json_encode(['error'=>true,'preview'=>'Error: '.$e->getMessage()]);
}
