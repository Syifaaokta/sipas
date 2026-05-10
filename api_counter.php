<?php
// ============================================================
// api_counter.php
// Endpoint JSON untuk refresh counter nomor surat secara realtime
// Dipanggil dari kode_surat.php setiap 15 detik via JS fetch()
// ============================================================

session_start();
require_once 'koneksi.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db = getDB();

// Counter GLOBAL: sub_kode_id=0, bulan=0, tahun=0 = satu counter untuk semua surat
$globalCounter = $db->query(
    "SELECT counter FROM nomor_surat_counter
     WHERE sub_kode_id=0 AND bulan=0 AND tahun=0 LIMIT 1"
)->fetchColumn() ?: 0;

$rows = $db->query(
    "SELECT s.id, s.kode, s.instansi, s.format_nomor, s.pad_digit
     FROM sub_kode_surat s ORDER BY s.id"
)->fetchAll();

// Tambahkan counter global ke setiap baris
foreach ($rows as &$r) { $r['counter'] = (int)$globalCounter; }
unset($r);

// Konversi bulan ke Romawi
$roman = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',
          7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
$bulan = (int)date('n');
$tahun = date('Y');

$result = [];
foreach ($rows as $r) {
    // Preview = counter berikutnya
    $next  = (int)$r['counter'] + 1;
    $nomor = str_pad($next, $r['pad_digit'], '0', STR_PAD_LEFT);
    $preview = str_replace(
        ['{NOMOR}', '{KODE}', '{INSTANSI}', '{BULAN_ROMAWI}', '{BULAN}', '{TAHUN}'],
        [$nomor, $r['kode'], $r['instansi'], $roman[$bulan], str_pad($bulan,2,'0',STR_PAD_LEFT), $tahun],
        $r['format_nomor']
    );
    $result[] = [
        'id'      => $r['id'],
        'counter' => (int)$r['counter'],
        'preview' => $preview,
    ];
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
