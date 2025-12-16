<!-- 
===========================================
NAMA FILE: pengadaan_process.php (REVISI FINAL - Pakai Stored Procedure)
===========================================
- Memanggil SP `sp_TambahDetailPengadaan` (Poin #3)
- Memicu TRIGGER `trg_after_detail_pengadaan_insert` (Poin #4 & PPN 10%)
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
    
    // Ambil data dari form
    $idvendor = $_POST['idvendor'];
    $items = json_decode($_POST['items'], true);
    $iduser = $_SESSION['iduser'];

    // Validasi sederhana
    if (empty($idvendor) || empty($items)) {
        $_SESSION['error_message'] = "Vendor dan minimal 1 barang wajib diisi!";
        header('Location: pengadaan.php');
        exit;
    }

    try {
        // Mulai Transaksi Database
        $pdo->beginTransaction();

        // 1. Insert header pengadaan (amplop)
        // Kita tidak perlu kirim total, karena TRIGGER akan menghitungnya
        $sql_header = "INSERT INTO pengadaan (timestamp, iduser, status, idvendor) 
                       VALUES (NOW(), ?, 'P', ?)";
        $stmt_header = $pdo->prepare($sql_header);
        $stmt_header->execute([$iduser, $idvendor]);
        
        // Ambil ID pengadaan yang BARU saja dibuat
        $idpengadaan = $pdo->lastInsertId();

        // 2. Insert detail pengadaan (isi amplop)
        // ==================================================================
        // REVISI: Menggunakan Stored Procedure (Poin #3)
        // ==================================================================
        $sql_detail = "CALL sp_TambahDetailPengadaan(?, ?, ?, ?)";
        $stmt_detail = $pdo->prepare($sql_detail);
        
        foreach ($items as $item) {
            // Saat SP ini dieksekusi:
            // 1. SP akan `INSERT` ke `detail_pengadaan`
            // 2. `trg_before_...` akan hitung sub_total per barang (Poin #4)
            // 3. `trg_after_...` akan hitung total (termasuk PPN 10%) dan UPDATE header `pengadaan` (Poin #4)
            $stmt_detail->execute([
                $idpengadaan, 
                $item['idbarang'], 
                $item['jumlah'], 
                $item['harga']
            ]);
        }
        // ==================================================================

        // 3. Selesai! Simpan semua perubahan
        $pdo->commit();

        $_SESSION['success_message'] = "Pengadaan berhasil dibuat! ID: #$idpengadaan (Total dihitung otomatis oleh Trigger)";
        header('Location: pengadaan.php');
        exit;

    } catch(PDOException $e) {
        // Rollback on error
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: pengadaan.php');
        exit;
    }
} else {
    // Jika diakses langsung tanpa POST
    header('Location: pengadaan.php');
    exit;
}
?>