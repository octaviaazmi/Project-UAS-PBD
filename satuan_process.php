<!-- 
===========================================
NAMA FILE: satuan_process.php (FILE BARU)
===========================================
Proses Tambah, Edit, Hapus Satuan (PDO)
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

// Logika untuk POST (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'];
    $nama_satuan = $_POST['nama_satuan'];
    $status = intval($_POST['status']); // Ambil status

    try {
        if ($aksi == 'tambah') {
            $sql = "INSERT INTO satuan (nama_satuan, status) VALUES (?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama_satuan, $status]);
            $_SESSION['success_message'] = "Satuan baru berhasil ditambahkan!";

        } elseif ($aksi == 'edit') {
            $idsatuan = intval($_POST['idsatuan']);
            $sql = "UPDATE satuan SET nama_satuan = ?, status = ? WHERE idsatuan = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama_satuan, $status, $idsatuan]);
            $_SESSION['success_message'] = "Satuan berhasil diperbarui!";
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
}

// Logika untuk GET (Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $id = intval($_GET['id']);

    // Keamanan: Jangan biarkan 'Pcs' (ID 1) dihapus!
    if ($id > 1) {
        try {
            // Constraint-nya adalah ON DELETE SET NULL, jadi ini aman
            $sql = "DELETE FROM satuan WHERE idsatuan = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Satuan berhasil dihapus.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Error: Satuan default 'Pcs' (ID:1) tidak boleh dihapus!";
    }
}

// Kembalikan ke halaman satuan
header('Location: satuan.php');
exit;
?>