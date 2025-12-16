<!-- 
===========================================
NAMA FILE: penerimaan_process.php (REVISI - ALUR CICIL)
===========================================
Proses Langkah 1: Buat "header" penerimaan (PDO)
dan redirect ke halaman input detail
===========================================
-->
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Check if logged in & Super Admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['nama_role'] !== 'Super Admin') {
    header('Location: dashboard.php');
    exit;
}

// Database connection (PDO - Sesuai kodemu)
$host = 'localhost';
$db = 'db_uts';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Ambil data dari form `penerimaan.php`
    $idpengadaan = $_POST['idpengadaan'];
    $catatan = !empty($_POST['catatan']) ? $_POST['catatan'] : NULL; // Ambil catatan, jadikan NULL jika kosong
    $iduser = $_SESSION['iduser'];

    // Validasi sederhana
    if (empty($idpengadaan)) {
        $_SESSION['error_message'] = "Error: Anda harus memilih PO.";
        header('Location: penerimaan.php');
        exit;
    }

    try {
        // Mulai Transaksi Database
        $pdo->beginTransaction();

        // 1. Insert header penerimaan (amplop)
        // Status 'P' = Proses (sesuai Poin #6 & #8)
        $sql = "INSERT INTO penerimaan (idpengadaan, iduser, status, catatan, created_at) 
                VALUES (?, ?, 'P', ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idpengadaan, $iduser, $catatan]);
        
        // 2. Ambil ID penerimaan yang BARU saja dibuat
        $idpenerimaan = $pdo->lastInsertId();

        // 3. Selesai! Simpan perubahan
        $pdo->commit();

        // 4. Redirect ke halaman input detail (Langkah 2)
        // Kirim ID Penerimaan BARU dan ID Pengadaan ASLI via URL
        header("Location: penerimaan_input_detail.php?id_penerimaan=$idpenerimaan&id_pengadaan=$idpengadaan");
        exit;

    } catch(Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: penerimaan.php');
        exit;
    }
} else {
    // Jika diakses langsung tanpa POST, tendang balik
    header('Location: penerimaan.php');
    exit;
}
?>