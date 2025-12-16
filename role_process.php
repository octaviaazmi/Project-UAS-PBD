<!-- 
===========================================
NAMA FILE: role_process.php
===========================================
Proses Tambah, Edit, Hapus Role (PDO)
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
    $nama_role = $_POST['nama_role'];

    try {
        if ($aksi == 'tambah') {
            $sql = "INSERT INTO role (nama_role) VALUES (?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama_role]);
            $_SESSION['success_message'] = "Role baru berhasil ditambahkan!";

        } elseif ($aksi == 'edit') {
            $idrole = $_POST['idrole'];
            $sql = "UPDATE role SET nama_role = ? WHERE idrole = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nama_role, $idrole]);
            $_SESSION['success_message'] = "Role berhasil diperbarui!";
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
}

// Logika untuk GET (Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $idrole = $_GET['id'];

    // Keamanan: Jangan biarkan Super Admin (1) dan Admin (2) dihapus!
    if ($idrole > 2) {
        try {
            $sql = "DELETE FROM role WHERE idrole = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$idrole]);
            $_SESSION['success_message'] = "Role berhasil dihapus.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "Error: Role default (Super Admin / Admin) tidak boleh dihapus!";
    }
}

// Kembalikan ke halaman role
header('Location: role.php');
exit;
?>