<?php
session_start();

// Jika sudah ada sesi aktif, arahkan ke index
if (isset($_SESSION['admin_logged_in']) || isset($_SESSION['mahasiswa_logged_in'])) {
    header("Location: index.php");
    exit;
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_validasi_usm';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nim = $conn->real_escape_string(trim($_POST['nim']));
    $nama = $conn->real_escape_string(trim($_POST['nama_lengkap']));
    $jk = $conn->real_escape_string(trim($_POST['jenis_kelamin']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $no_hp = $conn->real_escape_string(trim($_POST['no_hp']));
    $password = $_POST['password'];
    $tahun_masuk = $conn->real_escape_string($_POST['tahun_masuk']);
    $prodi = "S1 - Sistem Informasi";
    $fakultas = "Fakultas Sains, Teknologi dan Informasi";

    // Cek apakah NIM sudah terdaftar
    $cek_nim = $conn->query("SELECT id FROM mahasiswa WHERE nim='$nim'");
    if ($cek_nim && $cek_nim->num_rows > 0) {
        $error = "NIM <strong>$nim</strong> sudah terdaftar! Silakan langsung masuk atau hubungi admin fakultas jika ini adalah kesalahan.";
    } else {
        // Enkripsi password menggunakan sistem hash PHP
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Masukkan data ke tabel mahasiswa
        $sql = "INSERT INTO mahasiswa (nim, nama_lengkap, jenis_kelamin, email, password, no_hp, program_studi, fakultas, tahun_masuk, status_validasi) 
                VALUES ('$nim', '$nama', '$jk', '$email', '$hashed_password', '$no_hp', '$prodi', '$fakultas', '$tahun_masuk', 'Belum Divalidasi')";

        if ($conn->query($sql) === TRUE) {
            // Redirect ke halaman login dengan parameter success
            header("Location: login.php?registered=success");
            exit;
        } else {
            $error = "Terjadi kesalahan sistem: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Mahasiswa - Portal USM</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center min-h-screen py-10">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <h2 class="text-2xl font-bold text-center text-blue-900 mb-2">Registrasi Mahasiswa</h2>
        <p class="text-center text-gray-600 text-sm mb-6">Buat akun untuk mengecek status dan mengunggah dokumen validasi Anda.</p>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?= $error ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-medium mb-2">NIM</label>
                <input class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none" type="text" name="nim" required placeholder="Contoh: G.211.20.0001">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-medium mb-2">Nama Lengkap</label>
                <input class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none" type="text" name="nama_lengkap" required placeholder="Masukkan nama lengkap">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-medium mb-2">Jenis Kelamin</label>
                <select name="jenis_kelamin" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none bg-white">
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-medium mb-2">Email</label>
                <input class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none" type="email" name="email" required placeholder="mahasiswa@usm.ac.id">
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700 text-sm font-medium mb-2">No. WhatsApp / HP</label>
                    <input class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none" type="text" name="no_hp" required placeholder="08xxxxxxxxxx">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-medium mb-2">Tahun Masuk</label>
                    <select name="tahun_masuk" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none bg-white">
                        <option value="">Pilih Tahun</option>
                        <?php
                        $currentYear = date('Y');
                        for ($year = $currentYear; $year >= 2015; $year--) {
                            echo "<option value=\"$year\">$year</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-medium mb-2">Buat Password</label>
                <div class="relative">
                    <input class="w-full border border-gray-300 rounded-md px-3 py-2 pr-10 focus:ring-blue-500 focus:border-blue-500 outline-none" type="password" id="password" name="password" required placeholder="••••••••">
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700 focus:outline-none" tabindex="-1">
                        <svg id="eyeIcon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full transition duration-200" type="submit">
                Daftar Sekarang
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-600">
            Sudah punya akun? <a href="login.php" class="text-blue-600 hover:underline font-medium">Masuk di sini</a>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            if (type === 'password') {
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
            } else {
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />';
            }
        });
    </script>
</body>

</html>