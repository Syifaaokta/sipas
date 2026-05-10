# SIPAS — Sistem Informasi Persuratan Lapas Kelas IIA Magelang
## Panduan Instalasi di XAMPP

---

## 📁 Struktur Folder

```
sipas/
├── index.php              ← Redirect otomatis
├── login.php              ← Halaman login
├── dashboard.php          ← Dashboard statistik
├── surat.php              ← CRUD surat (Tambah/Edit/Detail/List)
├── users.php              ← Manajemen pengguna (khusus admin)
├── logout.php             ← Proses logout
├── koneksi.php            ← Koneksi DB + fungsi global + anti-duplikasi
├── database.sql           ← Script buat database & tabel
├── includes/
│   └── sidebar.php        ← Komponen sidebar & topbar
└── assets/
    └── uploads/           ← Folder upload dokumen surat
```

---

## 🚀 Cara Menjalankan di XAMPP

### Langkah 1 — Persiapan XAMPP
1. Buka **XAMPP Control Panel**
2. Klik **Start** pada **Apache** dan **MySQL**
3. Pastikan keduanya berstatus hijau (Running)

### Langkah 2 — Salin File Project
1. Copy seluruh folder `sipas/` ke:
   ```
   C:\xampp\htdocs\sipas\
   ```
2. Pastikan struktur folder di atas sudah lengkap

### Langkah 3 — Buat Database
1. Buka browser → akses `http://localhost/phpmyadmin`
2. Klik menu **SQL** (di tab atas)
3. Copy isi file `database.sql` dan paste ke kotak SQL
4. Klik tombol **Go / Jalankan**
5. Pastikan database `sipas_lapas` dan 3 tabel berhasil dibuat:
   - `users`
   - `surat`
   - `surat_counter`

### Langkah 4 — Sesuaikan Konfigurasi (jika perlu)
Buka file `koneksi.php`, sesuaikan baris berikut jika XAMPP Anda berbeda:
```php
define('DB_HOST', 'localhost');  // Default XAMPP
define('DB_NAME', 'sipas_lapas');
define('DB_USER', 'root');       // Default XAMPP
define('DB_PASS', '');           // Default XAMPP (kosong)
```

### Langkah 5 — Akses Aplikasi
Buka browser dan akses:
```
http://localhost/sipas/
```

---

## 🔑 Akun Default

| Role    | Username  | Password    |
|---------|-----------|-------------|
| Admin   | admin     | password    |
| Pegawai | pegawai1  | pegawai123  |
| Pegawai | pegawai2  | pegawai123  |

> ⚠️ **Ganti password setelah instalasi pertama!**
> Gunakan fitur Edit User di menu Manajemen User.

---

## 🔒 Cara Kerja Anti Tabrakan Nomor Surat

Ini adalah fitur utama SIPAS. Berikut alurnya:

```
User A input surat          User B input surat bersamaan
        ↓                               ↓
  BEGIN TRANSACTION           BEGIN TRANSACTION
        ↓                               ↓
  SELECT counter              SELECT counter
  FOR UPDATE ←── LOCK ──────► [MENUNGGU di sini]
        ↓
  counter = 5 → 6
  UPDATE counter = 6
        ↓
  COMMIT (LOCK dilepas)
                                         ↓
                               SELECT counter → 6 → 7
                               UPDATE counter = 7
                               COMMIT
```

**Hasilnya:**
- User A mendapat nomor: `006/UND/LAPAS MAGELANG/IV/2026`
- User B mendapat nomor: `007/UND/LAPAS MAGELANG/IV/2026`
- ✅ Tidak ada tabrakan, tidak ada duplikasi

---

## 📋 Format Nomor Surat

```
[NomorUrut]/[KodeSurat]/LAPAS MAGELANG/[BulanRomawi]/[Tahun]

Contoh:
001/UND/LAPAS MAGELANG/IV/2026
002/SK/LAPAS MAGELANG/IV/2026
001/ST/LAPAS MAGELANG/V/2026   ← Reset tiap bulan per kode
```

**Kode Surat:**
- `UND` — Undangan
- `SK`  — Surat Keputusan
- `ST`  — Surat Tugas
- `INT` — Internal

---

## 🛠️ Fitur Aplikasi

### Semua User (Admin & Pegawai)
- ✅ Login / Logout
- ✅ Dashboard statistik (total surat, masuk, keluar, diproses)
- ✅ Tambah surat baru (nomor otomatis)
- ✅ Edit surat
- ✅ Lihat detail surat
- ✅ Cari & filter surat (kata kunci, jenis, status)
- ✅ Upload dokumen surat (PDF/DOC/DOCX)
- ✅ Download / preview dokumen

### Khusus Admin
- ✅ Hapus surat
- ✅ Manajemen user (tambah, edit, hapus)
- ✅ Ubah role user

---

## ❓ Troubleshooting

**"Koneksi Database Gagal"**
→ Pastikan MySQL berjalan di XAMPP dan database sudah dibuat

**"Upload gagal"**
→ Pastikan folder `assets/uploads/` ada dan memiliki izin write

**"Halaman tidak ditemukan"**
→ Pastikan folder project bernama `sipas` di dalam `htdocs`

**Lupa password admin**
→ Buka phpMyAdmin → tabel users → edit → ganti password dengan hash baru:
→ Jalankan di terminal PHP: `echo password_hash('passwordbaru', PASSWORD_DEFAULT);`

---

© 2026 SIPAS — Lapas Kelas IIA Magelang
