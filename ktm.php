<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// ==========================================
// KONEKSI DATABASE
// ==========================================
$host = 'localhost';
$user = 'root'; // Sesuaikan jika menggunakan user lain
$pass = '';     // Sesuaikan jika ada password
$db   = 'db_validasi_usm';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$admin_id_session = $_SESSION['admin_id'] ?? 1;

// Ambil Data Profil Admin
$sql_admin = "SELECT nama, foto FROM admin WHERE id=$admin_id_session";
$result_admin = $conn->query($sql_admin);
$admin_data = $result_admin ? $result_admin->fetch_assoc() : null;
$nama_admin = $admin_data ? htmlspecialchars($admin_data['nama']) : 'Admin';
$inisial_admin = strtoupper(substr($nama_admin, 0, 1));

// Ambil Data Mahasiswa yang Valid
$search_keyword = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sql_ktm = "SELECT * FROM mahasiswa WHERE status_validasi = 'Valid'";

if (!empty($search_keyword)) {
    $sql_ktm .= " AND (nim LIKE '%$search_keyword%' OR nama_lengkap LIKE '%$search_keyword%')";
}
$sql_ktm .= " ORDER BY nim ASC";
$result_ktm = $conn->query($sql_ktm);

// Cari layout KTM yang sudah di-upload Admin
$layout_files = glob("uploads/layout_ktm.*");
$bg_image_css = "background-color: #f1f5f9;"; // Latar belakang abu-abu terang jika belum ada layout yang diunggah
$ktm_width = "265px";
$ktm_aspect_ratio = "1 / 1.586";

if (!empty($layout_files)) {
    $layout_url = $layout_files[0] . '?v=' . filemtime($layout_files[0]);
    $bg_image_css = "background-image: url('$layout_url');";

    // Ambil resolusi dan dimensi asli gambar layout
    $img_info = @getimagesize($layout_files[0]);
    if ($img_info) {
        $ktm_width = $img_info[0] . "px"; // Atur lebar maksimal mengikuti piksel gambar
        $ktm_aspect_ratio = $img_info[0] . " / " . $img_info[1]; // Rasio proporsional dinamis
    }
}

// ==========================================
// PENGATURAN POSISI ELEMEN KTM (SESUAIKAN DENGAN LAYOUT)
// Ubah angka di bawah ini (dalam px) agar pas dengan ruang kosong desain Anda
// ==========================================
$pos_foto_kiri  = "20px";
$pos_foto_bawah = "120px";
$foto_lebar    = "84px";
$foto_tinggi   = "112px";

$pos_teks_kiri = "20px";
$pos_teks_bawah = "240px";
$teks_lebar    = "225px";

$pos_qr_kanan  = "20px";
$pos_qr_bawah  = "120px";
$qr_ukuran     = "84px";

$pos_ttd_kanan = "20px";
$pos_ttd_bawah = "15px";
$ttd_lebar     = "65px";
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Tanda Mahasiswa - Portal USM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {

            /* Memaksa browser mencetak gambar background (Layout KTM) */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background-color: white;
            }

            header,
            aside,
            .no-print {
                display: none !important;
            }

            main {
                margin: 0;
                padding: 0;
                overflow: visible !important;
            }

            .print-container {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 1rem !important;
            }

            .ktm-card {
                break-inside: avoid;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                margin-bottom: 1rem;
            }

            .hidden-print {
                display: none !important;
            }
        }

        /* Ukuran presisi KTM (Kira-kira seukuran kartu ID standar / lanskap) */
        .ktm-card {
            width: 100%;
            max-width: <?= $ktm_width ?>;
            aspect-ratio: <?= $ktm_aspect_ratio ?>;
            <?= $bg_image_css ?>background-size: 100% 100%;
            /* Memaksa background tampil penuh menyentuh seluruh sudut */
            background-position: center;
            background-repeat: no-repeat;
        }
    </style>
</head>

<body class="bg-gray-100 flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Wrapper -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">

        <!-- Header Menu -->
        <header class="bg-white shadow-sm border-b z-10 no-print">
            <div class="px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button id="mobileMenuBtn" class="md:hidden text-gray-600 hover:text-blue-600 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Kartu Tanda Mahasiswa (KTM)</h2>
                        <p class="text-sm text-gray-500 hidden sm:block">Program Studi S1 Sistem Informasi - USM</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div id="realtimeClock" class="text-sm text-gray-500 font-medium mr-4 hidden md:block"></div>
                    <div class="relative">
                        <button id="profileDropdownBtn" onclick="document.getElementById('profileDropdown').classList.toggle('hidden')" class="flex items-center gap-3 focus:outline-none hover:opacity-80 transition">
                            <span class="text-sm font-medium text-gray-600"><?= $nama_admin ?></span>
                            <?php if (!empty($admin_data['foto'])): ?>
                                <img src="uploads/<?= htmlspecialchars($admin_data['foto']) ?>" alt="Profil" class="w-8 h-8 rounded-full object-cover border border-blue-200">
                            <?php else: ?>
                                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">
                                    <?= $inisial_admin ?>
                                </div>
                            <?php endif; ?>
                            <svg class="w-4 h-4 text-gray-500 hidden md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div id="profileDropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg border border-gray-100 hidden z-50">
                            <a href="pengaturan.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">Pengaturan Akun</a>
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100 transition border-t border-gray-100">Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 overflow-y-auto p-6 bg-gray-100">

            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6 no-print gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">Cetak Kartu Tanda Mahasiswa</h3>
                    <p class="text-sm text-gray-600">Hanya menampilkan mahasiswa yang status datanya telah divalidasi (Valid).</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
                    <form method="GET" action="" class="flex gap-2 w-full sm:w-auto">
                        <input type="text" name="search" placeholder="Cari NIM atau Nama..." value="<?= htmlspecialchars($search_keyword) ?>" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500 outline-none w-full sm:w-56">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition text-sm">Cari</button>
                        <?php if (!empty($search_keyword)): ?>
                            <a href="ktm.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-3 py-2 rounded-md transition text-sm flex items-center">Reset</a>
                        <?php endif; ?>
                    </form>

                    <?php if ($result_ktm && $result_ktm->num_rows > 0): ?>
                        <div class="flex items-center gap-2 sm:border-l sm:border-gray-300 sm:pl-3 mt-3 sm:mt-0">
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer font-medium mr-1 select-none">
                                <input type="checkbox" id="selectAllKtm" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer">
                                Pilih Semua
                            </label>
                            <button onclick="cetakTerpilih()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-md transition text-sm flex items-center justify-center gap-1 shadow-sm whitespace-nowrap" title="Cetak mahasiswa yang dicentang">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                                Cetak Terpilih
                            </button>
                            <button onclick="cetakSemua()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-md transition text-sm flex items-center justify-center gap-1 shadow-sm whitespace-nowrap" title="Cetak seluruh hasil pencarian">
                                Cetak Semua
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($result_ktm && $result_ktm->num_rows > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 print-container pb-10">
                    <?php while ($row = $result_ktm->fetch_assoc()): ?>
                        <!-- Desain Kartu KTM -->
                        <div class="ktm-card bg-white rounded-xl shadow-md overflow-hidden flex flex-col relative mx-auto border border-gray-200">

                            <!-- UI Checkbox untuk Pilih Cetak -->
                            <div class="absolute top-2 left-2 z-50 no-print bg-white/90 p-1.5 rounded-md backdrop-blur-sm shadow-sm border border-gray-200">
                                <input type="checkbox" class="ktm-checkbox w-4 h-4 text-blue-600 rounded cursor-pointer border-gray-300">
                            </div>

                            <!-- Body Kartu (Layout Bebas Absolut) -->
                            <div class="w-full h-full relative z-10 text-left">

                                <!-- PANDUAN POSISI PAS FOTO -->
                                <div class="absolute bg-gray-200 rounded border-2 border-gray-400/50 overflow-hidden"
                                    style="left: <?= $pos_foto_kiri ?>; bottom: <?= $pos_foto_bawah ?>; width: <?= $foto_lebar ?>; height: <?= $foto_tinggi ?>;">
                                    <?php if (!empty($row['dokumen_pendukung'])): ?>
                                        <img src="uploads/dokumen/<?= htmlspecialchars($row['dokumen_pendukung']) ?>" alt="Foto" class="w-full h-full object-cover object-center bg-white">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                                            <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- PANDUAN POSISI TEKS DETAIL MAHASISWA -->
                                <div class="absolute" style="left: <?= $pos_teks_kiri ?>; bottom: <?= $pos_teks_bawah ?>; width: <?= $teks_lebar ?>;">
                                    <div class="mb-2 text-left">
                                        <h5 class="text-base font-bold text-black leading-tight uppercase drop-shadow-sm"><?= htmlspecialchars($row['nama_lengkap']) ?></h5>
                                        <p class="text-sm font-bold text-black drop-shadow-sm"><?= htmlspecialchars($row['nim']) ?></p>
                                        <p class="text-xs font-bold text-black drop-shadow-sm mt-1"><?= htmlspecialchars($row['program_studi']) ?></p>
                                    </div>
                                </div>

                                <!-- PANDUAN POSISI QR CODE -->
                                <div class="absolute" style="right: <?= $pos_qr_kanan ?>; bottom: <?= $pos_qr_bawah ?>; width: <?= $qr_ukuran ?>; height: <?= $qr_ukuran ?>;">
                                    <?php
                                    // Mengarahkan scan QR Code ke halaman cek status
                                    $qr_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/cek_status.php?nim=" . urlencode($row['nim']);
                                    ?>
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode($qr_url) ?>" alt="QR Code" class="w-full h-full object-cover border border-gray-300 p-0.5 bg-white rounded-sm shadow-sm" title="Scan untuk Cek Status">
                                </div>

                                <!-- PANDUAN POSISI TANDA TANGAN / STEMPEL -->
                                <div class="absolute" style="right: <?= $pos_ttd_kanan ?>; bottom: <?= $pos_ttd_bawah ?>; width: <?= $ttd_lebar ?>;">
                                    <?php
                                    $ttd_files = glob("uploads/signature.*");
                                    if (!empty($ttd_files)): ?>
                                        <img src="<?= $ttd_files[0] ?>?v=<?= filemtime($ttd_files[0]) ?>" alt="Tanda Tangan" class="w-full h-auto object-contain mix-blend-multiply drop-shadow-sm">
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                        <!-- End Desain Kartu KTM -->
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-lg shadow p-10 text-center border no-print">
                    <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
                    </svg>
                    <?php if (!empty($search_keyword)): ?>
                        <h3 class="text-lg font-medium text-gray-900 mb-1">Pencarian Tidak Ditemukan</h3>
                        <p class="text-gray-500 text-sm">Tidak ada mahasiswa dengan nama atau NIM "<strong><?= htmlspecialchars($search_keyword) ?></strong>" yang berstatus Valid.</p>
                    <?php else: ?>
                        <h3 class="text-lg font-medium text-gray-900 mb-1">Belum Ada Data Valid</h3>
                        <p class="text-gray-500 text-sm">Tidak ada Kartu Tanda Mahasiswa yang dapat dicetak saat ini karena belum ada mahasiswa dengan status "Valid".</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Fungsi Jam Real-time
        function updateClock() {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            const clockEl = document.getElementById('realtimeClock');
            if (clockEl) clockEl.textContent = now.toLocaleDateString('id-ID', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Logika Pilih Semua KTM
        const selectAllKtm = document.getElementById('selectAllKtm');
        if (selectAllKtm) {
            selectAllKtm.addEventListener('change', function(e) {
                document.querySelectorAll('.ktm-checkbox').forEach(cb => {
                    cb.checked = e.target.checked;
                });
            });
        }

        // Logika Cetak KTM Terpilih
        function cetakTerpilih() {
            const checkboxes = document.querySelectorAll('.ktm-checkbox');
            let hasSelection = false;

            checkboxes.forEach(cb => {
                const card = cb.closest('.ktm-card');
                if (!cb.checked) {
                    card.classList.add('hidden-print');
                } else {
                    card.classList.remove('hidden-print');
                    hasSelection = true;
                }
            });

            if (!hasSelection) {
                alert('Pilih minimal satu mahasiswa untuk dicetak!');
                checkboxes.forEach(cb => cb.closest('.ktm-card').classList.remove('hidden-print'));
                return;
            }

            window.print();

            // Kembalikan visibilitas semua kartu setelah mencetak
            window.addEventListener('afterprint', () => {
                checkboxes.forEach(cb => cb.closest('.ktm-card').classList.remove('hidden-print'));
            }, {
                once: true
            });
        }

        // Logika Cetak Semua KTM
        function cetakSemua() {
            document.querySelectorAll('.ktm-card').forEach(card => {
                card.classList.remove('hidden-print');
            });
            window.print();
        }

        // Menutup dropdown profil jika klik di luar area
        window.addEventListener('click', function(e) {
            const profileBtn = document.getElementById('profileDropdownBtn');
            if (profileBtn && !profileBtn.contains(e.target)) {
                var dropdown = document.getElementById('profileDropdown');
                if (dropdown && !dropdown.classList.contains('hidden')) {
                    dropdown.classList.add('hidden');
                }
            }
        });
    </script>
</body>

</html>