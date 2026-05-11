<?php
session_start();

// Jika sudah login admin, redirect ke halaman utama
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

// Jika sudah login mahasiswa, redirect ke dashboard mahasiswa
if (isset($_SESSION['mahasiswa_logged_in']) && $_SESSION['mahasiswa_logged_in'] === true) {
    header("Location: dashboard_mahasiswa.php");
    exit;
}

$host = 'localhost';
$user = 'root'; // Sesuaikan jika menggunakan user lain
$pass = '';     // Sesuaikan jika ada password
$db   = 'db_validasi_usm';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    // 1. Coba login sebagai Admin (berdasarkan Email)
    $sql_admin = "SELECT * FROM admin WHERE email='$username' LIMIT 1";
    $result_admin = $conn->query($sql_admin);

    if ($result_admin && $result_admin->num_rows > 0) {
        $admin = $result_admin->fetch_assoc();

        // Memeriksa password yang sudah di-hash, atau mencocokkan plain-text untuk backwards compatibility
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['role'] = $admin['role'] ?? 'Staff';
            header("Location: index.php");
            exit;
        } elseif ($password === $admin['password']) {
            // Hashing password plain-text untuk keamanan di masa mendatang
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $conn->query("UPDATE admin SET password='$hashed' WHERE id=" . $admin['id']);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['role'] = $admin['role'] ?? 'Staff';
            header("Location: index.php");
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        // 2. Jika bukan Admin, coba login sebagai Mahasiswa (berdasarkan NIM atau Email)
        $sql_mhs = "SELECT * FROM mahasiswa WHERE nim='$username' OR email='$username' LIMIT 1";
        $result_mhs = $conn->query($sql_mhs);

        if ($result_mhs && $result_mhs->num_rows > 0) {
            $mhs = $result_mhs->fetch_assoc();
            if (password_verify($password, $mhs['password'])) {
                $_SESSION['mahasiswa_logged_in'] = true;
                $_SESSION['mahasiswa_id'] = $mhs['id'];
                $_SESSION['mahasiswa_nim'] = $mhs['nim'];
                header("Location: dashboard_mahasiswa.php");
                exit;
            } else {
                $error = 'Username atau password salah!';
            }
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Portal - S1 Sistem Informasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-sm">
        <?php
        $logo_sistem = glob("uploads/logo_sistem.*");
        if (!empty($logo_sistem)): ?>
            <div class="flex justify-center mb-4">
                <img src="<?= $logo_sistem[0] ?>?v=<?= filemtime($logo_sistem[0]) ?>" alt="Logo" class="h-20 w-20 object-contain">
            </div>
        <?php endif; ?>
        <h2 class="text-2xl font-bold text-center text-blue-900 mb-6">PORTAL USM<br><span class="text-sm font-normal text-gray-600">Login Administrator & Mahasiswa</span></h2>

        <?php if (isset($_GET['registered']) && $_GET['registered'] == 'success'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline">Pendaftaran akun berhasil! Silakan masuk menggunakan NIM dan password Anda.</span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-medium mb-2" for="username">Email / NIM</label>
                <input class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none" id="username" type="text" name="username" required placeholder="admin@usm.ac.id atau G.211...">
            </div>
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-medium mb-2" for="password">Password</label>
                <div class="relative">
                    <input class="w-full border border-gray-300 rounded-md px-3 py-2 pr-10 focus:ring-blue-500 focus:border-blue-500 outline-none" id="password" type="password" name="password" required placeholder="••••••••">
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700 focus:outline-none" tabindex="-1">
                        <svg id="eyeIcon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <!-- Ikon Mata Terbuka -->
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>
            <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full transition duration-200" type="submit">
                Masuk
            </button>
        </form>
        <div class="mt-6 text-center text-sm text-gray-600">
            Belum memiliki akun? <a href="register.php" class="text-blue-600 hover:underline font-medium">Daftar Mahasiswa</a>
        </div>
    </div>

    <script>
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', function(e) {
            // Mengubah atribut type password ke text atau sebaliknya
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);

            // Mengubah Ikon
            if (type === 'password') {
                // Ikon Mata Terbuka
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
            } else {
                // Ikon Mata Tercoret
                eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />';
            }
        });
    </script>
</body>

</html>