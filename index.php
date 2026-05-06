<?php
// ==========================================
// Nama File : index.php
// Lokasi    : Root Folder (Folder Utama)
// Fungsi    : Router Utama & Pengendali Akses Halaman
// Build by  : AI dan akhmad samsudin
// ==========================================
session_start();
require_once 'config/database.php';

// Mengambil parameter halaman dari URL (contoh: index.php?p=dashboard_guru)
// Jika tidak ada parameter 'p', maka arahkan ke 'login'
$page = $_GET['p'] ?? 'login';

// Cek apakah pengguna sudah login atau belum
// Kecuali untuk halaman login itu sendiri
if (!isset($_SESSION['user_id']) && $page !== 'login') {
    header("Location: index.php?p=login");
    exit;
}

// Daftar Rute Halaman (Mapping file berdasarkan parameter 'p')
$routes = [
    // --- Autentikasi ---
    'login'           => 'views/auth/login.php',
    'logout'          => 'logout', // Ditangani khusus di bawah
    
    // --- Modul Guru ---
    'dashboard_guru'  => 'views/guru/dashboard.php',
    'penilaian'       => 'views/guru/penilaian.php',
    'materi'          => 'views/guru/materi.php',
    'bank_soal'       => 'views/guru/bank_soal.php',
    'hasil_cbt'       => 'views/guru/hasil_cbt.php',
    'siswa_manage'    => 'views/guru/siswa_manage.php', // Fitur baru: Kelola Siswa
    'soal_profiling'  => 'views/guru/soal_profiling.php', // Fitur baru: Kelola Soal Gaya Belajar
    
    // --- Modul Siswa ---
    'dashboard_siswa' => 'views/siswa/dashboard.php',
    'ruang_materi'    => 'views/siswa/ruang_materi.php',
    'lembar_cbt'      => 'views/siswa/lembar_cbt.php',
    'profiling'       => 'views/siswa/profiling.php'  // Fitur baru: Gaya Belajar
];

// Cek apakah halaman yang diminta terdaftar di sistem kita
if (array_key_exists($page, $routes)) {
    
    // Penanganan khusus Logout
    if ($page === 'logout') {
        session_destroy();
        header("Location: index.php?p=login");
        exit;
    }

    $file_path = $routes[$page];

    // Pastikan file fisik halaman tersebut benar-benar ada di server
    if (file_exists($file_path)) {
        
        // ==========================================
        // TEKNIK MASTER LAYOUT (OUTPUT BUFFERING)
        // ==========================================
        // Kita merekam isi halaman konten ke dalam memori (buffer)
        ob_start();
        include $file_path;
        $content = ob_get_clean(); // Simpan rekaman ke variabel $content
        
        // Jika sedang di halaman login, tampilkan mentah (tanpa sidebar/navbar)
        if ($page === 'login') {
            echo $content;
        } else {
            // Jika sudah login, masukkan $content ke dalam Master Kerangka Utama
            include 'views/layouts/app.php';
        }

    } else {
        // Jika file ada di rute tapi tidak ditemukan fisiknya
        echo "Error 404: File konten <b>$file_path</b> tidak ditemukan di folder views.";
    }

} else {
    // Jika parameter 'p' tidak dikenal (Halaman tidak ditemukan)
    echo "Halaman tidak ditemukan. <a href='index.php'>Kembali ke Beranda</a>";
}
?>