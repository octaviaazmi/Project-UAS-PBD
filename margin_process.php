<!-- 
===========================================
NAMA FILE: margin_process.php (FILE BARU)
===========================================
Proses memanggil Stored Procedure `sp_SetMarginAktif`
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

// Logika untuk POST (Set Margin Baru)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $persen = $_POST['persen'];
    $iduser = $_SESSION['iduser'];

    if (empty($persen) || !is_numeric($persen) || $persen <= 0) {
        $_SESSION['error_message'] = "Error: Persentase harus angka positif!";
        header('Location: margin.php');
        exit;
    }

    try {
        // =========================================================
        // INI ADALAH LOGIKA UTAMANYA (MEMANGGIL STORED PROCEDURE)
        // =========================================================
        $sql = "CALL sp_SetMarginAktif(?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$persen, $iduser]);
        // =========================================================
        
        $_SESSION['success_message'] = "Margin baru $persen% berhasil diaktifkan!";

    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
}

// Kembalikan ke halaman margin
header('Location: margin.php');
exit;
?>