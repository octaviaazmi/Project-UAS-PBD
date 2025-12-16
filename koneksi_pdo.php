<?php
/* ===========================================
NAMA FILE: koneksi_pdo.php (WAJIB)
===========================================
Koneksi PDO yang akan dipakai oleh SEMUA file
===========================================
*/
$host = 'localhost';
$db = 'db_uts';
$user = 'root';
$pass = ''; // Sesuaikan jika XAMPP-mu ada password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // $pdo akan otomatis tersedia di file yang include ini
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Jika koneksi gagal, tampilkan error
     die("Koneksi database gagal: " . $e->getMessage());
}
?>