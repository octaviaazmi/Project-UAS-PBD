<?php
// ===========================================
// NAMA FILE: get_detail_pengadaan.php (REVISI FINAL - LOGIKA "CICIL")
// ===========================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
header('Content-Type: application/json'); // Pastikan header ini ada di paling atas

// Check if logged in & Super Admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['nama_role'] !== 'Super Admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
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
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if (isset($_GET['id'])) {
    $idpengadaan = $_GET['id'];
    
    try {
        // 1. Ambil detail pesanan dari VIEW (VIEW-mu sudah benar)
        $stmt = $pdo->prepare("SELECT * FROM v_detail_pengadaan_lengkap WHERE idpengadaan = ?");
        $stmt->execute([$idpengadaan]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $items_with_sisa = [];
        
        // =================================================================
        // INI ADALAH LOGIKA BARU UNTUK MENGHITUNG SISA (POIN #8)
        // =================================================================
        foreach ($items as $item) {
            // 2. Untuk setiap barang, panggil FUNCTION dan cek sisanya
            // (Pastikan FUNCTION fn_GetSisaPesanan sudah ada di DB-mu)
            $stmt_sisa = $pdo->prepare("SELECT fn_GetSisaPesanan(?, ?) AS sisa_pesanan");
            $stmt_sisa->execute([$idpengadaan, $item['idbarang']]);
            $sisa_data = $stmt_sisa->fetch(PDO::FETCH_ASSOC);
            
            // 3. Tambahkan data 'jumlah_sisa' ke array
            $item['jumlah_sisa'] = $sisa_data ? $sisa_data['sisa_pesanan'] : $item['jumlah'];
            
            // 4. Hanya kirim barang yang sisanya MASIH ADA
            if ($item['jumlah_sisa'] > 0) {
                $items_with_sisa[] = $item;
            }
        }
        // =================================================================
        
        if (!empty($items_with_sisa)) {
            echo json_encode(['success' => true, 'items' => $items_with_sisa]);
        } else {
            // Jika $items_with_sisa kosong, berarti semua barang sudah lunas
            echo json_encode(['success' => false, 'message' => 'Semua barang di PO ini sudah diterima lunas.']);
        }

    } catch (Exception $e) {
         echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'ID tidak diberikan']);
}
?>