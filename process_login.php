<?php
/* ===========================================
NAMA FILE: process_login.php (REVISI FINAL - TANPA HASH & KIRIM JSON)
===========================================
- Menggunakan koneksi PDO (koneksi_pdo.php)
- Menggunakan perbandingan (==) biasa (SESUAI PERMINTAANMU)
- MENGEMBALIKAN JSON (sesuai harapan login.php)
===========================================
*/
session_start();

// Mengatur header sebagai JSON
header('Content-Type: application/json');

// Panggil koneksi PDO
include 'koneksi_pdo.php'; 

// Cek jika user sudah login (sebenarnya tidak perlu di sini, tapi oke)
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    echo json_encode(['success' => true, 'message' => 'Sudah login.']);
    exit;
}

// Pastikan ada data POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['success' => false, 'message' => 'Metode request salah.']);
    exit;
}

$username = $_POST['username'];
$password = $_POST['password']; // Ini 'superadmin123' (teks biasa)

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Username dan password wajib diisi.']);
    exit();
}

try {
    $query = "SELECT u.iduser, u.username, u.password, r.nama_role 
              FROM user u 
              JOIN role r ON u.idrole = r.idrole 
              WHERE u.username = ?";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([$username]);
    
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        
        // =========================================================
        // LOGIKA PERBANDINGAN TEKS BIASA (SESUAI PERMINTAANMU)
        // =========================================================
        if ($password == $row['password']) {
            // JIKA BERHASIL:
            // PHP membandingkan: 'superadmin123' == 'superadmin123' (BENAR)
            
            // Set session sesuai standar file barumu
            session_regenerate_id(true); 
            $_SESSION['logged_in'] = true; 
            $_SESSION['iduser'] = $row['iduser'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['nama_role'] = $row['nama_role'];
            
            // KIRIM BALASAN SUKSES (JSON)
            echo json_encode(['success' => true]);
            exit();
        }
    }

    // Jika username tidak ditemukan ATAU password (==) GAGAL
    echo json_encode(['success' => false, 'message' => 'Username atau password salah.']);
    exit();

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit();
}
?>