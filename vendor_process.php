<!-- 
===========================================
NAMA FILE: vendor_process.php
===========================================
Backend untuk proses Create & Update vendor
DILARANG pakai query builder!
===========================================
-->

<?php
session_start();

// Check if logged in & Super Admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['nama_role'] !== 'Super Admin') {
    header('Location: dashboard.php');
    exit;
}

// Database connection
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
    $action = $_POST['action'];
    $nama_vendor = $_POST['nama_vendor'];
    $badan_hukum = $_POST['badan_hukum'];
    $status = $_POST['status'];

    try {
        if ($action === 'create') {
            // INSERT - Create new vendor
            $sql = "INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama_vendor, $badan_hukum, $status]);
            
            $_SESSION['success_message'] = "Vendor berhasil ditambahkan!";
        } 
        elseif ($action === 'update') {
            // UPDATE - Edit existing vendor
            $idvendor = $_POST['idvendor'];
            $sql = "UPDATE vendor SET nama_vendor = ?, badan_hukum = ?, status = ? WHERE idvendor = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama_vendor, $badan_hukum, $status, $idvendor]);
            
            $_SESSION['success_message'] = "Vendor berhasil diupdate!";
        }

        header('Location: vendor.php');
        exit;
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: vendor.php');
        exit;
    }
} else {
    header('Location: vendor.php');
    exit;
}
?>