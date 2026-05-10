<?php
// includes/sidebar.php — Sidebar & Topbar dengan warna #406AAF + #F7DD7D
$currentPage = basename($_SERVER['PHP_SELF']);
$isActive = fn($page) => $currentPage === $page
    ? 'bg-white/15 text-white font-semibold'
    : 'text-white/70 hover:bg-white/10 hover:text-white';
$isActiveTambah = ($currentPage === 'surat.php' && ($_GET['action'] ?? '') === 'tambah')
    ? 'bg-white/15 text-white font-semibold'
    : 'text-white/70 hover:bg-white/10 hover:text-white';
?>
<style>
:root { --biru:#406AAF; --biru-tua:#2d4f87; --biru-gelap:#1e3560; --kuning:#F7DD7D; }
#sidebar {
    background: linear-gradient(180deg, #1e3560 0%, #2d4f87 60%, #406AAF 100%);
    border-right: none;
    box-shadow: 4px 0 24px rgba(30,53,96,0.3);
}
.sidebar-logo-line {
    height: 2px;
    background: linear-gradient(90deg, transparent, #F7DD7D, transparent);
    margin: 0 16px;
}
#topbar {
    background: #fff;
    border-bottom: 2px solid #406AAF;
    box-shadow: 0 2px 12px rgba(64,106,175,0.1);
}
.topbar-stripe {
    position: absolute; bottom: 0; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, #406AAF, #F7DD7D, #406AAF);
}
@media (min-width: 1024px) { .main-content { margin-left: 256px; } }
</style>

<!-- SIDEBAR -->
<aside id="sidebar"
    class="fixed top-0 left-0 h-full w-64 z-50 flex flex-col"
    style="transform:translateX(-100%);transition:transform .3s ease">

    <!-- Logo area -->
    <div class="px-5 pt-6 pb-4">
        <div class="flex items-center gap-3">
            <!-- Logo SVG -->
            <div class="flex-shrink-0 w-11 h-11 rounded-xl flex items-center justify-center"
                style="background:rgba(247,221,125,0.15);border:1px solid rgba(247,221,125,0.3)">
                <svg width="28" height="28" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
                    <path d="M32 6 L50 15 L50 42 Q50 54 32 60 Q14 54 14 42 L14 15 Z"
                          fill="none" stroke="#F7DD7D" stroke-width="2" stroke-linejoin="round"/>
                    <rect x="26" y="38" width="12" height="16" rx="6" fill="#F7DD7D" opacity="0.9"/>
                    <rect x="16" y="22" width="8" height="20" rx="1" fill="none" stroke="#F7DD7D" stroke-width="1.5"/>
                    <rect x="17.5" y="19" width="5" height="5" rx="1" fill="#F7DD7D" opacity="0.7"/>
                    <rect x="40" y="22" width="8" height="20" rx="1" fill="none" stroke="#F7DD7D" stroke-width="1.5"/>
                    <rect x="41.5" y="19" width="5" height="5" rx="1" fill="#F7DD7D" opacity="0.7"/>
                    <polygon points="32,9 33.5,13.5 38,13.5 34.5,16 35.5,20.5 32,18 28.5,20.5 29.5,16 26,13.5 30.5,13.5"
                             fill="#F7DD7D"/>
                    <rect x="28.5" y="27" width="7" height="7" rx="1.5" fill="#F7DD7D" opacity="0.55"/>
                </svg>
            </div>
            <div>
                <div class="text-white font-bold text-base leading-tight">SIPAS</div>
                <div class="leading-tight" style="color:#F7DD7D;font-size:9px;font-weight:600;letter-spacing:.5px;text-transform:uppercase">
                    Lapas Kls IIA Magelang
                </div>
            </div>
        </div>
        <div class="sidebar-logo-line mt-4"></div>
    </div>

    <!-- Info user -->
    <div class="px-4 pb-3">
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl"
            style="background:rgba(247,221,125,0.1);border:1px solid rgba(247,221,125,0.2)">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                style="background:#F7DD7D;color:#1e3560">
                <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="min-w-0">
                <div class="text-white text-xs font-semibold truncate">
                    <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? '') ?>
                </div>
                <div class="text-xs capitalize" style="color:#F7DD7D;opacity:.8">
                    <?= htmlspecialchars($_SESSION['role'] ?? '') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu -->
    <nav class="flex-1 px-3 py-2 space-y-0.5 overflow-y-auto">
        <p class="px-3 mb-2 text-xs font-bold tracking-widest uppercase" style="color:rgba(247,221,125,0.6)">Menu</p>

        <a href="dashboard.php"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all <?= $isActive('dashboard.php') ?>">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Dashboard
        </a>

        <a href="surat.php"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all <?= $isActive('surat.php') ?>">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
            Data Surat
        </a>

        <a href="surat.php?action=tambah"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all <?= $isActiveTambah ?>">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Surat
        </a>

        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <div class="sidebar-logo-line my-3"></div>
        <p class="px-3 mb-2 text-xs font-bold tracking-widest uppercase" style="color:rgba(247,221,125,0.6)">Admin</p>
        <a href="users.php"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all <?= $isActive('users.php') ?>">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            Manajemen User
        </a>

        <a href="kode_surat.php"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all <?= $isActive('kode_surat.php') ?>">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
            </svg>
            Kode Surat
            <span class="ml-auto text-xs font-bold px-1.5 py-0.5 rounded"
                style="background:rgba(247,221,125,.2);color:#F7DD7D;border:1px solid rgba(247,221,125,.3)">
                Baru
            </span>
        </a>
        <?php endif; ?>
    </nav>

    <!-- Logout -->
    <div class="p-4" style="border-top:1px solid rgba(255,255,255,0.1)">
        <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all"
            style="color:rgba(247,107,107,0.9);background:rgba(247,107,107,0.1)">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Keluar
        </a>
    </div>
</aside>

<!-- Overlay -->
<div id="overlay" onclick="closeSidebar()"
    class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden backdrop-blur-sm"></div>

<!-- TOPBAR -->
<header id="topbar" class="fixed top-0 left-0 right-0 h-14 z-30 flex items-center px-4 gap-4 relative">
    <div class="topbar-stripe"></div>

    <!-- Hamburger -->
    <button onclick="toggleSidebar()"
        class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors"
        style="color:#406AAF" onmouseover="this.style.background='#f0f5ff'" onmouseout="this.style.background='transparent'">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>

    <!-- Judul -->
    <div class="flex items-center gap-2">
        <svg width="20" height="20" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
            <path d="M32 6 L50 15 L50 42 Q50 54 32 60 Q14 54 14 42 L14 15 Z"
                  fill="none" stroke="#406AAF" stroke-width="2.5"/>
            <rect x="26" y="38" width="12" height="16" rx="6" fill="#406AAF" opacity="0.7"/>
            <polygon points="32,9 33.5,13.5 38,13.5 34.5,16 35.5,20.5 32,18 28.5,20.5 29.5,16 26,13.5 30.5,13.5"
                     fill="#F7DD7D"/>
        </svg>
        <div>
            <p class="text-xs font-bold leading-tight" style="color:#1e3560">SIPAS</p>
            <p class="hidden sm:block leading-tight" style="font-size:10px;color:#406AAF">
                Lapas Kelas IIA Magelang
            </p>
        </div>
    </div>

    <!-- Garis dekoratif tengah -->
    <div class="flex-1 hidden md:flex items-center justify-center">
        <div class="h-px w-32" style="background:linear-gradient(90deg,transparent,#406AAF33,transparent)"></div>
    </div>

    <!-- Clock -->
    <div class="hidden md:flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg"
        style="color:#406AAF;background:#f0f5ff;border:1px solid #c7d8f5">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span id="clock">--:--:--</span>
    </div>

    <!-- Avatar -->
    <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
            style="background:#406AAF;color:#F7DD7D">
            <?= strtoupper(substr($_SESSION['nama_lengkap'] ?? 'U', 0, 1)) ?>
        </div>
        <span class="text-xs font-semibold hidden md:block" style="color:#1e3560">
            <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? '') ?>
        </span>
    </div>
</header>

<script>
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');
let open = false;
function openSidebar()  { sidebar.style.transform='translateX(0)'; overlay.classList.remove('hidden'); open=true; }
function closeSidebar() { sidebar.style.transform='translateX(-100%)'; overlay.classList.add('hidden'); open=false; }
function toggleSidebar(){ open ? closeSidebar() : openSidebar(); }
function onResize() {
    if (window.innerWidth >= 1024) { openSidebar(); overlay.classList.add('hidden'); }
    else closeSidebar();
}
window.addEventListener('resize', onResize);
onResize();
setInterval(() => {
    document.getElementById('clock').textContent =
        new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
}, 1000);
</script>
