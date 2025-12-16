<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

include 'koneksi_pdo.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $items = json_decode($_POST['items'], true);
    $iduser = $_SESSION['iduser'];

    if (empty($items)) {
        $_SESSION['error_message'] = "Keranjang belanja kosong!";
        header('Location: penjualan.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Ambil ID Margin Aktif
        $stmt_margin = $pdo->query("SELECT idmargin_penjualan FROM v_aktif_margin LIMIT 1");
        $idmargin = $stmt_margin->fetchColumn();
        if (!$idmargin) {
            // Fallback jika tidak ada margin aktif (mencegah error)
            // Tapi idealnya harus ada. Kita ambil yang terakhir dibuat.
            $stmt_fallback = $pdo->query("SELECT idmargin_penjualan FROM margin_penjualan ORDER BY idmargin_penjualan DESC LIMIT 1");
            $idmargin = $stmt_fallback->fetchColumn();
        }

        // 2. Hitung Total di PHP (PENGGANTI TRIGGER)
        $subtotal_nilai = 0;
        foreach ($items as $item) {
            $subtotal_nilai += $item['harga_jual'] * $item['jumlah'];
        }
        
        $ppn = round($subtotal_nilai * 0.10); // PPN 10%
        $total_nilai = $subtotal_nilai + $ppn;

        // 3. Insert Header Penjualan (LENGKAP DENGAN TOTAL)
        $sql_header = "INSERT INTO penjualan (created_at, subtotal_nilai, ppn, total_nilai, iduser, idmargin_penjualan) 
                       VALUES (NOW(), ?, ?, ?, ?, ?)";
        $stmt_header = $pdo->prepare($sql_header);
        $stmt_header->execute([$subtotal_nilai, $ppn, $total_nilai, $iduser, $idmargin]);
        $idpenjualan = $pdo->lastInsertId();

        // 4. Insert Detail Penjualan
        $sql_detail = "INSERT INTO detail_penjualan (idpenjualan, idbarang, jumlah, harga_satuan, subtotal) 
                       VALUES (?, ?, ?, ?, ?)";
        $stmt_detail = $pdo->prepare($sql_detail);
        
        foreach ($items as $item) {
            $subtotal_item = $item['harga_jual'] * $item['jumlah'];
            $stmt_detail->execute([
                $idpenjualan, 
                $item['idbarang'], 
                $item['jumlah'], 
                $item['harga_jual'],
                $subtotal_item
            ]);
        }

        $pdo->commit();
        $_SESSION['success_message'] = "Penjualan #$idpenjualan berhasil disimpan!";
        header('Location: penjualan.php');
        exit;

    } catch(Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Gagal: " . $e->getMessage();
        header('Location: penjualan.php');
        exit;
    }
}
?>