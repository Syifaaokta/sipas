<?php
session_start();
require_once 'koneksi.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role']         = $user['role'];
            $_SESSION['jabatan']      = $user['jabatan'];
            session_regenerate_id(true);
            header('Location: dashboard.php'); exit;
        } else { $error = 'Username atau password salah.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — SIPAS Lapas Kelas IIA Magelang</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
* { font-family: 'Plus Jakarta Sans', sans-serif; }
:root {
    --biru: #406AAF;
    --biru-tua: #2d4f87;
    --biru-gelap: #1e3560;
    --kuning: #F7DD7D;
    --kuning-tua: #e8c84a;
}
body {
    background: linear-gradient(160deg, var(--biru-gelap) 0%, var(--biru) 50%, var(--biru-tua) 100%);
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
/* Batik/motif background */
body::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
        radial-gradient(circle at 20% 20%, rgba(247,221,125,0.08) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(247,221,125,0.06) 0%, transparent 50%),
        repeating-linear-gradient(
            45deg,
            transparent,
            transparent 40px,
            rgba(255,255,255,0.015) 40px,
            rgba(255,255,255,0.015) 41px
        );
    pointer-events: none;
}
/* Ornament sudut */
.ornament-tl {
    position: absolute; top: -60px; left: -60px;
    width: 220px; height: 220px;
    border-radius: 50%;
    border: 40px solid rgba(247,221,125,0.12);
}
.ornament-br {
    position: absolute; bottom: -80px; right: -80px;
    width: 280px; height: 280px;
    border-radius: 50%;
    border: 50px solid rgba(247,221,125,0.08);
}
.ornament-tr {
    position: absolute; top: 30%; right: -40px;
    width: 120px; height: 120px;
    border-radius: 50%;
    border: 25px solid rgba(247,221,125,0.1);
}
/* Garis kuning dekoratif */
.gold-stripe {
    position: absolute; top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, transparent, var(--kuning), transparent);
}
/* Card */
.login-card {
    background: rgba(255,255,255,0.97);
    border-radius: 16px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.35), 0 0 0 1px rgba(255,255,255,0.15);
}
/* Header card */
.card-header {
    background: linear-gradient(135deg, var(--biru-gelap), var(--biru));
    border-radius: 16px 16px 0 0;
    padding: 28px 32px 24px;
    position: relative;
    overflow: hidden;
}
.card-header::before {
    content: '';
    position: absolute;
    bottom: -1px; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, transparent, var(--kuning), transparent);
}
/* Input */
.inp {
    width: 100%;
    padding: 11px 16px 11px 44px;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    background: #f8faff;
    font-size: 14px;
    color: #1e3560;
    transition: all .2s;
}
.inp:focus { outline: none; border-color: #406AAF; background: #fff; box-shadow: 0 0 0 3px rgba(64,106,175,0.12); }
/* Tombol */
.btn-login {
    width: 100%;
    padding: 13px;
    background: linear-gradient(135deg, var(--biru-gelap), var(--biru));
    color: #fff;
    font-weight: 700;
    font-size: 14px;
    letter-spacing: .5px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    transition: all .2s;
    position: relative;
    overflow: hidden;
}
.btn-login::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 2px;
    background: var(--kuning);
    opacity: .8;
}
.btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(64,106,175,0.4); }
.btn-login:active { transform: translateY(0); }
</style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

<div class="ornament-tl"></div>
<div class="ornament-br"></div>
<div class="ornament-tr"></div>
<div class="gold-stripe"></div>

<div class="w-full max-w-md relative z-10">

    <!-- Kop instansi -->
    <div class="text-center mb-5">
        <p class="text-white/50 text-xs tracking-widest uppercase font-semibold">Kementerian Imigrasi</p>
        <p class="text-white/80 text-sm font-semibold mt-0.5">Direktorat Jenderal Pemasyarakatan</p>
    </div>

    <!-- Card login -->
    <div class="login-card overflow-hidden">

        <!-- Header card dengan logo -->
        <div class="card-header">
            <div class="flex items-center gap-4">
                <!-- Logo Pemasyarakatan SVG -->
                <div class="flex-shrink-0">
                    <svg width="64" height="64" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
                        <!-- Lingkaran luar -->
                        <circle cx="32" cy="32" r="30" fill="none" stroke="#F7DD7D" stroke-width="2"/>
                        <!-- Badan logo: siluet gedung lapas stilasi -->
                        <!-- Bentuk perisai tengah -->
                        <path d="M32 8 L48 16 L48 40 Q48 52 32 58 Q16 52 16 40 L16 16 Z"
                              fill="none" stroke="#F7DD7D" stroke-width="1.5" stroke-linejoin="round"/>
                        <!-- Pintu utama -->
                        <rect x="27" y="38" width="10" height="14" rx="5" fill="#F7DD7D" opacity="0.9"/>
                        <!-- Menara kiri -->
                        <rect x="18" y="24" width="7" height="18" rx="1" fill="none" stroke="#F7DD7D" stroke-width="1.2"/>
                        <rect x="19.5" y="22" width="4" height="4" rx="1" fill="#F7DD7D" opacity="0.7"/>
                        <!-- Menara kanan -->
                        <rect x="39" y="24" width="7" height="18" rx="1" fill="none" stroke="#F7DD7D" stroke-width="1.2"/>
                        <rect x="40.5" y="22" width="4" height="4" rx="1" fill="#F7DD7D" opacity="0.7"/>
                        <!-- Bintang kecil atas -->
                        <polygon points="32,11 33,14 36,14 33.5,16 34.5,19 32,17 29.5,19 30.5,16 28,14 31,14"
                                 fill="#F7DD7D" opacity="0.9"/>
                        <!-- Jendela tengah -->
                        <rect x="29" y="29" width="6" height="6" rx="1" fill="#F7DD7D" opacity="0.6"/>
                        <!-- Ornamen bawah -->
                        <path d="M20 52 Q32 56 44 52" stroke="#F7DD7D" stroke-width="1" fill="none" opacity="0.5"/>
                    </svg>
                </div>
                <!-- Nama instansi -->
                <div>
                    <p class="text-yellow-300 text-xs font-semibold tracking-wider uppercase opacity-90">SIPAS</p>
                    <h1 class="text-white text-base font-bold leading-tight">Lapas Kelas IIA Magelang</h1>
                    <p class="text-white/60 text-xs mt-0.5">Sistem Informasi Persuratan</p>
                </div>
            </div>
        </div>

        <!-- Body card -->
        <div class="p-7">

            <!-- Garis dekoratif -->
            <div class="flex items-center gap-2 mb-6">
                <div class="h-0.5 flex-1" style="background:linear-gradient(90deg,transparent,#406AAF)"></div>
                <span class="text-xs font-bold text-blue-700 tracking-widest uppercase">Masuk Sistem</span>
                <div class="h-0.5 flex-1" style="background:linear-gradient(90deg,#406AAF,transparent)"></div>
            </div>

            <!-- Alert error -->
            <?php if ($error): ?>
            <div class="mb-5 p-3.5 rounded-xl flex items-center gap-3"
                style="background:#fff3f3;border:1px solid #fecaca;">
                <svg class="w-4 h-4 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-red-700 text-sm font-medium"><?= htmlspecialchars($error) ?></p>
            </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="">

                <!-- Username -->
                <div class="mb-4">
                    <label class="block text-xs font-bold mb-1.5" style="color:#2d4f87">
                        NIP / Username
                    </label>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color:#406AAF"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <input type="text" name="username" class="inp"
                            placeholder="Masukkan username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            autocomplete="username" required>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-6">
                    <label class="block text-xs font-bold mb-1.5" style="color:#2d4f87">Password</label>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color:#406AAF"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <input type="password" id="pw" name="password" class="inp" style="padding-right:44px"
                            placeholder="Masukkan password"
                            autocomplete="current-password" required>
                        <button type="button" onclick="togglePw()"
                            class="absolute right-3 top-1/2 -translate-y-1/2"
                            style="color:#9ca3af;background:none;border:none;cursor:pointer;padding:0">
                            <svg id="eye" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">MASUK</button>
            </form>

            <!-- Info akun -->
            <div class="mt-5 p-3.5 rounded-xl" style="background:#f0f5ff;border:1px solid #c7d8f5">
                <p class="text-xs font-bold mb-2" style="color:#2d4f87">Akun Default:</p>
                <div class="text-xs space-y-0.5" style="color:#406AAF">
                    <div class="flex justify-between font-mono">
                        <span>admin</span><span style="color:#1e3560;font-weight:700">admin123</span>
                    </div>
                    <div class="flex justify-between font-mono">
                        <span>pegawai1</span><span style="color:#1e3560;font-weight:700">pegawai123</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="text-center mt-5">
        <p class="text-white/40 text-xs">© <?= date('Y') ?> SIPAS · Lapas Kelas IIA Magelang</p>
        <div class="flex justify-center mt-2">
            <div class="h-0.5 w-16" style="background:linear-gradient(90deg,transparent,#F7DD7D,transparent)"></div>
        </div>
    </div>
</div>

<script>
function togglePw() {
    const p = document.getElementById('pw');
    p.type = p.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
