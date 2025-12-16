<!-- 
===========================================
NAMA FILE: penerimaan_detail_process.php (REVISI FINAL - LOGIKA MANUAL)
===========================================
- Trigger DB TIDAK LAGI mengubah status PO otomatis.
- PHP yang menentukan kapan PO jadi 'Selesai' (hanya saat klik Finalisasi).
===========================================
-->
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['nama_role'] !== 'Super Admin') {
    header('Location: dashboard.php');
    exit;
}

// Koneksi PDO
$host = 'localhost'; $db = 'db_uts'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) { die("Connection failed: " . $e->getMessage()); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $idpenerimaan = intval($_POST['idpenerimaan']);
    $idpengadaan = intval($_POST['idpengadaan']);
    $catatan = $_POST['catatan'];
    $aksi = $_POST['aksi']; // 'simpan_cicilan' atau 'finalisasi'

    $idbarang_array = $_POST['idbarang'];
    $jumlah_terima_array = $_POST['jumlah_terima'];
    $harga_satuan_array = $_POST['harga_satuan'];
    
    try {
        $pdo->beginTransaction();

        // 1. Update catatan
        $stmt_update_catatan = $pdo->prepare("UPDATE penerimaan SET catatan = ? WHERE idpenerimaan = ?");
        $stmt_update_catatan->execute([$catatan, $idpenerimaan]);

        // 2. Insert barang (Trigger DB akan update kartu_stok, TAPI TIDAK update status PO)
        $sql_detail = "INSERT INTO detail_penerimaan (idpenerimaan, idbarang, jumlah_terima, harga_satuan_terima) 
                       VALUES (?, ?, ?, ?)";
        $stmt_detail = $pdo->prepare($sql_detail);

        $total_masuk = 0;
        for ($i = 0; $i < count($idbarang_array); $i++) {
            $jumlah = intval($jumlah_terima_array[$i]);
            if ($jumlah > 0) {
                $idbarang = intval($idbarang_array[$i]);
                $harga = !empty($harga_satuan_array[$i]) ? intval($harga_satuan_array[$i]) : NULL;
                
                $stmt_detail->execute([$idpenerimaan, $idbarang, $jumlah, $harga]);
                $total_masuk++;
            }
        }

        if ($total_masuk == 0) {
             // Boleh 0 jika cuma update catatan
        }

        // ============================================================
        // INI LOGIKA KUNCI YANG KAMU MAU
        // ============================================================
        
        if ($aksi == 'finalisasi') {
            // Jika user KLIK FINALISASI:
            // 1. Cek apakah barang sudah lunas semua?
            $stmt_cek = $pdo->prepare("SELECT SUM(fn_GetSisaPesanan(?, idbarang)) FROM detail_pengadaan WHERE idpengadaan = ?");
            $stmt_cek->execute([$idpengadaan, $idpengadaan]);
            $sisa = $stmt_cek->fetchColumn();
            
            if ($sisa > 0) {
                throw new Exception("Gagal Finalisasi! Masih ada $sisa barang yang belum diterima.");
            }
            
            // 2. Jika lunas, Update status jadi 'S' (Selesai)
            $pdo->prepare("UPDATE pengadaan SET status = 'S' WHERE idpengadaan = ?")->execute([$idpengadaan]);
            $pdo->prepare("UPDATE penerimaan SET status = 'S' WHERE idpenerimaan = ?")->execute([$idpenerimaan]);
            
            $msg = "Penerimaan #$idpenerimaan difinalisasi. PO #$idpengadaan DITUTUP (Selesai).";
            
        } else {
            // Jika user KLIK SIMPAN CICILAN:
            // BIARKAN status tetap 'P' (Pending/Proses), meskipun barang sudah lunas.
            // User harus klik "Finalisasi" nanti untuk menutupnya.
            $msg = "Cicilan disimpan. Status PO tetap 'Proses' (Pending).";
        }

        $pdo->commit();
        $_SESSION['success_message'] = $msg;
        header('Location: penerimaan.php');
        exit;

    } catch(Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Gagal: " . $e->getMessage();
        header("Location: penerimaan_input_detail.php?id_penerimaan=$idpenerimaan&id_pengadaan=$idpengadaan");
        exit;
    }
}
?>