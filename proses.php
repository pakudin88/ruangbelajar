<?php
// ==========================================
// Nama File : proses.php
// Lokasi    : Root Folder
// Fungsi    : Pusat pengendali semua aksi form (CBT, Jurnal, Materi, Siswa)
// Build by  : AI dan akhmad samsudin
// ==========================================
session_start();
require_once 'config/database.php';

$action = $_GET['action'] ?? '';

// ==========================================
// 1. MODUL AUTENTIKASI (LOGIN)
// ==========================================
if ($action === 'login') {
    $nisn = $_POST['nisn'] ?? '';
    $pin  = $_POST['pin'] ?? '';
    $role = $_POST['role'] ?? 'siswa';

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE nisn = ? AND role = ?");
        $stmt->execute([$nisn, $role]);
        $user = $stmt->fetch();

        if ($user && $user['pin'] === $pin) {
            $_SESSION['user_id'] = $user['nisn'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['kelas']   = $user['kelas'] ?? '';
            
            $redirect = ($role === 'guru') ? 'dashboard_guru' : 'dashboard_siswa';
            header("Location: index.php?p=" . $redirect);
            exit;
        } else {
            echo "<script>alert('Login Gagal! NISN atau PIN salah.'); window.location.href='index.php?p=login';</script>";
            exit;
        }
    } catch (PDOException $e) {
        die("Error DB: " . $e->getMessage());
    }
}

// ==========================================
// 2. MODUL JURNAL KELAS (GURU)
// ==========================================
if ($action === 'simpan_jurnal') {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $jurnal_data = $_POST['jurnal'] ?? [];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO jurnal_kelas (nisn, tanggal, kehadiran, sikap) 
                               VALUES (?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE kehadiran = VALUES(kehadiran), sikap = VALUES(sikap)");
        foreach ($jurnal_data as $data) {
            $stmt->execute([$data['nisn'], $tanggal, $data['kehadiran'], $data['sikap']]);
        }
        $pdo->commit();
        echo "<script>alert('Jurnal berhasil disimpan!'); window.location.href='index.php?p=penilaian';</script>";
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Error: " . $e->getMessage());
    }
}

// ==========================================
// 3. MODUL RUANG MATERI & BUKU GURU (FOLDER SYSTEM)
// ==========================================
if ($action === 'simpan_materi') {
    $parent_id   = !empty($_POST['parent_id']) ? $_POST['parent_id'] : NULL; // Menangkap ID Folder
    $judul       = $_POST['judul'] ?? '';
    $kategori    = $_POST['kategori'] ?? 'umum';
    $deskripsi   = $_POST['deskripsi'] ?? '';
    $isi_materi  = $_POST['isi_materi'] ?? '';
    $referensi   = $_POST['referensi'] ?? '';
    $link_materi = $_POST['link_materi'] ?? '#';

    try {
        $stmt = $pdo->prepare("INSERT INTO materi_presentasi (parent_id, judul, kategori, deskripsi, isi_materi, referensi, link_materi) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$parent_id, $judul, $kategori, $deskripsi, $isi_materi, $referensi, $link_materi]);
        
        $redirect = "index.php?p=materi&tab=" . $kategori;
        if($parent_id) $redirect .= "&folder=" . $parent_id;
        
        header("Location: " . $redirect);
        exit;
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
}

if ($action === 'update_materi_lengkap') {
    $id          = $_POST['id'];
    $judul       = $_POST['judul'];
    $kategori    = $_POST['kategori'];
    $deskripsi   = $_POST['deskripsi'];
    $isi_materi  = $_POST['isi_materi']; 
    $referensi   = $_POST['referensi'];

    try {
        $stmt = $pdo->prepare("UPDATE materi_presentasi SET judul=?, kategori=?, deskripsi=?, isi_materi=?, referensi=? WHERE id=?");
        $stmt->execute([$judul, $kategori, $deskripsi, $isi_materi, $referensi, $id]);
        
        // Pengecekan kembali ke halaman yang benar
        $parent = $pdo->query("SELECT parent_id FROM materi_presentasi WHERE id = $id")->fetchColumn();
        $redirect = "index.php?p=materi&tab=" . $kategori;
        if($parent) $redirect .= "&folder=" . $parent;
        elseif(strpos($judul, 'Bab') !== false) $redirect = $_SERVER['HTTP_REFERER']; // Fallback
        
        echo "<script>alert('Modul Berhasil Diperbarui!'); window.location.href='".$redirect."';</script>";
        exit;
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
}

if ($action === 'hapus_materi') {
    $id = $_GET['id'] ?? 0;
    try {
        // Hapus Sub-bab di dalamnya terlebih dahulu jika ada (Mencegah error)
        $pdo->prepare("DELETE FROM materi_presentasi WHERE parent_id = ?")->execute([$id]);
        // Hapus folder/bab itu sendiri
        $pdo->prepare("DELETE FROM materi_presentasi WHERE id = ?")->execute([$id]);
        
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
}

// ==========================================
// 4. MODUL BANK SOAL CBT
// ==========================================
if ($action === 'simpan_soal') {
    $materi_id  = $_POST['materi_id'] ?? NULL;
    $mapel      = $_POST['mata_pelajaran'] ?? '';
    $pertanyaan = $_POST['pertanyaan'] ?? '';
    $opsi_a     = $_POST['opsi_a'] ?? '';
    $opsi_b     = $_POST['opsi_b'] ?? '';
    $opsi_c     = $_POST['opsi_c'] ?? '';
    $opsi_d     = $_POST['opsi_d'] ?? '';
    $kunci      = $_POST['jawaban_benar'] ?? 'A';

    try {
        $stmt = $pdo->prepare("INSERT INTO bank_soal (materi_id, mata_pelajaran, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$materi_id, $mapel, $pertanyaan, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $kunci]);
        header("Location: index.php?p=bank_soal");
        exit;
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
}

// ==========================================
// 5. MODUL UJIAN SISWA
// ==========================================
if ($action === 'simpan_jawaban_cbt') {
    $no_soal   = $_POST['no_soal'] ?? 1;
    $id_soal   = $_POST['id_soal'] ?? 0;
    $jawaban   = $_POST['jawaban'] ?? '';
    $materi_id = $_POST['materi_id'] ?? '';

    if (!isset($_SESSION['jawaban_cbt'])) $_SESSION['jawaban_cbt'] = [];
    if ($jawaban !== '') $_SESSION['jawaban_cbt'][$id_soal] = $jawaban;

    header("Location: index.php?p=lembar_cbt&materi_id=$materi_id&no=" . ($no_soal + 1));
    exit;
}

if ($action === 'selesai_ujian') {
    $nisn          = $_SESSION['user_id'];
    $materi_id     = $_POST['materi_id'] ?? NULL;
    $jawaban_siswa = $_SESSION['jawaban_cbt'] ?? [];

    try {
        $query_soal = "SELECT id, jawaban_benar FROM bank_soal";
        if ($materi_id) { $query_soal .= " WHERE materi_id = " . intval($materi_id); }
        
        $stmt = $pdo->query($query_soal);
        $kunci_jawaban = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $benar = 0;
        foreach ($kunci_jawaban as $id => $kunci) {
            if (($jawaban_siswa[$id] ?? '') === $kunci) $benar++;
        }

        $total_soal = count($kunci_jawaban);
        $score = ($total_soal > 0) ? round(($benar / $total_soal) * 100) : 0;

        $stmt_attempt = $pdo->prepare("SELECT COUNT(*) FROM results WHERE nisn = ? AND materi_id = ?");
        $stmt_attempt->execute([$nisn, $materi_id]);
        $attempt = $stmt_attempt->fetchColumn() + 1;

        $stmt_insert = $pdo->prepare("INSERT INTO results (nisn, materi_id, score, attempt) VALUES (?, ?, ?, ?)");
        $stmt_insert->execute([$nisn, $materi_id, $score, $attempt]);

        unset($_SESSION['jawaban_cbt']);
        echo "<script>alert('Ujian Bab Selesai! Skor: $score'); window.location.href='index.php?p=dashboard_siswa';</script>";
        exit;
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
}

// ==========================================
// 6. MODUL MANAJEMEN SISWA
// ==========================================
if ($action === 'tambah_siswa') {
    $nisn = $_POST['nisn']; $nama = $_POST['nama']; $kelas = $_POST['kelas']; $pin = $_POST['pin'];
    try {
        $stmt = $pdo->prepare("INSERT INTO users (nisn, nama, pin, role, kelas) VALUES (?, ?, ?, 'siswa', ?) ON DUPLICATE KEY UPDATE nama=VALUES(nama), kelas=VALUES(kelas), pin=VALUES(pin)");
        $stmt->execute([$nisn, $nama, $pin, $kelas]);
        header("Location: index.php?p=siswa_manage");
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
    exit;
}

if ($action === 'hapus_siswa') {
    $nisn = $_GET['nisn'] ?? '';
    try {
        $pdo->prepare("DELETE FROM users WHERE nisn = ? AND role = 'siswa'")->execute([$nisn]);
        header("Location: index.php?p=siswa_manage");
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
    exit;
}

if ($action === 'export_siswa') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=Data_Siswa_'.date('Ymd').'.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['NISN', 'NAMA', 'KELAS', 'GAYA BELAJAR']);
    $stmt = $pdo->query("SELECT nisn, nama, kelas, gaya_belajar FROM users WHERE role = 'siswa' ORDER BY kelas ASC");
    while ($row = $stmt->fetch()) fputcsv($output, $row);
    fclose($output);
    exit;
}

if ($action === 'import_siswa') {
    if (isset($_FILES['file_siswa']['tmp_name'])) {
        $handle = fopen($_FILES['file_siswa']['tmp_name'], "r");
        fgetcsv($handle); 
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO users (nisn, nama, pin, kelas, role) VALUES (?, ?, ?, ?, 'siswa') ON DUPLICATE KEY UPDATE nama=VALUES(nama), kelas=VALUES(kelas)");
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (count($data) >= 4) $stmt->execute([$data[0], $data[1], $data[2], $data[3]]);
        }
        $pdo->commit();
        echo "<script>alert('Impor Berhasil!'); window.location.href='index.php?p=siswa_manage';</script>";
    }
    exit;
}

if ($action === 'download_format') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=format_siswa.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['nisn', 'nama', 'pin', 'kelas']);
    fputcsv($output, ['1234567890', 'Nama Siswa', '123', '8A']);
    fclose($output);
    exit;
}

// ==========================================
// 7. MODUL PROFILING
// ==========================================
if ($action === 'simpan_profiling') {
    $gaya = $_POST['gaya'] ?? '';
    try {
        $pdo->prepare("UPDATE users SET gaya_belajar = ? WHERE nisn = ?")->execute([$gaya, $_SESSION['user_id']]);
        echo "<script>alert('Profil Berhasil Diperbarui!'); window.location.href='index.php?p=dashboard_siswa';</script>";
    } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
    exit;
}
?>