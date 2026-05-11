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
        // mail($email, $subject, $pesan, $headers);
    }

    // 2. Notifikasi via WhatsApp
    if (!empty($no_hp)) {
        // Integrasi dengan API WhatsApp Gateway seperti Fonnte, Wablas, dll.
    }
}

// ==========================================
// LOGIKA PEMROSESAN (POST REQUEST)
// ==========================================
$message = '';
$search_result = null;
$admin_id_session = $_SESSION['admin_id'] ?? 1;

// Proses Validasi Data
if (isset($_POST['action']) && $_POST['action'] == 'validasi') {
    $id = $_POST['mahasiswa_id'];
    $status = $_POST['status_validasi'];
    $catatan = $conn->real_escape_string($_POST['catatan']);

    $sql_update = "UPDATE mahasiswa SET status_validasi = '$status', catatan_validasi = '$catatan' WHERE id = $id";
    if ($conn->query($sql_update) === TRUE) {
        $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Data berhasil divalidasi!</div>";
        catatLog($conn, $admin_id_session, 'Validasi Data', "Memvalidasi mahasiswa ID: $id menjadi status: $status");

        // Ambil data mahasiswa untuk mengirim notifikasi
        $result_mhs = $conn->query("SELECT nama_lengkap, email, no_hp FROM mahasiswa WHERE id = $id");
        if ($result_mhs && $result_mhs->num_rows > 0) {
            $mhs = $result_mhs->fetch_assoc();
            kirimNotifikasi($mhs['email'] ?? '', $mhs['no_hp'] ?? '', $mhs['nama_lengkap'], $status, $catatan);
        }
    } else {
        $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $conn->error . "</div>";
    }
} elseif (isset($_POST['action']) && $_POST['action'] == 'bulk_validate' && !empty($_POST['selected_ids'])) {
    $ids = array_map(function ($id) {
        return (int)$id;
    }, $_POST['selected_ids']);
    $id_list = implode(',', $ids);
    $status = $conn->real_escape_string($_POST['bulk_status']);
    if ($conn->query("UPDATE mahasiswa SET status_validasi = '$status' WHERE id IN ($id_list)")) {
        $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>" . count($ids) . " Data berhasil diubah statusnya menjadi '$status'!</div>";
        catatLog($conn, $admin_id_session, 'Validasi Massal', "Mengubah status " . count($ids) . " data menjadi $status");
    }
}

// Proses Pencarian Data
$search_keyword = $_GET['search_nim'] ?? $_POST['search_nim'] ?? '';
if (!empty(trim($search_keyword))) {
    $nim = $conn->real_escape_string(trim($search_keyword));
    $sql_search = "SELECT * FROM mahasiswa WHERE nim = '$nim' OR nama_lengkap LIKE '%$nim%' LIMIT 1";
    $result = $conn->query($sql_search);
    if ($result->num_rows > 0) {
        $search_result = $result->fetch_assoc();
    } else {
        $message = "<div class='p-4 mb-4 text-sm text-yellow-800 rounded-lg bg-yellow-50' role='alert'>Mahasiswa dengan NIM atau Nama <strong>" . htmlspecialchars($nim) . "</strong> tidak ditemukan.</div>";
    }
}

// Ambil Data Profil Admin
$sql_admin = "SELECT nama, foto FROM admin WHERE id=$admin_id_session";
$result_admin = $conn->query($sql_admin);
$admin_data = $result_admin ? $result_admin->fetch_assoc() : null;
$nama_admin = $admin_data ? htmlspecialchars($admin_data['nama']) : 'Admin';
$inisial_admin = strtoupper(substr($nama_admin, 0, 1));

// Ambil Semua Data Mahasiswa
$sql_all = "SELECT * FROM mahasiswa ORDER BY id DESC";
$result_all = $conn->query($sql_all);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Data S1 Sistem Informasi USM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <style>
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            padding: 0.25rem 0.5rem;
            outline: none;
        }

        .dataTables_wrapper .dataTables_length select:focus,
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.5);
        }

        .dt-buttons .dt-button {
            background-color: #3b82f6 !important;
            color: white !important;
            border: none !important;
            border-radius: 0.375rem !important;
            padding: 0.375rem 0.75rem !important;
            font-size: 0.875rem !important;
        }

        .dt-buttons .dt-button:hover {
            background-color: #2563eb !important;
        }
    </style>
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
                        <h2 class="text-xl font-bold text-gray-800">Validasi Akademik</h2>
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

                <?= $message ?>

                <?php if (!$search_result): ?>
                    <!-- Panel Pencarian -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                        <h2 class="text-lg font-semibold text-gray-700 mb-4">Cari Mahasiswa untuk Divalidasi</h2>
                        <form method="GET" action="" class="flex gap-4">
                            <input type="text" name="search_nim" placeholder="Masukkan NIM atau Nama Lengkap..." required
                                class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                value="<?= htmlspecialchars($search_keyword) ?>">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md transition duration-200">
                                Cari
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Panel Hasil Pencarian & Form Validasi -->
                <?php if ($search_result): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="bg-gray-50 border-b px-6 py-4 flex justify-between items-center">
                            <h2 class="text-lg font-semibold text-gray-700">Detail Mahasiswa</h2>
                            <a href="validasi_data.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 rounded-md text-sm font-medium transition flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                                Kembali
                            </a>
                        </div>

                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left text-gray-500">
                                    <tbody>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900 w-1/3">NIM</th>
                                            <td class="py-2">: <?= htmlspecialchars($search_result['nim']) ?></td>
                                        </tr>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900">Nama Lengkap</th>
                                            <td class="py-2">: <?= htmlspecialchars($search_result['nama_lengkap']) ?></td>
                                        </tr>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900">Jenis Kelamin</th>
                                            <td class="py-2">: <?= htmlspecialchars($search_result['jenis_kelamin'] ?? '-') ?></td>
                                        </tr>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900">Program Studi</th>
                                            <td class="py-2">: <?= htmlspecialchars($search_result['program_studi']) ?></td>
                                        </tr>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900">Fakultas</th>
                                            <td class="py-2">: <?= htmlspecialchars($search_result['fakultas']) ?></td>
                                        </tr>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900">Tahun Masuk</th>
                                            <td class="py-2">: <?= htmlspecialchars($search_result['tahun_masuk']) ?></td>
                                        </tr>
                                        <tr class="border-b">
                                            <th class="py-2 font-medium text-gray-900">Pas Foto</th>
                                            <td class="py-2">:
                                                <?php if (!empty($search_result['dokumen_pendukung'])): ?>
                                                    <a href="uploads/dokumen/<?= htmlspecialchars($search_result['dokumen_pendukung']) ?>" target="_blank" class="text-blue-600 hover:underline inline-block mt-1 font-medium">Lihat Foto Lengkap</a>
                                                <?php else: ?>
                                                    <span class="text-red-500 mt-1 inline-block">Belum Ada Foto</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th class="py-2 font-medium text-gray-900">Status Saat Ini</th>
                                            <td class="py-2">:
                                                <?php
                                                $badgeColor = 'bg-gray-100 text-gray-800';
                                                if ($search_result['status_validasi'] == 'Valid') $badgeColor = 'bg-green-100 text-green-800';
                                                if ($search_result['status_validasi'] == 'Tidak Valid') $badgeColor = 'bg-red-100 text-red-800';
                                                ?>
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $badgeColor ?>">
                                                    <?= htmlspecialchars($search_result['status_validasi']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Form Aksi Validasi -->
                            <div class="bg-gray-50 p-4 rounded-lg border">
                                <h3 class="text-md font-semibold mb-3 text-gray-700">Aksi Validasi</h3>
                                <form method="POST" action="validasi_data.php">
                                    <input type="hidden" name="action" value="validasi">
                                    <input type="hidden" name="mahasiswa_id" value="<?= $search_result['id'] ?>">
                                    <input type="hidden" name="search_nim" value="<?= htmlspecialchars($search_result['nim']) ?>">

                                    <div class="mb-3">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Keputusan</label>
                                        <select name="status_validasi" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                                            <option value="Valid" <?= $search_result['status_validasi'] == 'Valid' ? 'selected' : '' ?>>Valid</option>
                                            <option value="Tidak Valid" <?= $search_result['status_validasi'] == 'Tidak Valid' ? 'selected' : '' ?>>Tidak Valid</option>
                                            <option value="Belum Divalidasi" <?= $search_result['status_validasi'] == 'Belum Divalidasi' ? 'selected' : '' ?>>Belum Divalidasi</option>
                                        </select>
                                    </div>
                                    <div class="mb-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (Opsional)</label>
                                        <textarea name="catatan" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500"><?= htmlspecialchars($search_result['catatan_validasi'] ?? '') ?></textarea>
                                    </div>
                                    <div class="mt-4 flex gap-3">
                                        <a href="validasi_data.php" class="w-1/3 text-center bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-4 rounded-md transition duration-200">
                                            Kembali
                                        </a>
                                        <button type="submit" class="w-2/3 bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-md transition duration-200">
                                            Simpan Validasi
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$search_result): ?>
                    <!-- Tabel Semua Mahasiswa -->
                    <div class="bg-white rounded-lg shadow-md p-6 mt-8">
                        <div class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4">
                            <h2 class="text-lg font-semibold text-gray-700">Daftar Status Validasi Mahasiswa</h2>
                            <div class="flex items-center gap-2 flex-wrap">
                                <label class="text-sm text-gray-600 font-medium hidden sm:block">Filter:</label>
                                <select id="filterStatus" class="border border-gray-300 rounded-md px-3 py-2 text-sm outline-none focus:ring-blue-500 bg-gray-50">
                                    <option value="">Semua Status</option>
                                    <option value="Valid">Valid</option>
                                    <option value="Tidak Valid">Tidak Valid</option>
                                    <option value="Belum Divalidasi">Belum Divalidasi</option>
                                </select>
                                <select id="filterProdi" class="border border-gray-300 rounded-md px-3 py-2 text-sm outline-none focus:ring-blue-500 bg-gray-50">
                                    <option value="">Semua Prodi</option>
                                    <?php
                                    $q_prodi = $conn->query("SELECT DISTINCT program_studi FROM mahasiswa ORDER BY program_studi ASC");
                                    while ($rp = $q_prodi->fetch_assoc()) {
                                        echo "<option value='" . htmlspecialchars($rp['program_studi']) . "'>" . htmlspecialchars($rp['program_studi']) . "</option>";
                                    }
                                    ?>
                                </select>
                                <button type="button" id="btnResetFilter" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-md text-sm transition border border-gray-300">Reset</button>
                            </div>
                        </div>
                        <form id="bulkValidateForm" method="POST" action="">
                            <input type="hidden" name="action" value="bulk_validate">
                            <div id="bulkActions" class="mb-4 flex items-center gap-3 hidden bg-gray-50 p-3 rounded-md border">
                                <span class="text-sm text-gray-600 font-medium">Ubah status terpilih menjadi:</span>
                                <select name="bulk_status" class="border border-gray-300 rounded px-2 py-1 text-sm outline-none" required>
                                    <option value="Valid">Valid</option>
                                    <option value="Tidak Valid">Tidak Valid</option>
                                    <option value="Belum Divalidasi">Belum Divalidasi</option>
                                </select>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 text-sm rounded transition" onclick="return confirm('Terapkan validasi massal?');">Terapkan</button>
                            </div>
                            <div class="overflow-x-auto w-full">
                                <table id="tabelValidasi" class="display nowrap w-full text-left text-sm text-gray-700" style="width:100%">
                                    <thead class="bg-gray-50 text-gray-700">
                                        <tr>
                                            <th class="px-2 py-3 text-center"><input type="checkbox" id="selectAll"></th>
                                            <th class="px-4 py-3">No</th>
                                            <th class="px-4 py-3">NIM</th>
                                            <th class="px-4 py-3">Nama Lengkap</th>
                                            <th class="px-4 py-3">Program Studi</th>
                                            <th class="px-4 py-3">Status Validasi</th>
                                            <th class="px-4 py-3 text-center">Pas Foto</th>
                                            <th class="px-4 py-3 text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result_all && $result_all->num_rows > 0): ?>
                                            <?php $no = 1;
                                            while ($row = $result_all->fetch_assoc()): ?>
                                                <tr class="border-b hover:bg-gray-50">
                                                    <td class="px-2 py-3 text-center"><input type="checkbox" name="selected_ids[]" value="<?= $row['id'] ?>" class="chk-item"></td>
                                                    <td class="px-4 py-3"><?= $no++ ?></td>
                                                    <td class="px-4 py-3 font-medium text-gray-900"><?= htmlspecialchars($row['nim']) ?></td>
                                                    <td class="px-4 py-3"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                                    <td class="px-4 py-3"><?= htmlspecialchars($row['program_studi']) ?></td>
                                                    <td class="px-4 py-3">
                                                        <?php
                                                        $badgeColor = 'bg-gray-100 text-gray-800';
                                                        if ($row['status_validasi'] == 'Valid') $badgeColor = 'bg-green-100 text-green-800';
                                                        if ($row['status_validasi'] == 'Tidak Valid') $badgeColor = 'bg-red-100 text-red-800';
                                                        ?>
                                                        <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $badgeColor ?>"><?= htmlspecialchars($row['status_validasi']) ?></span>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <?php if (!empty($row['dokumen_pendukung'])): ?>
                                                            <a href="uploads/dokumen/<?= htmlspecialchars($row['dokumen_pendukung']) ?>" target="_blank" class="flex justify-center transition transform hover:scale-110">
                                                                <img src="uploads/dokumen/<?= htmlspecialchars($row['dokumen_pendukung']) ?>" alt="Foto" class="w-8 h-8 rounded-md object-cover border border-gray-300 shadow-sm">
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-gray-400 text-xs">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <a href="?search_nim=<?= htmlspecialchars($row['nim']) ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-xs transition inline-block">Cek & Validasi</a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

    <script>
        $(document).ready(function() {
            var table = $('#tabelValidasi').DataTable({
                responsive: true,
                dom: '<"flex flex-col md:flex-row justify-between mb-4 gap-4"Bf>rt<"flex flex-col md:flex-row justify-between mt-4"ip>',
                buttons: [{
                        extend: 'excelHtml5',
                        text: 'Export Excel',
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5]
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: 'Export PDF',
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5]
                        }
                    },
                    {
                        extend: 'print',
                        text: 'Cetak Laporan',
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5]
                        }
                    }
                ],
                columnDefs: [{
                    orderable: false,
                    targets: [0, 6, 7]
                }],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
                }
            });

            $('#filterStatus').on('change', function() {
                var val = $.fn.dataTable.util.escapeRegex(this.value);
                table.column(5).search(val ? '^' + val + '$' : '', true, false).draw();
            });

            $('#filterProdi').on('change', function() {
                var val = $.fn.dataTable.util.escapeRegex(this.value);
                table.column(4).search(val ? '^' + val + '$' : '', true, false).draw();
            });

            // Logika Hapus/Reset Filter
            $('#btnResetFilter').on('click', function() {
                $('#filterStatus').val('');
                $('#filterProdi').val('');
                table.search('').columns().search('').draw();
            });

            $('#selectAll').on('click', function() {
                var isChecked = $(this).prop('checked');
                $('.chk-item').prop('checked', isChecked);
                $('#bulkActions').toggleClass('hidden', $('.chk-item:checked').length === 0);
            });
            $('#tabelValidasi tbody').on('change', '.chk-item', function() {
                if (!$(this).prop('checked')) {
                    $('#selectAll').prop('checked', false);
                }
                $('#bulkActions').toggleClass('hidden', $('.chk-item:checked').length === 0);
            });
        });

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
    </script>
</body>

</html>