<?php
// KONEKSI DATABASE
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_validasi_usm';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$search_result = null;
$error = '';

if (isset($_GET['nim']) && !empty(trim($_GET['nim']))) {
    $nim = $conn->real_escape_string(trim($_GET['nim']));
    $sql_search = "SELECT * FROM mahasiswa WHERE nim = '$nim' OR nama_lengkap LIKE '%$nim%' LIMIT 1";
    $result = $conn->query($sql_search);

    if ($result && $result->num_rows > 0) {
        $search_result = $result->fetch_assoc();
    } else {
        $error = "Data dengan kata kunci pencarian <strong>" . htmlspecialchars($nim) . "</strong> tidak ditemukan. Pastikan Anda telah terdaftar.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Validasi - Portal Mahasiswa USM</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-blue-900 text-white py-6 shadow-md">
        <div class="max-w-4xl mx-auto px-6 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <?php
                $logo_sistem = glob("uploads/logo_sistem.*");
                if (!empty($logo_sistem)): ?>
                    <img src="<?= $logo_sistem[0] ?>?v=<?= filemtime($logo_sistem[0]) ?>" alt="Logo" class="h-12 w-12 object-contain">
                <?php endif; ?>
                <div>
                    <h1 class="text-2xl font-bold tracking-wider">PORTAL USM</h1>
                    <p class="text-sm text-blue-200">S1 Sistem Informasi - Pengecekan Mandiri</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div id="realtimeClock" class="text-sm text-blue-200 font-medium hidden md:block"></div>
                <a href="login.php" class="text-sm bg-blue-800 hover:bg-blue-700 px-4 py-2 rounded transition">Login Admin</a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow flex items-center justify-center p-6">
        <div class="bg-white w-full max-w-2xl rounded-xl shadow-lg overflow-hidden">
            <div class="p-8 border-b border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-2">Cek Status Validasi Data Akademik</h2>
                <p class="text-gray-500 text-sm mb-6">Masukkan Nomor Induk Mahasiswa (NIM) atau Nama Lengkap Anda untuk melihat status validasi terkini.</p>

                <form method="GET" action="" class="flex flex-col md:flex-row gap-4">
                    <input type="text" name="nim" placeholder="Contoh: G.211.20.0001 atau Nama Lengkap" required
                        class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        value="<?= isset($_GET['nim']) ? htmlspecialchars(trim($_GET['nim'])) : '' ?>">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-lg transition duration-200">
                        Cek Status
                    </button>
                </form>
            </div>

            <?php if ($error): ?>
                <div class="p-6 bg-red-50 border-t border-red-100">
                    <div class="text-red-700 text-sm text-center"><?= $error ?></div>
                </div>
            <?php endif; ?>

            <?php if ($search_result): ?>
                <div class="p-8 bg-gray-50">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Hasil Pencarian</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-500 mb-1">Nama Lengkap</p>
                            <p class="font-medium text-gray-900"><?= htmlspecialchars($search_result['nama_lengkap']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Jenis Kelamin</p>
                            <p class="font-medium text-gray-900"><?= htmlspecialchars($search_result['jenis_kelamin'] ?? '-') ?></p>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">NIM</p>
                            <p class="font-medium text-gray-900"><?= htmlspecialchars($search_result['nim']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Program Studi</p>
                            <p class="font-medium text-gray-900"><?= htmlspecialchars($search_result['program_studi']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Tahun Masuk</p>
                            <p class="font-medium text-gray-900"><?= htmlspecialchars($search_result['tahun_masuk']) ?></p>
                        </div>
                    </div>

                    <div class="mt-6 p-5 bg-white border rounded-lg shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-gray-600 font-medium">Status Validasi:</span>
                            <?php
                            $badgeColor = 'bg-gray-100 text-gray-800';
                            if ($search_result['status_validasi'] == 'Valid') $badgeColor = 'bg-green-100 text-green-800';
                            if ($search_result['status_validasi'] == 'Tidak Valid') $badgeColor = 'bg-red-100 text-red-800';
                            ?>
                            <span class="px-3 py-1 text-sm font-semibold rounded-full <?= $badgeColor ?>">
                                <?= htmlspecialchars($search_result['status_validasi']) ?>
                            </span>
                        </div>
                        <?php if (!empty($search_result['catatan_validasi'])): ?>
                            <div class="mt-3 pt-3 border-t border-gray-100">
                                <span class="text-xs text-gray-500 block mb-1">Catatan dari Admin:</span>
                                <p class="text-sm text-gray-700 italic">"<?= htmlspecialchars($search_result['catatan_validasi']) ?>"</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-400 text-center py-4 text-xs">
        &copy; <?= date('Y') ?> S1 Sistem Informasi - Universitas Semarang. All rights reserved.
    </footer>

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
    </script>
</body>

</html>