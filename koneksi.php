<?php
// ============================================================
// koneksi.php
// File koneksi ke database MySQL menggunakan PDO
// PDO dipilih karena mendukung prepared statement & transaksi
// yang diperlukan untuk fitur anti-tabrakan nomor surat
// ============================================================

// Konfigurasi database — sesuaikan dengan XAMPP Anda
define('DB_HOST', 'localhost');
define('DB_NAME', 'sipas_lapas');
define('DB_USER', 'root');
define('DB_PASS', '');          // Kosong untuk XAMPP default
define('DB_CHARSET', 'utf8mb4');

// Konfigurasi aplikasi
define('APP_NAME', 'SIPAS');
define('APP_FULL_NAME', 'Sistem Informasi Persuratan Lapas Kelas IIA Magelang');
define('INSTANSI', 'LAPAS MAGELANG');
define('UPLOAD_DIR', __DIR__ . '/assets/uploads/');
define('UPLOAD_URL', 'assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Membuat koneksi PDO ke database.
 * Fungsi ini dipanggil setiap kali file membutuhkan koneksi.
 *
 * @return PDO
 */
function getDB(): PDO {
    static $pdo = null; // Singleton — hanya buat satu koneksi per request

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Lempar exception jika error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Fetch sebagai array asosiatif
            PDO::ATTR_EMULATE_PREPARES   => false,                    // Gunakan prepared statement native
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Tampilkan pesan error yang aman (jangan ekspos password)
            die('<div style="font-family:sans-serif;padding:20px;color:red;">
                <h3>❌ Koneksi Database Gagal</h3>
                <p>Pastikan XAMPP berjalan dan database <strong>' . DB_NAME . '</strong> sudah dibuat.</p>
                <small>Error: ' . htmlspecialchars($e->getMessage()) . '</small>
            </div>');
        }
    }

    return $pdo;
}

// ============================================================
// FUNGSI INTI: generateNomorSurat()
// Ini adalah fungsi PALING PENTING dalam sistem.
// Menggunakan transaksi + SELECT FOR UPDATE untuk mencegah
// duplikasi nomor surat walaupun banyak user login bersamaan.
// ============================================================

/**
 * Generate nomor surat otomatis dengan anti-duplikasi.
 *
 * Algoritma:
 * 1. Mulai transaksi database
 * 2. LOCK baris counter dengan SELECT FOR UPDATE
 *    (user lain yang mencoba generate pada saat bersamaan akan MENUNGGU)
 * 3. Increment counter
 * 4. Simpan counter baru
 * 5. Commit transaksi (lock dilepas)
 *
 * @param string $kodeSurat  Kode surat: UND, SK, ST, INT
 * @param int    $bulan      Bulan (1-12), default bulan ini
 * @param int    $tahun      Tahun, default tahun ini
 * @return string Nomor surat format: 001/UND/LAPAS MAGELANG/IV/2026
 * @throws Exception Jika generate gagal
 */
function generateNomorSurat(string $kodeSurat, int $bulan = 0, int $tahun = 0): string {
    $db = getDB();

    // Gunakan bulan & tahun saat ini jika tidak diberikan
    if ($bulan === 0) $bulan = (int)date('n');
    if ($tahun === 0) $tahun = (int)date('Y');

    // Konversi bulan ke angka Romawi
    $romanMonths = [
        1=>'I', 2=>'II', 3=>'III', 4=>'IV', 5=>'V', 6=>'VI',
        7=>'VII', 8=>'VIII', 9=>'IX', 10=>'X', 11=>'XI', 12=>'XII'
    ];
    $bulanRomawi = $romanMonths[$bulan];

    try {
        // === MULAI TRANSAKSI ===
        $db->beginTransaction();

        // Coba dapatkan counter yang sudah ada — KUNCI BARIS INI
        // FOR UPDATE: baris ini di-lock sampai transaksi selesai
        // User lain yang hit fungsi ini akan QUEUE di sini (tidak crash)
        $stmt = $db->prepare(
            "SELECT id, counter FROM surat_counter
             WHERE kode_surat = ? AND bulan = ? AND tahun = ?
             FOR UPDATE"
        );
        $stmt->execute([$kodeSurat, $bulan, $tahun]);
        $row = $stmt->fetch();

        if ($row) {
            // Counter sudah ada → increment
            $counterBaru = $row['counter'] + 1;
            $db->prepare(
                "UPDATE surat_counter SET counter = ? WHERE id = ?"
            )->execute([$counterBaru, $row['id']]);
        } else {
            // Counter belum ada → buat baru mulai dari 1
            $counterBaru = 1;
            $db->prepare(
                "INSERT INTO surat_counter (kode_surat, bulan, tahun, counter) VALUES (?, ?, ?, 1)"
            )->execute([$kodeSurat, $bulan, $tahun]);
        }

        // === COMMIT TRANSAKSI (lock dilepas di sini) ===
        $db->commit();

        // Format nomor urut menjadi 3 digit: 1 → 001
        $nomorUrut = str_pad($counterBaru, 3, '0', STR_PAD_LEFT);

        // Rakit nomor surat lengkap
        return "{$nomorUrut}/{$kodeSurat}/" . INSTANSI . "/{$bulanRomawi}/{$tahun}";

    } catch (Exception $e) {
        // Jika ada error, batalkan transaksi
        $db->rollBack();
        throw new Exception("Gagal generate nomor surat: " . $e->getMessage());
    }
}

// ============================================================
// FUNGSI V2: generateNomorSuratV2()
// Generate nomor surat berdasarkan sub_kode_id (sistem hierarki baru)
// ============================================================

function generateNomorSuratV2(int $subKodeId, int $bulan = 0, int $tahun = 0): array {
    $db = getDB();
    if ($bulan === 0) $bulan = (int)date('n');
    if ($tahun === 0) $tahun = (int)date('Y');

    $sub = $db->prepare("SELECT * FROM sub_kode_surat WHERE id = ? AND aktif = 1");
    $sub->execute([$subKodeId]);
    $subData = $sub->fetch();
    if (!$subData) throw new Exception('Sub kode surat tidak ditemukan atau tidak aktif.');

    $roman = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',
              7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];

    try {
        $db->beginTransaction();

        // ============================================================
        // COUNTER GLOBAL — satu urutan untuk SEMUA surat tanpa terkecuali.
        // Contoh hasil:
        //   001/PK-DEWASA/LPMGL/V/2026  ← surat ke-1
        //   002/TU-IN/LPMGL/V/2026      ← surat ke-2 (beda sub kode, lanjut!)
        //   003/PK-ANAK/LPMGL/V/2026    ← surat ke-3 (tetap lanjut)
        //
        // Implementasi: sub_kode_id = 0 sebagai ID global permanen,
        // bulan=0, tahun=0 agar tidak pernah reset.
        // Semua sub kode share satu baris counter ini.
        // Lock FOR UPDATE mencegah duplikasi saat multi-user.
        // ============================================================

        $stmt = $db->prepare(
            "SELECT id, counter FROM nomor_surat_counter
             WHERE sub_kode_id = 0 AND bulan = 0 AND tahun = 0 FOR UPDATE"
        );
        $stmt->execute();
        $row = $stmt->fetch();

        if ($row) {
            // Counter global sudah ada → increment
            $counterBaru = $row['counter'] + 1;
            $db->prepare("UPDATE nomor_surat_counter SET counter=? WHERE id=?")
               ->execute([$counterBaru, $row['id']]);
        } else {
            // Pertama kali → cek nomor tertinggi dari surat yang sudah ada
            $maxExisting = $db->query(
                "SELECT MAX(CAST(SUBSTRING_INDEX(nomor_surat,'/',1) AS UNSIGNED))
                 FROM surat"
            )->fetchColumn();
            $counterBaru = max(1, (int)$maxExisting + 1, (int)$subData['nomor_awal']);
            $db->prepare(
                "INSERT INTO nomor_surat_counter (sub_kode_id, bulan, tahun, counter)
                 VALUES (0, 0, 0, ?)"
            )->execute([$counterBaru]);
        }
        $db->commit();

        // Format nomor urut sesuai pad_digit sub kode (misal 3 = 001)
        $nomor = str_pad($counterBaru, (int)$subData['pad_digit'], '0', STR_PAD_LEFT);

        // Bulan & tahun diambil dari tanggal surat aktual
        $nomorSurat = str_replace(
            ['{NOMOR}', '{KODE}', '{INSTANSI}', '{BULAN_ROMAWI}', '{BULAN}', '{TAHUN}'],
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

        return ['nomor' => $nomorSurat, 'sub_kode_id' => $subKodeId, 'counter' => $counterBaru];

    } catch (Exception $e) {
        $db->rollBack();
        throw new Exception("Gagal generate nomor surat: " . $e->getMessage());
    }
}

function getKategoriDenganSub(): array {
    $db = getDB();
    $kategori = $db->query(
        "SELECT k.id, k.kode, k.nama FROM kategori_surat k
         WHERE k.aktif = 1 ORDER BY k.urutan ASC, k.kode ASC"
    )->fetchAll();
    foreach ($kategori as &$kat) {
        $sub = $db->prepare(
            "SELECT s.id, s.kode, s.nama FROM sub_kode_surat s
             WHERE s.kategori_id=? AND s.aktif=1 ORDER BY s.urutan ASC, s.kode ASC"
        );
        $sub->execute([$kat['id']]);
        $kat['sub'] = $sub->fetchAll();
    }
    return $kategori;
}

// ============================================================
// Fungsi Helper Umum
// ============================================================

/**
 * Cek apakah user sudah login. Jika belum, redirect ke login.
 */
function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . getBaseUrl() . 'login.php');
        exit;
    }
}

/**
 * Ambil base URL aplikasi secara dinamis.
 */
function getBaseUrl(): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);
    // Normalisasi path agar tidak dobel slash
    $path = rtrim($path, '/') . '/';
    return "{$protocol}://{$host}{$path}";
}

/**
 * Sanitasi input dari user untuk mencegah XSS.
 *
 * @param string $input
 * @return string
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Format tanggal dari Y-m-d ke format Indonesia (d F Y).
 *
 * @param string $date Format: Y-m-d
 * @return string Format: 28 April 2026
 */
function formatTanggalIndonesia(string $date): string {
    $bulanId = [
        'January'=>'Januari','February'=>'Februari','March'=>'Maret',
        'April'=>'April','May'=>'Mei','June'=>'Juni','July'=>'Juli',
        'August'=>'Agustus','September'=>'September','October'=>'Oktober',
        'November'=>'November','December'=>'Desember'
    ];
    $formatted = date('d F Y', strtotime($date));
    return strtr($formatted, $bulanId);
}

/**
 * Tampilkan badge status dengan warna sesuai.
 *
 * @param string $status draft|diproses|selesai
 * @return string HTML badge
 */
function statusBadge(string $status): string {
    $map = [
        'draft'    => ['background:#fffbea;color:#92400e;border:1px solid #fde68a',  'Draft'],
        'diproses' => ['background:#eef3fc;color:#1e3560;border:1px solid #c7d8f5', 'Diproses'],
        'selesai'  => ['background:#f0fdf4;color:#166534;border:1px solid #bbf7d0', 'Selesai'],
    ];
    [$style, $label] = $map[$status] ?? ['background:#f3f4f6;color:#374151;border:1px solid #e5e7eb', $status];
    return "<span style=\"display:inline-block;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700;{$style}\">{$label}</span>";
}

function jenisBadge(string $jenis): string {
    if ($jenis === 'masuk') {
        return '<span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#eef3fc;color:#406AAF;border:1px solid #c7d8f5">Masuk</span>';
    }
    return '<span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#fef2f2;color:#991b1b;border:1px solid #fecaca">Keluar</span>';
}
