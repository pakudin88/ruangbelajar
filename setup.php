<?php
// --- Skrip Instalasi Struktur Folder & File MVC ---
// Jalankan file ini sekali saja melalui browser

echo "<h3>Memulai proses pembuatan struktur aplikasi...</h3>";

// 1. Daftar folder utama dan sub-folder
$folders = [
    'config',
    'assets/css',
    'assets/js',
    'assets/images',
    'data',
    'views/auth',
    'views/guru',
    'views/siswa',
    'views/layouts'
];

// 2. Daftar file lengkap dengan kerangka kode dasar (Template)
$files = [
    // --- Inti Aplikasi ---
    'config/database.php' => "<?php\n// Gunakan PDO untuk koneksi database\n\$host = 'localhost';\n\$db = 'db_sekolah';\n\$user = 'root';\n\$pass = '';\n",
    'index.php' => "<?php\n// File Router Utama (Pintu Masuk)\nrequire_once 'config/database.php';\n\$page = \$_GET['p'] ?? 'login';\n\n// Logika include halaman berdasarkan \$page ada di sini...\n",
    'proses.php' => "<?php\n// Menangani semua request POST (Submit Ujian, Simpan Nilai, dll)\nsession_start();\n",
    'data/bank_soal.php' => "<?php\n// Array data bank soal dipindahkan ke sini agar index.php lebih bersih\n\$bankSoal = [];\n",

    // --- Layout Global ---
    'views/layouts/header.php' => "<!DOCTYPE html>\n<html lang=\"id\">\n<head>\n    <meta charset=\"UTF-8\">\n    <title>Aplikasi Belajar</title>\n    \n</head>\n<body class=\"bg-slate-50\">\n",
    'views/layouts/footer.php' => "    \n</body>\n</html>",

    // --- Autentikasi ---
    'views/auth/login.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>",

    // --- Modul Guru ---
    'views/guru/dashboard.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>",
    'views/guru/penilaian.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>",
    'views/guru/materi.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>",

    // --- Modul Siswa ---
    'views/siswa/dashboard.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>",
    'views/siswa/ruang_materi.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>",
    'views/siswa/lembar_cbt.php' => "<?php include 'views/layouts/header.php'; ?>\n\n<?php include 'views/layouts/footer.php'; ?>"
];

// Eksekusi pembuatan folder
foreach ($folders as $folder) {
    if (!file_exists($folder)) {
        if (mkdir($folder, 0777, true)) {
            echo "✅ Folder <b>$folder</b> berhasil dibuat.<br>";
        } else {
            echo "❌ Gagal membuat folder <b>$folder</b>.<br>";
        }
    } else {
        echo "⚠️ Folder <b>$folder</b> sudah ada.<br>";
    }
}

echo "<hr>";

// Eksekusi pembuatan file
foreach ($files as $filepath => $content) {
    if (!file_exists($filepath)) {
        if (file_put_contents($filepath, $content) !== false) {
            echo "📄 File <b>$filepath</b> berhasil disiapkan.<br>";
        } else {
            echo "❌ Gagal menyiapkan file <b>$filepath</b>.<br>";
        }
    } else {
        echo "⚠️ File <b>$filepath</b> sudah ada.<br>";
    }
}

echo "<hr>";
echo "<h3>Selesai! Struktur MVP sudah siap dikoding.</h3>";
?>