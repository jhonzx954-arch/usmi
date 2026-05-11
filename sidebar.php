<?php
$current_page = basename($_SERVER['PHP_SELF']);
$active_class = "bg-blue-800 text-white px-4 py-3 rounded-lg border-l-4 border-blue-400 font-medium overflow-hidden";
$inactive_class = "text-blue-200 hover:bg-blue-800 hover:text-white px-4 py-3 rounded-lg transition font-medium overflow-hidden";
?>
<!-- Overlay Sidebar untuk Mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 hidden md:hidden transition-opacity"></div>

<aside id="sidebar" class="fixed md:relative inset-y-0 left-0 transform -translate-x-full md:translate-x-0 z-40 w-64 bg-blue-900 text-white flex flex-col flex-shrink-0 shadow-lg transition-all duration-300">
    <div class="p-5 border-b border-blue-800 flex items-center gap-3 overflow-hidden">
        <?php
        $logo_sidebar = glob("uploads/logo_sistem.*");
        if (!empty($logo_sidebar)): ?>
            <img src="<?= $logo_sidebar[0] ?>?v=<?= filemtime($logo_sidebar[0]) ?>" alt="Logo" class="h-10 w-10 flex-shrink-0 object-contain">
        <?php endif; ?>
        <div class="sidebar-text whitespace-nowrap transition-opacity duration-300">
            <h1 class="text-xl font-bold tracking-wider">PORTAL USM</h1>
            <p class="text-[10px] text-blue-300 mt-0.5 uppercase tracking-wide">S1 Sistem Informasi</p>
        </div>
    </div>
    <nav class="flex-1 p-4 space-y-2 overflow-y-auto">
        <a href="index.php" title="Dashboard" class="flex items-center gap-3 <?= $current_page == 'index.php' ? $active_class : $inactive_class ?>">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Dashboard</span>
        </a>
        <a href="validasi_data.php" title="Validasi Data" class="flex items-center gap-3 <?= $current_page == 'validasi_data.php' ? $active_class : $inactive_class ?>">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Validasi Data</span>
        </a>
        <a href="data_mahasiswa.php" title="Data Mahasiswa" class="flex items-center gap-3 <?= $current_page == 'data_mahasiswa.php' ? $active_class : $inactive_class ?>">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Data Mahasiswa</span>
        </a>
        <a href="ktm.php" title="Kartu Tanda Mahasiswa" class="flex items-center gap-3 <?= $current_page == 'ktm.php' ? $active_class : $inactive_class ?>">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Kartu Mahasiswa</span>
        </a>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin'): ?>
            <a href="log_aktivitas.php" title="Log Aktivitas" class="flex items-center gap-3 <?= $current_page == 'log_aktivitas.php' ? $active_class : $inactive_class ?>">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Log Aktivitas</span>
            </a>
        <?php endif; ?>
        <a href="pengaturan.php" title="Pengaturan Admin" class="flex items-center gap-3 <?= $current_page == 'pengaturan.php' ? $active_class : $inactive_class ?>">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Pengaturan Admin</span>
        </a>
        <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?');" title="Keluar Sistem" class="flex items-center gap-3 text-red-300 hover:bg-red-700 hover:text-white px-4 py-3 rounded-lg transition font-medium overflow-hidden mt-4">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-opacity duration-300">Keluar Sistem</span>
        </a>
    </nav>
    <div class="p-4 border-t border-blue-800 hidden md:flex justify-center">
        <button id="toggleSidebar" class="text-blue-200 hover:text-white focus:outline-none p-2 bg-blue-800 rounded-full hover:bg-blue-700 transition" title="Kecilkan/Perlebar Sidebar">
            <svg id="toggleIcon" class="w-5 h-5 transform transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
            </svg>
        </button>
    </div>
</aside>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const sidebar = document.getElementById("sidebar");
        const sidebarOverlay = document.getElementById("sidebarOverlay");
        const toggleBtn = document.getElementById("toggleSidebar");
        const toggleIcon = document.getElementById("toggleIcon");
        const sidebarTexts = document.querySelectorAll(".sidebar-text");

        // Fitur Toggle Mobile Menu
        const mobileMenuBtn = document.getElementById("mobileMenuBtn");
        function toggleMobileMenu() {
            sidebar.classList.toggle("-translate-x-full");
            sidebarOverlay.classList.toggle("hidden");
        }
        if (mobileMenuBtn) mobileMenuBtn.addEventListener("click", toggleMobileMenu);
        if (sidebarOverlay) sidebarOverlay.addEventListener("click", toggleMobileMenu);

        function setSidebarState(collapsed) {
            if (window.innerWidth < 768) return; // Abaikan mode collapse pada layar HP
            if (collapsed) {
                sidebar.classList.remove("w-64");
                sidebar.classList.add("w-20");
                sidebarTexts.forEach(el => el.classList.add("hidden"));
                toggleIcon.classList.add("rotate-180");
            } else {
                sidebar.classList.remove("w-20");
                sidebar.classList.add("w-64");
                sidebarTexts.forEach(el => el.classList.remove("hidden"));
                toggleIcon.classList.remove("rotate-180");
            }
        }

        // Mempertahankan status collapse menggunakan localStorage
        const isCollapsed = localStorage.getItem("sidebarCollapsed") === "true";
        setSidebarState(isCollapsed);

        toggleBtn.addEventListener("click", () => {
            const willCollapse = !sidebar.classList.contains("w-20");
            setSidebarState(willCollapse);
            localStorage.setItem("sidebarCollapsed", willCollapse);
        });
    });
</script>