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
// AUTO-CREATE KOLOM PASSWORD JIKA BELUM ADA
// ==========================================
$cek_kolom = $conn->query("SHOW COLUMNS FROM mahasiswa LIKE 'password'");
if ($cek_kolom && $cek_kolom->num_rows == 0) {
    $conn->query("ALTER TABLE mahasiswa ADD COLUMN password VARCHAR(255) AFTER email");
}

// AUTO-CREATE KOLOM JENIS KELAMIN JIKA BELUM ADA
$cek_kolom_jk = $conn->query("SHOW COLUMNS FROM mahasiswa LIKE 'jenis_kelamin'");
if ($cek_kolom_jk && $cek_kolom_jk->num_rows == 0) {
    $conn->query("ALTER TABLE mahasiswa ADD COLUMN jenis_kelamin VARCHAR(20) AFTER nama_lengkap");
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
// PROSES TAMBAH, EDIT, HAPUS
// ==========================================
$message = '';
$show_toast = false;
$toast_msg = '';
$toast_type = 'success';
$admin_id_session = $_SESSION['admin_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'tambah') {
        $nim = $conn->real_escape_string($_POST['nim']);
        $nama = $conn->real_escape_string($_POST['nama_lengkap']);
        $jk = $conn->real_escape_string($_POST['jenis_kelamin']);
        $email = $conn->real_escape_string($_POST['email'] ?? '');
        $no_hp = $conn->real_escape_string($_POST['no_hp'] ?? '');
        $prodi = $conn->real_escape_string($_POST['program_studi']);
        $fakultas = $conn->real_escape_string($_POST['fakultas']);
        $tahun = $conn->real_escape_string($_POST['tahun_masuk']);

        $cek_nim = $conn->query("SELECT id FROM mahasiswa WHERE nim='$nim'");
        if ($cek_nim && $cek_nim->num_rows > 0) {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: NIM <strong>$nim</strong> sudah terdaftar! Silakan gunakan NIM lain.</div>";
        } else {
            $dokumen_val = "NULL";
            $upload_ok = true;
            if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
                if ($_FILES['dokumen']['size'] > 2097152) { // 2MB
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran pas foto melebihi batas 2MB!</div>";
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran pas foto melebihi batas 2MB!</div>";
                    $upload_ok = false;
                } else {
                    $target_dir = "uploads/dokumen/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $file_name = time() . '_' . basename($_FILES['dokumen']['name']);
                    if (move_uploaded_file($_FILES['dokumen']['tmp_name'], $target_dir . $file_name)) {
                        $dokumen_val = "'$file_name'";
                    }
                }
            }

            if ($upload_ok) {
                $password_default = password_hash($nim, PASSWORD_DEFAULT);
                $sql = "INSERT INTO mahasiswa (nim, nama_lengkap, jenis_kelamin, email, password, no_hp, program_studi, fakultas, tahun_masuk, status_validasi, dokumen_pendukung) VALUES ('$nim', '$nama', '$jk', '$email', '$password_default', '$no_hp', '$prodi', '$fakultas', '$tahun', 'Belum Divalidasi', $dokumen_val)";
                try {
                    if ($conn->query($sql) === TRUE) {
                        $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Data berhasil ditambahkan! Akun mahasiswa otomatis dibuat dengan password default NIM (<strong>$nim</strong>).</div>";
                        $show_toast = true;
                        $toast_msg = 'Data mahasiswa berhasil ditambahkan!';
                        $toast_type = 'success';
                        catatLog($conn, $admin_id_session, 'Tambah Data Mahasiswa', "Menambahkan NIM: $nim, Nama: $nama");
                    }
                } catch (mysqli_sql_exception $e) {
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $e->getMessage() . "</div>";
                }
            }
        }
    } elseif ($_POST['action'] == 'edit') {
        $id = $conn->real_escape_string($_POST['id']);
        $nim = $conn->real_escape_string($_POST['nim']);
        $nama = $conn->real_escape_string($_POST['nama_lengkap']);
        $jk = $conn->real_escape_string($_POST['jenis_kelamin']);
        $email = $conn->real_escape_string($_POST['email'] ?? '');
        $no_hp = $conn->real_escape_string($_POST['no_hp'] ?? '');
        $prodi = $conn->real_escape_string($_POST['program_studi']);
        $fakultas = $conn->real_escape_string($_POST['fakultas']);
        $tahun = $conn->real_escape_string($_POST['tahun_masuk']);

        $cek_nim = $conn->query("SELECT id FROM mahasiswa WHERE nim='$nim' AND id != '$id'");
        if ($cek_nim && $cek_nim->num_rows > 0) {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: NIM <strong>$nim</strong> sudah digunakan oleh mahasiswa lain!</div>";
        } else {
            $dokumen_query = "";
            $upload_ok = true;
            if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
                if ($_FILES['dokumen']['size'] > 2097152) { // 2MB
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran dokumen melebihi batas 2MB!</div>";
                    $upload_ok = false;
                } else {
                    $target_dir = "uploads/dokumen/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $file_name = time() . '_' . basename($_FILES['dokumen']['name']);
                    if (move_uploaded_file($_FILES['dokumen']['tmp_name'], $target_dir . $file_name)) {
                        $dokumen_query = ", dokumen_pendukung='$file_name'";
                    }
                }
            }

            if ($upload_ok) {
                $sql = "UPDATE mahasiswa SET nim='$nim', nama_lengkap='$nama', jenis_kelamin='$jk', email='$email', no_hp='$no_hp', program_studi='$prodi', fakultas='$fakultas', tahun_masuk='$tahun' $dokumen_query WHERE id='$id'";
                try {
                    if ($conn->query($sql) === TRUE) {
                        $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Data berhasil diperbarui!</div>";
                        $show_toast = true;
                        $toast_msg = 'Data mahasiswa berhasil diperbarui!';
                        $toast_type = 'success';
                        catatLog($conn, $admin_id_session, 'Edit Data Mahasiswa', "Mengubah data mahasiswa ber-ID: $id (NIM baru: $nim)");
                    }
                } catch (mysqli_sql_exception $e) {
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $e->getMessage() . "</div>";
                }
            }
        }
    } elseif ($_POST['action'] == 'hapus') {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Akses Ditolak: Hanya Super Admin yang memiliki hak istimewa untuk menghapus data!</div>";
        } else {
            $id = $conn->real_escape_string($_POST['id']);
            
            // Ambil nama file pas foto sebelum data dihapus
            $q_doc = $conn->query("SELECT dokumen_pendukung FROM mahasiswa WHERE id='$id'");
            if ($q_doc && $q_doc->num_rows > 0) {
                $doc = $q_doc->fetch_assoc()['dokumen_pendukung'];
                if (!empty($doc) && file_exists("uploads/dokumen/" . $doc)) {
                    unlink("uploads/dokumen/" . $doc); // Hapus file fisik dari server
                }
            }

            $sql = "DELETE FROM mahasiswa WHERE id='$id'";
            try {
                if ($conn->query($sql) === TRUE) {
                    $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Data dan akun mahasiswa beserta pas fotonya berhasil dihapus bersih!</div>";
                    $show_toast = true;
                    $toast_msg = 'Data mahasiswa berhasil dihapus!';
                    $toast_type = 'success';
                    catatLog($conn, $admin_id_session, 'Hapus Data Mahasiswa', "Menghapus data mahasiswa ber-ID: $id");
                }
            } catch (mysqli_sql_exception $e) {
                $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $e->getMessage() . "</div>";
            }
        }
    } elseif ($_POST['action'] == 'bulk_delete' && !empty($_POST['selected_ids'])) {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Akses Ditolak: Hanya Super Admin yang memiliki hak istimewa untuk menghapus data massal!</div>";
        } else {
            $ids = array_map(function ($id) use ($conn) {
                return (int)$id;
            }, $_POST['selected_ids']);
            $id_list = implode(',', $ids);
            
            // Ambil nama file pas foto sebelum data dihapus massal
            $q_docs = $conn->query("SELECT dokumen_pendukung FROM mahasiswa WHERE id IN ($id_list)");
            if ($q_docs && $q_docs->num_rows > 0) {
                while ($row_doc = $q_docs->fetch_assoc()) {
                    $doc = $row_doc['dokumen_pendukung'];
                    if (!empty($doc) && file_exists("uploads/dokumen/" . $doc)) {
                        unlink("uploads/dokumen/" . $doc); // Hapus file fisik
                    }
                }
            }

            if ($conn->query("DELETE FROM mahasiswa WHERE id IN ($id_list) LIMIT " . count($ids)) === TRUE) {
                $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>" . count($ids) . " Data mahasiswa beserta akun dan pas fotonya berhasil dihapus secara massal!</div>";
                $show_toast = true;
                $toast_msg = count($ids) . ' Data mahasiswa berhasil dihapus massal!';
                $toast_type = 'success';
                catatLog($conn, $admin_id_session, 'Hapus Massal', "Menghapus " . count($ids) . " data mahasiswa.");
            }
        }
    } elseif ($_POST['action'] == 'import') {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Akses Ditolak: Hanya Super Admin yang memiliki hak istimewa untuk melakukan import CSV!</div>";
        } else {
            if (isset($_FILES['file_csv']) && $_FILES['file_csv']['error'] == 0) {
                if ($_FILES['file_csv']['size'] > 2097152) { // 2MB
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran file CSV melebihi batas 2MB!</div>";
                } else {
                    $file = $_FILES['file_csv']['tmp_name'];
                    $handle = fopen($file, "r");
                    $sukses = 0;
                    $gagal = 0;
                    $first_row = true;
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if ($first_row) {
                            $first_row = false;
                            continue;
                        } // Lewati baris header
                        if (count($data) >= 8) {
                            $nim = $conn->real_escape_string($data[0]);
                            $nama = $conn->real_escape_string($data[1]);
                            $jk = $conn->real_escape_string($data[2]);
                            $email = $conn->real_escape_string($data[3]);
                            $no_hp = $conn->real_escape_string($data[4]);
                            $prodi = $conn->real_escape_string($data[5]);
                            $fakultas = $conn->real_escape_string($data[6]);
                            $tahun = $conn->real_escape_string($data[7]);

                            // Pengecekan sebelum insert agar tidak duplikat
                            $cek = $conn->query("SELECT id FROM mahasiswa WHERE nim='$nim'");
                            if ($cek && $cek->num_rows > 0) {
                                $gagal++;
                            } else {
                                $password_default = password_hash($nim, PASSWORD_DEFAULT);
                                $sql = "INSERT INTO mahasiswa (nim, nama_lengkap, jenis_kelamin, email, password, no_hp, program_studi, fakultas, tahun_masuk, status_validasi) VALUES ('$nim', '$nama', '$jk', '$email', '$password_default', '$no_hp', '$prodi', '$fakultas', '$tahun', 'Belum Divalidasi')";
                                if ($conn->query($sql) === TRUE) {
                                    $sukses++;
                                } else {
                                    $gagal++;
                                }
                            }
                        }
                    }
                    fclose($handle);
                    $message = "<div class='p-4 mb-4 text-sm text-blue-800 rounded-lg bg-blue-50' role='alert'>Proses Import Selesai. <strong>$sukses</strong> data berhasil ditambahkan (akun dibuat), <strong>$gagal</strong> data gagal/duplikat.</div>";
                    $show_toast = true;
                    $toast_msg = "$sukses Data diimport, $gagal Gagal/Duplikat";
                    $toast_type = 'success';
                    catatLog($conn, $admin_id_session, 'Import Data', "Melakukan import CSV. Sukses: $sukses");
                }
            }
        }
    }
}

// Ambil seluruh data mahasiswa
$sql = "SELECT * FROM mahasiswa ORDER BY id DESC";
$result = $conn->query($sql);

// Ambil Data Profil Admin
$sql_admin = "SELECT nama, foto FROM admin WHERE id=$admin_id_session";
$result_admin = $conn->query($sql_admin);
$admin_data = $result_admin ? $result_admin->fetch_assoc() : null;
$nama_admin = $admin_data ? htmlspecialchars($admin_data['nama']) : 'Admin';
$inisial_admin = strtoupper(substr($nama_admin, 0, 1));
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Data S1 Sistem Informasi USM</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

    <style>
        /* Penyesuaian simpel agar UI DataTables menyatu dengan Tailwind */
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
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Data Mahasiswa</h2>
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
                            <svg class="w-4 h-4 text-gray-500 hidden md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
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
            <div class="max-w-6xl mx-auto bg-white p-6 rounded-lg shadow-md">

                <?= $message ?>

                <div class="mb-6 flex flex-col md:flex-row justify-between items-center gap-4">
                    <h3 class="text-lg font-semibold text-gray-700">Daftar Mahasiswa</h3>

                    <!-- Filter Data Lanjutan -->
                    <div class="flex flex-wrap gap-3">
                        <select id="filterTahun" class="border border-gray-300 bg-gray-50 rounded-md px-3 py-2 text-sm outline-none focus:ring-blue-500">
                            <option value="">Semua Tahun</option>
                            <?php
                            // Menarik daftar tahun masuk unik dari database
                            $q_tahun = $conn->query("SELECT DISTINCT tahun_masuk FROM mahasiswa ORDER BY tahun_masuk DESC");
                            while ($rt = $q_tahun->fetch_assoc()) {
                                echo "<option value='{$rt['tahun_masuk']}'>{$rt['tahun_masuk']}</option>";
                            }
                            ?>
                        </select>
                        <select id="filterStatus" class="border border-gray-300 bg-gray-50 rounded-md px-3 py-2 text-sm outline-none focus:ring-blue-500">
                            <option value="">Semua Status</option>
                            <option value="Valid">Valid</option>
                            <option value="Tidak Valid">Tidak Valid</option>
                            <option value="Belum Divalidasi">Belum Divalidasi</option>
                        </select>
                        <button type="button" id="btnResetFilter" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-md text-sm transition border border-gray-300" title="Bersihkan filter pencarian">Reset</button>
                    </div>

                    <div class="flex gap-2">
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin'): ?>
                        <button type="button" onclick="openModal('modalImport')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-md transition text-sm flex items-center gap-2">
                            Import CSV
                        </button>
                        <?php endif; ?>
                        <button type="button" onclick="openModal('modalTambah')" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-md transition text-sm flex items-center gap-2">
                            + Tambah Data
                        </button>
                    </div>
                </div>

                <form id="bulkForm" method="POST" action="" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data yang dipilih?');">
                    <input type="hidden" name="action" value="bulk_delete">
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin'): ?>
                        <div class="mb-3">
                            <button type="submit" id="btnHapusMassal" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded-md transition text-sm hidden">Hapus Terpilih</button>
                        </div>
                    <?php endif; ?>
                    <div class="overflow-x-auto w-full">
                    <table id="tabelMahasiswa" class="display nowrap w-full text-left text-sm text-gray-700" style="width:100%">
                        <thead class="bg-gray-50 text-gray-700">
                            <tr>
                                <th class="px-2 py-3 text-center"><input type="checkbox" id="selectAll"></th>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">NIM</th>
                                <th class="px-4 py-3">Nama Lengkap</th>
                                <th class="px-4 py-3">Jenis Kelamin</th>
                                <th class="px-4 py-3">Program Studi</th>
                                <th class="px-4 py-3">Tahun Masuk</th>
                                <th class="px-4 py-3">Status Validasi</th>
                                <th class="px-4 py-3 text-center">Pas Foto</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php $no = 1;
                                while ($row = $result->fetch_assoc()): ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-2 py-3 text-center"><input type="checkbox" name="selected_ids[]" value="<?= $row['id'] ?>" class="chk-item"></td>
                                        <td class="px-4 py-3"><?= $no++ ?></td>
                                        <td class="px-4 py-3 font-medium text-gray-900"><?= htmlspecialchars($row['nim']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($row['jenis_kelamin'] ?? '-') ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($row['program_studi']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($row['tahun_masuk']) ?></td>
                                        <td class="px-4 py-3">
                                            <?php
                                            $badgeColor = 'bg-gray-100 text-gray-800';
                                            if ($row['status_validasi'] == 'Valid') $badgeColor = 'bg-green-100 text-green-800';
                                            if ($row['status_validasi'] == 'Tidak Valid') $badgeColor = 'bg-red-100 text-red-800';
                                            ?>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $badgeColor ?>">
                                                <?= htmlspecialchars($row['status_validasi']) ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <?php if (!empty($row['dokumen_pendukung'])): ?>
                                                <a href="uploads/dokumen/<?= htmlspecialchars($row['dokumen_pendukung']) ?>" target="_blank" class="flex justify-center transition transform hover:scale-110">
                                                    <img src="uploads/dokumen/<?= htmlspecialchars($row['dokumen_pendukung']) ?>" alt="Foto" class="w-10 h-10 rounded-md object-cover border border-gray-300 shadow-sm">
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-center flex justify-center gap-2">
                                            <button type="button" onclick="openEditModal('<?= htmlspecialchars(addslashes($row['id'])) ?>', '<?= htmlspecialchars(addslashes($row['nim'])) ?>', '<?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>', '<?= htmlspecialchars(addslashes($row['jenis_kelamin'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['email'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['no_hp'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['program_studi'])) ?>', '<?= htmlspecialchars(addslashes($row['fakultas'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['tahun_masuk'])) ?>')" class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-xs transition">
                                                Edit
                                            </button>
                                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin'): ?>
                                                <button type="button" onclick="submitHapus('<?= htmlspecialchars(addslashes($row['id'])) ?>', '<?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>')" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs transition">Hapus</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                </form>

            </div>
        </main>
    </div>

    <!-- Modal Tambah Data -->
    <div id="modalTambah" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-800">Tambah Data Mahasiswa</h3>
                <button onclick="closeModal('modalTambah')" class="text-gray-500 hover:text-gray-700 font-bold text-xl">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateForm(event, 'tambah')">
                <input type="hidden" name="action" value="tambah">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                        <input type="text" name="nim" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                        <select name="jenis_kelamin" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="opsional">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">No. WhatsApp</label>
                        <input type="text" name="no_hp" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="opsional">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Program Studi</label>
                        <input type="text" name="program_studi" value="S1 - Sistem Informasi" readonly class="w-full border border-gray-300 bg-gray-100 text-gray-600 cursor-not-allowed rounded-md px-3 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fakultas</label>
                        <input type="text" name="fakultas" value="Fakultas Sains, Teknologi dan Informasi" readonly class="w-full border border-gray-300 bg-gray-100 text-gray-600 cursor-not-allowed rounded-md px-3 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Masuk</label>
                        <select name="tahun_masuk" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Tahun</option>
                            <?php
                            $currentYear = date('Y');
                            for ($year = $currentYear; $year >= 2015; $year--) {
                                echo "<option value=\"$year\">$year</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pas Foto (JPG/PNG)</label>
                        <input type="file" name="dokumen" accept="image/*" class="w-full border border-gray-300 rounded-md px-3 py-2 bg-white focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Pas foto resmi mahasiswa (Maks: 2MB)</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('modalTambah')" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded-md transition">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Data -->
    <div id="modalEdit" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-800">Edit Data Mahasiswa</h3>
                <button onclick="closeModal('modalEdit')" class="text-gray-500 hover:text-gray-700 font-bold text-xl">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateForm(event, 'edit')">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                        <input type="text" name="nim" id="edit_nim" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" id="edit_nama" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="edit_jk" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" id="edit_email" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="opsional">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">No. WhatsApp</label>
                        <input type="text" name="no_hp" id="edit_no_hp" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500" placeholder="opsional">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Program Studi</label>
                        <input type="text" name="program_studi" id="edit_prodi" value="S1 - Sistem Informasi" readonly class="w-full border border-gray-300 bg-gray-100 text-gray-600 cursor-not-allowed rounded-md px-3 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fakultas</label>
                        <input type="text" name="fakultas" id="edit_fakultas" value="Fakultas Sains, Teknologi dan Informasi" readonly class="w-full border border-gray-300 bg-gray-100 text-gray-600 cursor-not-allowed rounded-md px-3 py-2 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Masuk</label>
                        <select name="tahun_masuk" id="edit_tahun" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Tahun</option>
                            <?php
                            $currentYear = date('Y');
                            for ($year = $currentYear; $year >= 2015; $year--) {
                                echo "<option value=\"$year\">$year</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Update Pas Foto (Biarkan kosong jika tidak diganti)</label>
                        <input type="file" name="dokumen" accept="image/*" class="w-full border border-gray-300 rounded-md px-3 py-2 bg-white focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Pas foto resmi mahasiswa (Maks: 2MB)</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('modalEdit')" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded-md transition">Batal</button>
                    <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-md transition">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Import CSV -->
    <div id="modalImport" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-800">Import Data CSV</h3>
                <button onclick="closeModal('modalImport')" class="text-gray-500 hover:text-gray-700 font-bold text-xl">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateForm(event, 'import')">
                <input type="hidden" name="action" value="import">
                <div class="mb-4 text-sm text-gray-600 bg-blue-50 p-3 rounded border border-blue-100">
                    <p class="font-medium mb-1">Format kolom CSV yang didukung:</p>
                    <p>NIM, Nama Lengkap, Jenis Kelamin, Email, No HP, Program Studi, Fakultas, Tahun Masuk</p>
                    <p class="mt-2 text-xs italic">*Pastikan baris pertama adalah judul kolom (Header).</p>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pilih File (.csv)</label>
                    <input type="file" name="file_csv" accept=".csv" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Maksimal 2MB</p>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('modalImport')" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded-md transition">Batal</button>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-md transition">Import Data</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed top-5 right-5 z-50 flex items-center w-full max-w-xs p-4 space-x-3 text-gray-500 bg-white rounded-lg shadow-lg transition-transform transform translate-x-full duration-300" role="alert">
        <div id="toast-icon" class="inline-flex items-center justify-center flex-shrink-0 w-8 h-8 rounded-lg"></div>
        <div id="toast-text" class="ml-3 text-sm font-normal"></div>
        <button type="button" onclick="hideToast()" class="ml-auto -mx-1.5 -my-1.5 bg-white text-gray-400 hover:text-gray-900 rounded-lg focus:ring-2 focus:ring-gray-300 p-1.5 hover:bg-gray-100 inline-flex items-center justify-center h-8 w-8 transition">
            <span class="sr-only">Close</span>
            <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
            </svg>
        </button>
    </div>

    <!-- jQuery & DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <!-- DataTables Buttons JS untuk Cetak/Export -->
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

    <script>
        $(document).ready(function() {
            var tableMahasiswa = $('#tabelMahasiswa').DataTable({
                responsive: true,
                autoWidth: false,
                dom: '<"flex flex-col md:flex-row justify-between mb-4 gap-4"Bf>rt<"flex flex-col md:flex-row justify-between mt-4"ip>',
                buttons: [{
                        extend: 'excelHtml5',
                        text: 'Export Excel',
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7]
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: 'Export PDF',
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7]
                        }
                    },
                    {
                        extend: 'print',
                        text: 'Cetak Laporan',
                        exportOptions: {
                            columns: [1, 2, 3, 4, 5, 6, 7]
                        }
                    }
                ],
                columnDefs: [{
                        orderable: false,
                        targets: [0, 8, 9]
                    } // Nonaktifkan sort di kolom checkbox, dokumen, aksi
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' // Bahasa Indonesia
                }
            });

            // Logika Filter Data Lanjutan
            $('#filterTahun').on('change', function() {
                var val = $.fn.dataTable.util.escapeRegex(this.value);
                tableMahasiswa.column(6).search(val ? '^' + val + '$' : '', true, false).draw();
            });
            $('#filterStatus').on('change', function() {
                var val = $.fn.dataTable.util.escapeRegex(this.value);
                tableMahasiswa.column(7).search(val ? '^' + val + '$' : '', true, false).draw();
            });
            
            // Logika Hapus/Reset Filter
            $('#btnResetFilter').on('click', function() {
                $('#filterTahun').val('');
                $('#filterStatus').val('');
                tableMahasiswa.search('').columns().search('').draw();
            });

            // Logika Checkbox Aksi Massal
            $('#selectAll').on('click', function() {
                var isChecked = $(this).prop('checked');
                $('.chk-item').prop('checked', isChecked);
                $('#btnHapusMassal').toggleClass('hidden', $('.chk-item:checked').length === 0);
            });
            $('#tabelMahasiswa tbody').on('change', '.chk-item', function() {
                if (!$(this).prop('checked')) {
                    $('#selectAll').prop('checked', false);
                }
                $('#btnHapusMassal').toggleClass('hidden', $('.chk-item:checked').length === 0);
            });
        });

        // Fungsi Modal
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        function openEditModal(id, nim, nama, jk, email, no_hp, prodi, fakultas, tahun) {
            document.getElementById('edit_id').value = id;
            var editNimField = document.getElementById('edit_nim');
            editNimField.value = nim;
            editNimField.setAttribute('data-original-nim', nim); // Simpan NIM asli untuk perbandingan
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_jk').value = jk;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_no_hp').value = no_hp;
            document.getElementById('edit_prodi').value = prodi;
            document.getElementById('edit_fakultas').value = fakultas;
            document.getElementById('edit_tahun').value = tahun;
            openModal('modalEdit');
        }

        // Fungsi Validasi NIM Kembar Menggunakan JavaScript
        function validateForm(event, formType) {
            // Ambil semua data dari DataTables kolom ke-3 (Index 2 adalah NIM)
            var table = $('#tabelMahasiswa').DataTable();
            var existingNims = table.column(2).data().toArray();

            if (formType === 'tambah') {
                var inputNim = document.querySelector('#modalTambah input[name="nim"]').value.trim();
                if (existingNims.includes(inputNim)) {
                    alert('Validasi Gagal: NIM ' + inputNim + ' sudah terdaftar di sistem! Silakan masukkan NIM lain.');
                    event.preventDefault(); // Hentikan form disubmit
                    return false;
                }

                var fileInput = document.querySelector('#modalTambah input[name="dokumen"]');
                if (fileInput && fileInput.files.length > 0 && fileInput.files[0].size > 2097152) {
                    alert('Validasi Gagal: Ukuran pas foto tidak boleh melebihi batas 2MB!');
                    event.preventDefault();
                    return false;
                }
            } else if (formType === 'edit') {
                var inputNimField = document.getElementById('edit_nim');
                var inputNim = inputNimField.value.trim();
                var originalNim = inputNimField.getAttribute('data-original-nim');

                // Cek jika NIM diganti dan NIM yang baru sudah dipakai orang lain
                if (inputNim !== originalNim && existingNims.includes(inputNim)) {
                    alert('Validasi Gagal: NIM ' + inputNim + ' sudah digunakan oleh mahasiswa lain!');
                    event.preventDefault(); // Hentikan form disubmit
                    return false;
                }

                var fileInput = document.querySelector('#modalEdit input[name="dokumen"]');
                if (fileInput && fileInput.files.length > 0 && fileInput.files[0].size > 2097152) {
                    alert('Validasi Gagal: Ukuran pas foto tidak boleh melebihi batas 2MB!');
                    event.preventDefault();
                    return false;
                }
            } else if (formType === 'import') {
                var fileInput = document.querySelector('#modalImport input[name="file_csv"]');
                if (fileInput && fileInput.files.length > 0 && fileInput.files[0].size > 2097152) {
                    alert('Validasi Gagal: Ukuran file CSV tidak boleh melebihi batas 2MB!');
                    event.preventDefault();
                    return false;
                }
            }
            return true; // Jika aman, lanjutkan proses submit ke PHP
        }

        function submitHapus(id, nama) {
            if (confirm('Yakin ingin menghapus data ' + nama + '?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                var actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'hapus';
                var idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'id';
                idInput.value = id;
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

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

        // ==========================================
        // TOAST NOTIFICATION SCRIPT
        // ==========================================
        function showToast(message, type) {
            const toast = document.getElementById('toast');
            const toastText = document.getElementById('toast-text');
            const toastIcon = document.getElementById('toast-icon');
            toastText.textContent = message;
            if (type === 'success') {
                toastIcon.className = 'inline-flex items-center justify-center flex-shrink-0 w-8 h-8 text-green-500 bg-green-100 rounded-lg';
                toastIcon.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 8.207-4 4a1 1 0 0 1-1.414 0l-2-2a1 1 0 0 1 1.414-1.414L9 10.586l3.293-3.293a1 1 0 0 1 1.414 1.414Z"/></svg>';
            } else {
                toastIcon.className = 'inline-flex items-center justify-center flex-shrink-0 w-8 h-8 text-red-500 bg-red-100 rounded-lg';
                toastIcon.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 11.793a1 1 0 1 1-1.414 1.414L10 11.414l-2.293 2.293a1 1 0 0 1-1.414-1.414L8.586 10 6.293 7.707a1 1 0 0 1 1.414-1.414L10 8.586l2.293-2.293a1 1 0 0 1 1.414 1.414L11.414 10l2.293 2.293Z"/></svg>';
            }
            toast.classList.remove('translate-x-full');
            setTimeout(() => { hideToast(); }, 3000);
        }
        function hideToast() {
            document.getElementById('toast').classList.add('translate-x-full');
        }
        <?php if ($show_toast): ?>
        document.addEventListener('DOMContentLoaded', function() {
            showToast("<?= addslashes($toast_msg) ?>", "<?= $toast_type ?>");
        });
        <?php endif; ?>
    </script>
</body>

</html>