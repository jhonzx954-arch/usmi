<?php
session_start();

// Cek apakah mahasiswa sudah login
if (!isset($_SESSION['mahasiswa_logged_in']) || $_SESSION['mahasiswa_logged_in'] !== true) {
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

$mahasiswa_id = $_SESSION['mahasiswa_id'];

// Ambil Data Mahasiswa yang Valid
$sql_ktm = "SELECT * FROM mahasiswa WHERE id = $mahasiswa_id AND status_validasi = 'Valid' LIMIT 1";
$result_ktm = $conn->query($sql_ktm);

if (!$result_ktm || $result_ktm->num_rows == 0) {
    echo "KTM belum tersedia. Pastikan status validasi Anda sudah 'Valid'.";
    exit;
}

$row = $result_ktm->fetch_assoc();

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
    <title>Cetak KTM - <?= htmlspecialchars($row['nama_lengkap']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background-color: white;
            }

            .no-print {
                display: none !important;
            }

            .ktm-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
        }

        .ktm-card {
            width: 100%;
            max-width: <?= $ktm_width ?>;
            aspect-ratio: <?= $ktm_aspect_ratio ?>;
            <?= $bg_image_css ?>background-size: 100% 100%;
            background-position: center;
            background-repeat: no-repeat;
        }
    </style>
</head>

<body class="bg-gray-100 flex flex-col items-center py-10 h-screen" onload="window.print()">

    <div class="no-print mb-6 flex gap-4">
        <button onclick="window.close()" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md transition text-sm">Tutup / Kembali</button>
        <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition text-sm flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
            </svg>
            Cetak Ulang
        </button>
    </div>

    <!-- Desain Kartu KTM -->
    <div class="ktm-card bg-white rounded-xl shadow-md overflow-hidden flex flex-col relative mx-auto border border-gray-200">
        <div class="w-full h-full relative z-10 text-left">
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

            <div class="absolute" style="left: <?= $pos_teks_kiri ?>; bottom: <?= $pos_teks_bawah ?>; width: <?= $teks_lebar ?>;">
                <div class="mb-2 text-left">
                    <h5 class="text-base font-bold text-black leading-tight uppercase drop-shadow-sm"><?= htmlspecialchars($row['nama_lengkap']) ?></h5>
                    <p class="text-sm font-bold text-black drop-shadow-sm"><?= htmlspecialchars($row['nim']) ?></p>
                    <p class="text-xs font-bold text-black drop-shadow-sm mt-1"><?= htmlspecialchars($row['program_studi']) ?></p>
                </div>
            </div>

            <div class="absolute" style="right: <?= $pos_qr_kanan ?>; bottom: <?= $pos_qr_bawah ?>; width: <?= $qr_ukuran ?>; height: <?= $qr_ukuran ?>;">
                <?php $qr_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/cek_status.php?nim=" . urlencode($row['nim']); ?>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode($qr_url) ?>" alt="QR Code" class="w-full h-full object-cover border border-gray-300 p-0.5 bg-white rounded-sm shadow-sm" title="Scan untuk Cek Status">
            </div>

            <div class="absolute" style="right: <?= $pos_ttd_kanan ?>; bottom: <?= $pos_ttd_bawah ?>; width: <?= $ttd_lebar ?>;">
                <?php $ttd_files = glob("uploads/signature.*");
                if (!empty($ttd_files)): ?>
                    <img src="<?= $ttd_files[0] ?>?v=<?= filemtime($ttd_files[0]) ?>" alt="Tanda Tangan" class="w-full h-auto object-contain mix-blend-multiply drop-shadow-sm">
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>