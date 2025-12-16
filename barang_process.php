<!-- 
===========================================
NAMA FILE: barang_process.php (FILE BARU)
===========================================
Proses Tambah, Edit, dan Hapus (Soft Delete)
===========================================
-->
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Check if logged in & Super Admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['nama_role'] !== 'Super Admin') {
    $_SESSION['error_message'] = "Akses ditolak!";
    header('Location: dashboard.php');
    exit;
}

// Database connection (PDO)
$host = 'localhost'; $db = 'db_uts'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) { die("Connection failed: " . $e->getMessage()); }

// Logika untuk POST (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'];
    $nama = $_POST['nama'];
    $jenis = $_POST['jenis'];
    $idsatuan = $_POST['idsatuan'];
    $harga = $_POST['harga'];
    $status = intval($_POST['status']);

    try {
        if ($aksi == 'create') {
            $sql = "INSERT INTO barang (jenis, nama, idsatuan, harga, status) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$jenis, $nama, $idsatuan, $harga, $status]);
            $_SESSION['success_message'] = "Barang baru berhasil ditambahkan!";

        } elseif ($aksi == 'update') {
            $idbarang = intval($_POST['idbarang']);
            $sql = "UPDATE barang SET jenis = ?, nama = ?, idsatuan = ?, harga = ?, status = ? WHERE idbarang = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$jenis, $nama, $idsatuan, $harga, $status, $idbarang]);
            $_SESSION['success_message'] = "Barang berhasil diperbarui!";
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
}

// Logika untuk GET (Hapus / Soft Delete)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $id = intval($_GET['id']);

    try {
        // ===============================================
        // LOGIKA SOFT DELETE (POIN #7)
        // Kita UPDATE status, bukan DELETE
        // ===============================================
        $sql = "UPDATE barang SET status = 0 WHERE idbarang = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $_SESSION['success_message'] = "Barang berhasil dinonaktifkan (dihapus).";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
}

// Kembalikan ke halaman barang
header('Location: barang.php');
exit;
?>