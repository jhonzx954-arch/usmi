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

$message = '';

// Proses Update Profil & Dokumen oleh Mahasiswa
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_profil') {
    $mhs_id_session = $_SESSION['mahasiswa_id'];
    $email = $conn->real_escape_string($_POST['email']);
    $no_hp = $conn->real_escape_string($_POST['no_hp']);
    $new_password = $_POST['new_password'];

    $dokumen_query = "";
    $upload_ok = true;

    // Proses file upload jika ada file baru yang dipilih
    if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] == 0) {
        if ($_FILES['dokumen']['size'] > 2097152) { // 2MB dalam bytes
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: Ukuran pas foto melebihi batas 2MB!</div>";
            $upload_ok = false;
        } else {
            $target_dir = "uploads/dokumen/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = time() . '_' . basename($_FILES['dokumen']['name']);

            if (move_uploaded_file($_FILES['dokumen']['tmp_name'], $target_dir . $file_name)) {
                $dokumen_query = ", dokumen_pendukung='$file_name'";
            }
        }
    }

    if ($upload_ok) {
        $pass_query = "";
        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $pass_query = ", password='$hashed'";
        }

        $sql_update = "UPDATE mahasiswa SET email='$email', no_hp='$no_hp' $pass_query $dokumen_query WHERE id=$mhs_id_session";
        if ($conn->query($sql_update) === TRUE) {
            // Kembalikan status menjadi "Belum Divalidasi" HANYA jika mahasiswa mengubah dokumen
            if (!empty($dokumen_query)) {
                $conn->query("UPDATE mahasiswa SET status_validasi='Belum Divalidasi' WHERE id=$mhs_id_session");
            }
            $message = "<div class='p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50' role='alert'>Profil dan pas foto berhasil diperbarui! " . (!empty($dokumen_query) ? "Status Anda telah direset ke 'Belum Divalidasi' agar Admin dapat meninjau pas foto baru Anda." : "") . "</div>";
        } else {
            $message = "<div class='p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50' role='alert'>Error: " . $conn->error . "</div>";
        }
    }
}

// Ambil data mahasiswa
$mahasiswa_id = $_SESSION['mahasiswa_id'];
$sql = "SELECT * FROM mahasiswa WHERE id = $mahasiswa_id LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    echo "Data mahasiswa tidak ditemukan.";
    exit;
}

$mhs = $result->fetch_assoc();

// ==========================================
// SETUP PREVIEW KTM
// ==========================================
$layout_files = glob("uploads/layout_ktm.*");
$bg_image_css = "background-color: #f1f5f9;"; // Latar belakang abu-abu terang jika belum ada layout
$ktm_width = "265px";
$ktm_aspect_ratio = "1 / 1.586";

if (!empty($layout_files)) {
    $layout_url = $layout_files[0] . '?v=' . filemtime($layout_files[0]);
    $bg_image_css = "background-image: url('$layout_url');";

    $img_info = @getimagesize($layout_files[0]);
    if ($img_info) {
        $ktm_width = $img_info[0] . "px";
        $ktm_aspect_ratio = $img_info[0] . " / " . $img_info[1];
    }
}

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
    <title>Dashboard Mahasiswa - Portal USM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Styling khusus saat halaman dicetak (Print PDF) */
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background-color: white;
            }

            header,
            footer,
            button,
            .no-print {
                display: none !important;
            }

            .shadow-md {
                box-shadow: none !important;
                border: 1px solid #e5e7eb;
            }

            main {
                margin-top: 0;
                padding-top: 0;
            }
        }

        /* Styling Pratinjau KTM */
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

<body class="bg-gray-50 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-blue-900 text-white py-6 shadow-md">
        <div class="max-w-6xl mx-auto px-6 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <?php
                $logo_sistem = glob("uploads/logo_sistem.*");
                if (!empty($logo_sistem)): ?>
                    <img src="<?= $logo_sistem[0] ?>?v=<?= filemtime($logo_sistem[0]) ?>" alt="Logo" class="h-12 w-12 object-contain">
                <?php endif; ?>
                <div>
                    <h1 class="text-2xl font-bold tracking-wider">PORTAL USM</h1>
                    <p class="text-sm text-blue-200">S1 Sistem Informasi - Dashboard Mahasiswa</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div id="realtimeClock" class="text-sm text-blue-200 font-medium hidden md:block"></div>
                <a href="logout.php" class="text-sm bg-red-600 hover:bg-red-700 px-4 py-2 rounded transition flex items-center gap-2" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    Keluar
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-6xl mx-auto w-full p-6">

        <?= $message ?>

        <!-- Header khusus Cetak (Print PDF) -->
        <div class="hidden print:flex border-b-2 border-gray-800 pb-6 mb-6 items-center gap-6">
            <?php if (!empty($logo_sistem)): ?>
                <img src="<?= $logo_sistem[0] ?>?v=<?= filemtime($logo_sistem[0]) ?>" alt="Logo Kampus" class="h-24 w-24 object-contain">
            <?php endif; ?>
            <div>
                <h1 class="text-2xl font-bold uppercase tracking-wider text-gray-900">Universitas Semarang</h1>
                <p class="text-base font-semibold text-gray-700">Program Studi S1 Sistem Informasi</p>
                <p class="text-sm text-gray-500 mt-1">Surat Keterangan Bukti Validasi Data Akademik Mahasiswa</p>
            </div>
        </div>

        <!-- Welcome Banner -->
        <div class="no-print bg-white rounded-xl shadow-md p-6 mb-6 border-l-4 border-blue-500 flex flex-col md:flex-row items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Selamat datang, <?= htmlspecialchars($mhs['nama_lengkap']) ?>!</h2>
                <p class="text-gray-500">Berikut adalah informasi profil dan status validasi akademik Anda saat ini.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Kolom Profil -->
            <div class="md:col-span-2 bg-white rounded-xl shadow-md p-6">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h3 class="text-lg font-semibold text-gray-800">Detail Profil Mahasiswa</h3>
                    <button onclick="openModal('modalEditProfil')" class="no-print text-sm bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                        </svg>
                        Edit / Upload Foto
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6 text-sm">
                    <div>
                        <p class="text-gray-500 mb-1">Nomor Induk Mahasiswa (NIM)</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= htmlspecialchars($mhs['nim']) ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Nama Lengkap</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= htmlspecialchars($mhs['nama_lengkap']) ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Jenis Kelamin</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= htmlspecialchars($mhs['jenis_kelamin'] ?? '-') ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Email</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= !empty($mhs['email']) ? htmlspecialchars($mhs['email']) : '-' ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">No. Handphone / WA</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= !empty($mhs['no_hp']) ? htmlspecialchars($mhs['no_hp']) : '-' ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Program Studi</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= htmlspecialchars($mhs['program_studi']) ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Fakultas</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= htmlspecialchars($mhs['fakultas']) ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Tahun Masuk</p>
                        <p class="font-medium text-gray-900 border-b pb-1"><?= htmlspecialchars($mhs['tahun_masuk']) ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 mb-1">Pas Foto</p>
                        <p class="font-medium text-gray-900 border-b pb-1">
                            <?php if (!empty($mhs['dokumen_pendukung'])): ?>
                                <a href="uploads/dokumen/<?= htmlspecialchars($mhs['dokumen_pendukung']) ?>" target="_blank" class="block mt-2">
                                    <img src="uploads/dokumen/<?= htmlspecialchars($mhs['dokumen_pendukung']) ?>" alt="Pas Foto" class="w-24 h-32 object-cover border border-gray-300 rounded shadow-sm">
                                </a>
                            <?php else: ?>
                                <span class="text-red-500">Belum Ada Pas Foto</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Kolom Status Validasi -->
            <div class="bg-white rounded-xl shadow-md p-6 h-fit">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Status Validasi</h3>
                <div class="flex flex-col items-center justify-center py-6">
                    <?php
                    $badgeColor = 'bg-gray-100 text-gray-800 border-gray-200';
                    $icon = '';
                    if ($mhs['status_validasi'] == 'Valid') {
                        $badgeColor = 'bg-green-100 text-green-800 border-green-200';
                        $icon = '<svg class="w-16 h-16 text-green-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
                    } elseif ($mhs['status_validasi'] == 'Tidak Valid') {
                        $badgeColor = 'bg-red-100 text-red-800 border-red-200';
                        $icon = '<svg class="w-16 h-16 text-red-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
                    } else {
                        $badgeColor = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                        $icon = '<svg class="w-16 h-16 text-yellow-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
                    }
                    ?>
                    <?= $icon ?>
                    <span class="px-6 py-2 text-base font-bold border rounded-full <?= $badgeColor ?> shadow-sm">
                        <?= htmlspecialchars($mhs['status_validasi']) ?>
                    </span>
                </div>

                <?php if (!empty($mhs['catatan_validasi'])): ?>
                    <div class="mt-4 p-4 bg-gray-50 rounded border text-sm relative">
                        <span class="font-semibold text-gray-700 block mb-1 text-xs uppercase tracking-wider">Catatan Admin:</span>
                        <p class="text-gray-600 italic">"<?= nl2br(htmlspecialchars($mhs['catatan_validasi'])) ?>"</p>
                    </div>
                <?php endif; ?>

                <!-- Tombol Cetak Bukti Validasi -->
                <?php if ($mhs['status_validasi'] == 'Valid'): ?>
                    <div class="mt-6 pt-4 border-t border-gray-100 text-center no-print">
                        <h4 class="text-sm font-bold text-gray-700 mb-4 uppercase tracking-wider">Pratinjau KTM</h4>
                        <div class="flex justify-center mb-6">
                            <!-- Desain Kartu KTM -->
                            <div class="ktm-card bg-white rounded-xl shadow-md overflow-hidden flex flex-col relative border border-gray-200">
                                <div class="w-full h-full relative z-10 text-left">
                                    <div class="absolute bg-gray-200 rounded border-2 border-gray-400/50 overflow-hidden"
                                        style="left: <?= $pos_foto_kiri ?>; bottom: <?= $pos_foto_bawah ?>; width: <?= $foto_lebar ?>; height: <?= $foto_tinggi ?>;">
                                        <?php if (!empty($mhs['dokumen_pendukung'])): ?>
                                            <img src="uploads/dokumen/<?= htmlspecialchars($mhs['dokumen_pendukung']) ?>" alt="Foto" class="w-full h-full object-cover object-center bg-white">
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
                                            <h5 class="text-base font-bold text-black leading-tight uppercase drop-shadow-sm"><?= htmlspecialchars($mhs['nama_lengkap']) ?></h5>
                                            <p class="text-sm font-bold text-black drop-shadow-sm"><?= htmlspecialchars($mhs['nim']) ?></p>
                                            <p class="text-xs font-bold text-black drop-shadow-sm mt-1"><?= htmlspecialchars($mhs['program_studi']) ?></p>
                                        </div>
                                    </div>

                                    <div class="absolute" style="right: <?= $pos_qr_kanan ?>; bottom: <?= $pos_qr_bawah ?>; width: <?= $qr_ukuran ?>; height: <?= $qr_ukuran ?>;">
                                        <?php $qr_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/cek_status.php?nim=" . urlencode($mhs['nim']); ?>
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
                        </div>

                        <div class="flex flex-col gap-3">
                            <button onclick="window.print()" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 px-4 rounded-md transition duration-200 flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                                Cetak Bukti Validasi
                            </button>
                            <a href="cetak_ktm.php" target="_blank" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-md transition duration-200 flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
                                </svg>
                                Cetak KTM
                            </a>
                        </div>
                        <p class="text-xs text-gray-500 mt-3">Simpan halaman ini sebagai bukti validasi atau cetak Kartu Tanda Mahasiswa (KTM) Anda.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tanda Tangan khusus Cetak (Print PDF) -->
        <div class="hidden print:block mt-12 text-right text-sm text-gray-800 mr-8">
            <p>Semarang, <?= date('d F Y') ?></p>
            <?php
            $ttd_files = glob("uploads/signature.*");
            if (!empty($ttd_files)): ?>
                <div class="my-2 inline-block w-48 text-center">
                    <img src="<?= $ttd_files[0] ?>?v=<?= filemtime($ttd_files[0]) ?>" alt="Tanda Tangan" class="h-20 object-contain inline-block mix-blend-multiply">
                </div>
            <?php else: ?>
                <p class="mt-20 border-b border-gray-400 inline-block w-48"></p>
            <?php endif; ?>
            <br>
            <p class="mt-1">Petugas Validasi Akademik</p>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-400 text-center py-4 text-xs mt-auto">
        &copy; <?= date('Y') ?> S1 Sistem Informasi - Universitas Semarang. All rights reserved.
    </footer>

    <!-- Modal Edit Profil & Upload Dokumen -->
    <div id="modalEditProfil" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-800">Ubah Profil & Pas Foto</h3>
                <button onclick="closeModal('modalEditProfil')" class="text-gray-500 hover:text-gray-700 font-bold text-xl">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profil">
                <div class="space-y-4 text-left">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($mhs['email'] ?? '') ?>" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">No. Handphone / WhatsApp</label>
                        <input type="text" name="no_hp" value="<?= htmlspecialchars($mhs['no_hp'] ?? '') ?>" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru (Opsional)</label>
                        <input type="password" name="new_password" placeholder="Kosongkan jika tidak diubah" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                    </div>
                    <div class="bg-blue-50 p-3 rounded border border-blue-100 mt-2">
                        <label class="block text-sm font-medium text-blue-900 mb-1">Upload Pas Foto Baru (Opsional)</label>
                        <input type="file" name="dokumen" accept="image/*" class="w-full border border-blue-300 rounded-md px-3 py-2 bg-white focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <p class="text-xs text-blue-700 mt-1">Mengunggah foto baru akan mengembalikan status Anda menjadi "Belum Divalidasi" (Maks: 2MB).</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closeModal('modalEditProfil')" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded-md transition">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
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
    </script>
</body>

</html>