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
// PENGATURAN
// ==========================================
$message = '';
$admin_id_session = $_SESSION['admin_id'] ?? 1;

// Proses Simpan Pengaturan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $admin_name = $conn->real_escape_string($_POST['admin_name']);
        $admin_email = $conn->real_escape_string($_POST['admin_email']);
        $new_password = $_POST['new_password'];

        // Proses Upload Foto Profil
        $foto_query = "";
        $upload_ok = true;
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
            if ($_FILES['foto_profil']['size'] > 2097152) { // 2MB dalam bytes
                $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran foto profil melebihi batas 2MB!</div>";
                $upload_ok = false;
            } else {
                $target_dir = "uploads/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true); // Buat folder jika belum ada
                }

                $file_name = time() . '_' . basename($_FILES['foto_profil']['name']);
                $target_file = $target_dir . $file_name;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                // Validasi ekstensi
                if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                    if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
                        $foto_query = ", foto='$file_name'";
                    }
                } else {
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Format foto tidak didukung!</div>";
                    $upload_ok = false;
                }
            }
        }

        if ($upload_ok) {
            // Jika password baru diisi, update beserta passwordnya. Jika tidak, abaikan password.
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE admin SET nama='$admin_name', email='$admin_email', password='$hashed_password' $foto_query WHERE id=$admin_id_session";
            } else {
                $sql = "UPDATE admin SET nama='$admin_name', email='$admin_email' $foto_query WHERE id=$admin_id_session";
            }

            if ($conn->query($sql) === TRUE) {
                $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Pengaturan akun Anda berhasil disimpan!</div>";
                catatLog($conn, $admin_id_session, 'Update Profil', "Memperbarui profil akun sendiri");
            } else {
                $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $conn->error . "</div>";
            }
        }
    } elseif ($action === 'update_logo' && isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin') {
        if (isset($_FILES['logo_sistem']) && $_FILES['logo_sistem']['error'] == 0) {
            if ($_FILES['logo_sistem']['size'] > 2097152) { // 2MB dalam bytes
                $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran logo melebihi batas 2MB!</div>";
            } else {
                $target_dir = "uploads/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true); // Buat folder jika belum ada
                }

                $imageFileType = strtolower(pathinfo($_FILES['logo_sistem']['name'], PATHINFO_EXTENSION));

                // Validasi ekstensi gambar
                if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                    // Hapus logo lama apapun formatnya untuk mencegah bentrok
                    $files = glob($target_dir . 'logo_sistem.*');
                    foreach ($files as $file) {
                        if (is_file($file)) unlink($file);
                    }

                    $target_file = $target_dir . 'logo_sistem.' . $imageFileType;
                    if (move_uploaded_file($_FILES['logo_sistem']['tmp_name'], $target_file)) {
                        $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Logo sistem berhasil diperbarui!</div>";
                        catatLog($conn, $admin_id_session, 'Update Logo', "Memperbarui logo sistem aplikasi");
                    }
                } else {
                    $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Format logo tidak didukung!</div>";
                }
            }
        }
    } elseif ($action === 'tambah_admin' && isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin') {
        $nama = $conn->real_escape_string($_POST['new_admin_name']);
        $email = $conn->real_escape_string($_POST['new_admin_email']);
        $password = password_hash($_POST['new_admin_pass'], PASSWORD_DEFAULT);
        $role = $conn->real_escape_string($_POST['new_admin_role']);

        $sql_new = "INSERT INTO admin (nama, email, password, role) VALUES ('$nama', '$email', '$password', '$role')";
        if ($conn->query($sql_new) === TRUE) {
            $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Pengguna sistem baru berhasil ditambahkan!</div>";
            catatLog($conn, $admin_id_session, 'Tambah Pengguna', "Menambahkan akun ($email) dengan hak akses ($role)");
        } else {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $conn->error . "</div>";
        }
    } elseif ($action === 'hapus_admin' && isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin') {
        $hapus_id = (int)$_POST['hapus_id'];
        if ($hapus_id !== (int)$admin_id_session) {
            $conn->query("DELETE FROM admin WHERE id=$hapus_id");
            $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Akun pengguna berhasil dihapus!</div>";
            catatLog($conn, $admin_id_session, 'Hapus Pengguna', "Menghapus akun ID pengguna: $hapus_id");
        }
    }
}

// Ambil Data Admin untuk ditampilkan di form
$sql_get = "SELECT * FROM admin WHERE id=$admin_id_session";
$result = $conn->query($sql_get);
$admin_data = $result ? $result->fetch_assoc() : null;

$nama_tampil = $admin_data ? htmlspecialchars($admin_data['nama']) : 'Admin';
$email_tampil = $admin_data ? htmlspecialchars($admin_data['email']) : 'admin@usm.ac.id';
$inisial_tampil = strtoupper(substr($nama_tampil, 0, 1));
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Data S1 Sistem Informasi USM - Pengaturan</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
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
                        <h2 class="text-xl font-bold text-gray-800">Pengaturan</h2>
                        <p class="text-sm text-gray-500 hidden sm:block">Program Studi S1 Sistem Informasi - USM</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div id="realtimeClock" class="text-sm text-gray-500 font-medium mr-4 hidden md:block"></div>
                    <div class="relative">
                        <button id="profileDropdownBtn" onclick="document.getElementById('profileDropdown').classList.toggle('hidden')" class="flex items-center gap-3 focus:outline-none hover:opacity-80 transition">
                            <span class="text-sm font-medium text-gray-600"><?= $nama_tampil ?></span>
                            <?php if (!empty($admin_data['foto'])): ?>
                                <img src="uploads/<?= htmlspecialchars($admin_data['foto']) ?>" alt="Profil" class="w-8 h-8 rounded-full object-cover border border-blue-200">
                            <?php else: ?>
                                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">
                                    <?= $inisial_tampil ?>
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
            <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow-md mb-8">
                <?= $message ?>
                <h3 class="text-lg font-semibold text-gray-700 mb-4">Pengaturan Akun & Sistem</h3>
                <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validatePengaturan(event)">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Admin</label>
                            <input type="text" name="admin_name" value="<?= $nama_tampil ?>" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email Administrator</label>
                            <input type="email" name="admin_email" value="<?= $email_tampil ?>" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru (Biarkan kosong jika tidak ingin mengubah)</label>
                            <input type="password" name="new_password" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Foto Profil Baru (Opsional)</label>
                            <input type="file" name="foto_profil" accept="image/*" class="w-full border border-gray-300 rounded-md px-3 py-2 bg-white focus:ring-blue-500 focus:border-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Format: JPG, JPEG, PNG, GIF (Maks: 2MB).</p>
                        </div>
                    </div>
                    <div class="mt-6">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md transition duration-200">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'Super Admin'): ?>
                <!-- Pengaturan Logo Sistem (Hanya Super Admin) -->
                <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow-md mb-8">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4 border-b pb-2">Pengaturan Logo Sistem</h3>
                    <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateLogo(event)">
                        <input type="hidden" name="action" value="update_logo">
                        <div class="flex flex-col md:flex-row items-center gap-6 mb-4">
                            <?php
                            $logo_path = '';
                            // Ambil file logo sistem saat ini
                            $logo_files = glob("uploads/logo_sistem.*");
                            if (!empty($logo_files)) {
                                $logo_path = $logo_files[0];
                            }
                            ?>
                            <?php if ($logo_path): ?>
                                <img src="<?= $logo_path ?>?t=<?= time() ?>" alt="Logo Sistem" class="w-24 h-24 object-contain">
                            <?php else: ?>
                                <div class="w-24 h-24 border border-dashed border-gray-300 p-2 rounded-md bg-gray-50 flex items-center justify-center text-gray-400 text-xs text-center">Belum ada logo</div>
                            <?php endif; ?>
                            <div class="flex-1 w-full">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unggah Logo Baru</label>
                                <input type="file" name="logo_sistem" accept="image/*" required class="w-full border border-gray-300 rounded-md px-3 py-2 bg-white focus:ring-blue-500 focus:border-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Format: JPG, JPEG, PNG, GIF (Maks: 2MB).</p>
                            </div>
                        </div>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition duration-200 text-sm">
                            Simpan Logo
                        </button>
                    </form>
                </div>

                <!-- Manajemen Pengguna (Hanya Super Admin) -->
                <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-semibold text-gray-700 mb-4 border-b pb-2">Manajemen Pengguna (Super Admin)</h3>

                    <h4 class="text-md font-medium text-gray-700 mb-2">Tambah Pengguna Baru</h4>
                    <form method="POST" action="" class="mb-8">
                        <input type="hidden" name="action" value="tambah_admin">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <input type="text" name="new_admin_name" required placeholder="Nama Lengkap" class="border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 outline-none">
                            <input type="email" name="new_admin_email" required placeholder="Alamat Email" class="border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 outline-none">
                            <input type="password" name="new_admin_pass" required placeholder="Password Default" class="border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 outline-none">
                            <select name="new_admin_role" required class="border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 outline-none">
                                <option value="Staff">Staff Admin</option>
                                <option value="Super Admin">Super Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md transition duration-200 text-sm">Tambah Akun</button>
                    </form>

                    <h4 class="text-md font-medium text-gray-700 mb-2">Daftar Pengguna Sistem</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-700 border">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-4 py-3">Nama</th>
                                    <th class="px-4 py-3">Email</th>
                                    <th class="px-4 py-3">Hak Akses</th>
                                    <th class="px-4 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $list_admins = $conn->query("SELECT id, nama, email, role FROM admin ORDER BY id ASC");
                                while ($row_adm = $list_admins->fetch_assoc()):
                                ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-3"><?= htmlspecialchars($row_adm['nama']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($row_adm['email']) ?></td>
                                        <td class="px-4 py-3"><span class="px-2 py-1 bg-gray-200 rounded text-xs"><?= htmlspecialchars($row_adm['role']) ?></span></td>
                                        <td class="px-4 py-3 text-center">
                                            <?php if ($row_adm['id'] != $admin_id_session): ?>
                                                <form method="POST" onsubmit="return confirm('Hapus pengguna ini?');">
                                                    <input type="hidden" name="action" value="hapus_admin">
                                                    <input type="hidden" name="hapus_id" value="<?= $row_adm['id'] ?>">
                                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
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
            document.getElementById('realtimeClock').textContent = now.toLocaleDateString('id-ID', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        function validatePengaturan(event) {
            var fileInput = document.querySelector('input[name="foto_profil"]');
            if (fileInput && fileInput.files.length > 0 && fileInput.files[0].size > 2097152) {
                alert('Validasi Gagal: Ukuran foto profil tidak boleh melebihi batas 2MB!');
                event.preventDefault();
                return false;
            }
            return true;
        }

        function validateLogo(event) {
            var fileInput = document.querySelector('input[name="logo_sistem"]');
            if (fileInput && fileInput.files.length > 0 && fileInput.files[0].size > 2097152) {
                alert('Validasi Gagal: Ukuran logo sistem tidak boleh melebihi batas 2MB!');
                event.preventDefault();
                return false;
            }
            return true;
        }
    </script>

</body>

</html>