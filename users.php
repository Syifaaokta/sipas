<?php
// ============================================================
// users.php
// Halaman manajemen pengguna — hanya bisa diakses admin
// ============================================================

session_start();
require_once 'koneksi.php';
requireLogin();

// Hanya admin yang boleh akses halaman ini
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$msg    = '';
$msgType = 'success';

// ============================================================
// PROSES POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- TAMBAH USER ----
    if ($action === 'tambah') {
        try {
            $username    = trim($_POST['username'] ?? '');
            $password    = $_POST['password'] ?? '';
            $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
            $jabatan     = trim($_POST['jabatan'] ?? '');
            $role        = $_POST['role'] ?? 'pegawai';

            if (!$username || !$password || !$namaLengkap) {
                throw new Exception('Username, password, dan nama lengkap wajib diisi.');
            }
            if (strlen($password) < 6) {
                throw new Exception('Password minimal 6 karakter.');
            }

            // Cek username sudah ada
            $cek = $db->prepare("SELECT id FROM users WHERE username = ?");
            $cek->execute([$username]);
            if ($cek->fetch()) throw new Exception('Username sudah digunakan.');

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare(
                "INSERT INTO users (username, password, nama_lengkap, jabatan, role) VALUES (?,?,?,?,?)"
            )->execute([$username, $hash, $namaLengkap, $jabatan, $role]);

            $msg    = "✅ User <strong>{$username}</strong> berhasil ditambahkan.";
            $action = 'list';

        } catch (Exception $e) {
            $msg     = '❌ ' . $e->getMessage();
            $msgType = 'error';
        }
    }

    // ---- EDIT USER ----
    elseif ($action === 'edit' && $id > 0) {
        try {
            $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
            $jabatan     = trim($_POST['jabatan'] ?? '');
            $role        = $_POST['role'] ?? 'pegawai';
            $password    = $_POST['password'] ?? '';

            if (!$namaLengkap) throw new Exception('Nama lengkap wajib diisi.');

            if ($password) {
                if (strlen($password) < 6) throw new Exception('Password baru minimal 6 karakter.');
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $db->prepare("UPDATE users SET nama_lengkap=?, jabatan=?, role=?, password=? WHERE id=?")
                   ->execute([$namaLengkap, $jabatan, $role, $hash, $id]);
            } else {
                $db->prepare("UPDATE users SET nama_lengkap=?, jabatan=?, role=? WHERE id=?")
                   ->execute([$namaLengkap, $jabatan, $role, $id]);
            }

            $msg    = '✅ Data user berhasil diperbarui.';
            $action = 'list';

        } catch (Exception $e) {
            $msg     = '❌ ' . $e->getMessage();
            $msgType = 'error';
        }
    }

    // ---- HAPUS USER ----
    elseif ($action === 'hapus' && $id > 0) {
        if ($id === (int)$_SESSION['user_id']) {
            $msg     = '❌ Tidak bisa menghapus akun sendiri.';
            $msgType = 'error';
        } else {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            $msg    = '✅ User berhasil dihapus.';
            $action = 'list';
        }
    }
}

// Ambil data untuk edit
$userData = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $userData = $stmt->fetch();
    if (!$userData) { $msg = '❌ User tidak ditemukan.'; $action = 'list'; $msgType='error'; }
}

// Ambil semua user untuk list
$users = $db->query("SELECT * FROM users ORDER BY role, nama_lengkap")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User — SIPAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media (min-width: 1024px) { .main-content { margin-left: 256px; } }
        .input-field { width:100%; padding:.625rem 1rem; border:1px solid #e5e7eb; border-radius:.75rem; background:#f9fafb; font-size:.875rem; color:#111827; transition:all .2s; }
        .input-field:focus { outline:none; border-color:#1d4ed8; background:#fff; box-shadow:0 0 0 3px rgba(29,78,216,.1); }
        .btn-primary { background:linear-gradient(135deg,#1e3a8a,#2563eb); color:#fff; padding:.625rem 1.5rem; border-radius:.75rem; font-weight:600; font-size:.875rem; transition:all .2s; border:none; cursor:pointer; }
        .btn-primary:hover { background:linear-gradient(135deg,#1e40af,#3b82f6); transform:translateY(-1px); }
        .btn-secondary { background:#f3f4f6; color:#374151; padding:.625rem 1.5rem; border-radius:.75rem; font-weight:600; font-size:.875rem; transition:all .2s; border:none; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:.375rem; }
        .btn-secondary:hover { background:#e5e7eb; }
        .label { display:block; font-size:.8125rem; font-weight:600; color:#374151; margin-bottom:.375rem; }
        .form-group { margin-bottom:1.25rem; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php require_once 'includes/sidebar.php'; ?>

    <main class="main-content pt-16 min-h-screen">
        <div class="p-6 max-w-5xl mx-auto">

            <?php if ($msg): ?>
            <div class="mb-6 p-4 rounded-xl border flex items-center gap-3
                <?= $msgType==='error'?'bg-red-50 border-red-200 text-red-700':'bg-emerald-50 border-emerald-200 text-emerald-700' ?>">
                <p class="text-sm font-medium"><?= $msg ?></p>
            </div>
            <?php endif; ?>

            <?php if ($action === 'tambah' || ($action === 'edit' && $userData)): ?>
            <!-- ======= FORM TAMBAH / EDIT USER ======= -->
            <div class="mb-6 flex items-center gap-4">
                <a href="users.php" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Kembali
                </a>
                <h2 class="text-xl font-bold text-gray-900">
                    <?= $action==='tambah' ? 'Tambah User Baru' : 'Edit User: ' . sanitize($userData['username']) ?>
                </h2>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-lg">
                <form method="POST" action="users.php?action=<?= $action ?><?= $id?'&id='.$id:'' ?>">

                    <?php if ($action==='tambah'): ?>
                    <div class="form-group">
                        <label class="label">Username <span class="text-red-500">*</span></label>
                        <input type="text" name="username" class="input-field" placeholder="username" required>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="label">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_lengkap" class="input-field"
                            value="<?= sanitize($userData['nama_lengkap'] ?? '') ?>" placeholder="Nama lengkap" required>
                    </div>

                    <div class="form-group">
                        <label class="label">Jabatan</label>
                        <input type="text" name="jabatan" class="input-field"
                            value="<?= sanitize($userData['jabatan'] ?? '') ?>" placeholder="Jabatan / bagian">
                    </div>

                    <div class="form-group">
                        <label class="label">Role</label>
                        <select name="role" class="input-field">
                            <option value="pegawai" <?= ($userData['role']??'pegawai')==='pegawai'?'selected':''?>>Pegawai</option>
                            <option value="admin"   <?= ($userData['role']??'')==='admin'?'selected':''?>>Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="label">
                            Password <?= $action==='edit'?'<span class="text-gray-400 font-normal">(kosongkan jika tidak ingin ubah)</span>':'<span class="text-red-500">*</span>' ?>
                        </label>
                        <input type="password" name="password" class="input-field"
                            placeholder="<?= $action==='edit'?'Isi untuk ganti password':'Minimal 6 karakter' ?>"
                            <?= $action==='tambah'?'required':'' ?>>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="btn-primary">Simpan</button>
                        <a href="users.php" class="btn-secondary">Batal</a>
                    </div>
                </form>
            </div>

            <?php else: ?>
            <!-- ======= LIST USER ======= -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Manajemen User</h2>
                    <p class="text-sm text-gray-500 mt-0.5"><?= count($users) ?> pengguna terdaftar</p>
                </div>
                <a href="users.php?action=tambah" class="btn-primary flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah User
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100">
                            <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase">#</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Nama</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Username</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Jabatan</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Role</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Dibuat</th>
                            <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($users as $i => $u): ?>
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-6 py-4 text-gray-400 text-xs"><?= $i+1 ?></td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 bg-blue-700 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                        <?= strtoupper(substr($u['nama_lengkap'], 0, 1)) ?>
                                    </div>
                                    <span class="font-medium text-gray-900"><?= sanitize($u['nama_lengkap']) ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-4 font-mono text-sm text-gray-600"><?= sanitize($u['username']) ?></td>
                            <td class="px-4 py-4 text-gray-600"><?= sanitize($u['jabatan'] ?? '-') ?></td>
                            <td class="px-4 py-4">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                    <?= $u['role']==='admin'?'bg-purple-100 text-purple-700':'bg-gray-100 text-gray-600' ?>">
                                    <?= ucfirst($u['role']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-gray-400 text-xs">
                                <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="users.php?action=edit&id=<?= $u['id'] ?>"
                                        class="w-7 h-7 flex items-center justify-center bg-amber-50 text-amber-600 rounded-lg hover:bg-amber-100 transition-colors"
                                        title="Edit">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>
                                    <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                    <form method="POST" action="users.php?action=hapus&id=<?= $u['id'] ?>"
                                        onsubmit="return confirm('Hapus user <?= addslashes(sanitize($u['username'])) ?>?')">
                                        <button type="submit"
                                            class="w-7 h-7 flex items-center justify-center bg-red-50 text-red-500 rounded-lg hover:bg-red-100 transition-colors"
                                            title="Hapus">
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
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

        </div>
    </main>
</body>
</html>
