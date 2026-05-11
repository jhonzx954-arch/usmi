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

// ==========================================
// FUNGSI PENCATATAN LOG AKTIVITAS
// ==========================================
function catatLog($conn, $admin_id, $aktivitas, $keterangan)
{
    $aktivitas = $conn->real_escape_string($aktivitas);
    $keterangan = $conn->real_escape_string($keterangan);
    $conn->query("INSERT INTO activity_logs (admin_id, aktivitas, keterangan) VALUES ('$admin_id', '$aktivitas', '$keterangan')");
}

// ==========================================
// FUNGSI KIRIM NOTIFIKASI
// ==========================================
function kirimNotifikasi($email, $no_hp, $nama, $status, $catatan)
{
    $pesan = "Halo $nama,\n\nStatus validasi data akademik Anda saat ini adalah: *$status*.\n";
    if (!empty($catatan)) {
        $pesan .= "Catatan Admin: $catatan\n";
    }
    $pesan .= "\nSilakan cek portal pengecekan mandiri untuk informasi lebih lanjut.\nTerima kasih.";

    // 1. Notifikasi via Email
    if (!empty($email)) {
        $subject = "Pemberitahuan Status Validasi S1 Sistem Informasi USM";
        $headers = "From: no-reply@usm.ac.id\r\n";
        // Uncomment baris di bawah ini jika server SMTP di sistem Anda sudah dikonfigurasi
        // mail($email, $subject, $pesan, $headers);
    }

    // 2. Notifikasi via WhatsApp
    if (!empty($no_hp)) {
        // Integrasi dengan API WhatsApp Gateway seperti Fonnte, Wablas, dll.
        // Contoh implementasi API call:
        // $api_url = "https://api.whatsapp-gateway.com/send?phone=$no_hp&text=" . urlencode($pesan);
        // file_get_contents($api_url);
    }
}

// ==========================================
// LOGIKA PEMROSESAN (POST REQUEST)
// ==========================================
$admin_id_session = $_SESSION['admin_id'] ?? 1;

// Ambil Data Profil Admin
$sql_admin = "SELECT nama, foto FROM admin WHERE id=$admin_id_session";
$result_admin = $conn->query($sql_admin);
$admin_data = $result_admin ? $result_admin->fetch_assoc() : null;
$nama_admin = $admin_data ? htmlspecialchars($admin_data['nama']) : 'Admin';
$inisial_admin = strtoupper(substr($nama_admin, 0, 1));

// Ambil Statistik untuk Dashboard
$stat_total = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa")->fetch_assoc()['count'];
$stat_valid = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa WHERE status_validasi='Valid'")->fetch_assoc()['count'];
$stat_invalid = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa WHERE status_validasi='Tidak Valid'")->fetch_assoc()['count'];
$stat_belum = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa WHERE status_validasi='Belum Divalidasi'")->fetch_assoc()['count'];

// Ambil Statistik Jenis Kelamin
$stat_jk_l = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa WHERE jenis_kelamin='Laki-laki'")->fetch_assoc()['count'];
$stat_jk_p = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa WHERE jenis_kelamin='Perempuan'")->fetch_assoc()['count'];
$stat_jk_null = $conn->query("SELECT COUNT(*) AS count FROM mahasiswa WHERE jenis_kelamin IS NULL OR jenis_kelamin=''")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Validasi Data S1 Sistem Informasi USM</title>
    <!-- Menggunakan Tailwind CSS via CDN untuk styling yang cepat dan rapi -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Menggunakan Chart.js untuk grafik -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gray-100 flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Wrapper -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">

        <!-- Header Menu -->
        <header class="bg-white shadow-sm border-b z-10">
            <div class="px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button id="mobileMenuBtn" class="md:hidden text-gray-600 hover:text-blue-600 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Dashboard</h2>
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
            <div class="max-w-4xl mx-auto">

                <!-- Dashboard Statistik Interaktif -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Total Data</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?= $stat_total ?></h3>
                            </div>
                            <div class="p-3 bg-blue-100 rounded-full text-blue-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg></div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Telah Divalidasi</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?= $stat_valid ?></h3>
                            </div>
                            <div class="p-3 bg-green-100 rounded-full text-green-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg></div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Tidak Valid</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?= $stat_invalid ?></h3>
                            </div>
                            <div class="p-3 bg-red-100 rounded-full text-red-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg></div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500 mb-1">Belum Diproses</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?= $stat_belum ?></h3>
                            </div>
                            <div class="p-3 bg-yellow-100 rounded-full text-yellow-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg></div>
                        </div>
                    </div>
                </div>

                <!-- Area Grafik -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Grafik Jenis Kelamin -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h3 class="text-lg font-semibold text-gray-700 mb-4 border-b pb-2 flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            Statistik Jenis Kelamin
                        </h3>
                        <div class="relative h-64 w-full flex justify-center items-center">
                            <?php if ($stat_total > 0): ?>
                                <canvas id="jkChart"></canvas>
                            <?php else: ?>
                                <p class="text-gray-400 text-sm italic">Belum ada data mahasiswa.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- jQuery & DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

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
            document.getElementById('realtimeClock').textContent = now.toLocaleDateString('id-ID', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Menutup dropdown profil jika klik di luar area
        window.addEventListener('click', function(e) {
            if (!document.getElementById('profileDropdownBtn').contains(e.target)) {
                var dropdown = document.getElementById('profileDropdown');
                if (dropdown && !dropdown.classList.contains('hidden')) {
                    dropdown.classList.add('hidden');
                }
            }
        });

        // Inisialisasi Grafik Jenis Kelamin
        <?php if ($stat_total > 0): ?>
            const ctxJk = document.getElementById('jkChart').getContext('2d');
            new Chart(ctxJk, {
                type: 'doughnut',
                data: {
                    labels: ['Laki-laki', 'Perempuan', 'Belum Diisi'],
                    datasets: [{
                        data: [<?= (int)$stat_jk_l ?>, <?= (int)$stat_jk_p ?>, <?= (int)$stat_jk_null ?>],
                        backgroundColor: ['#3b82f6', '#ec4899', '#9ca3af'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        <?php endif; ?>
    </script>
</body>

</html>