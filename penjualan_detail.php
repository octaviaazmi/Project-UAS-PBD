<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Cek Login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }

// Cek Parameter ID
if (!isset($_GET['id'])) { header('Location: penjualan.php'); exit; }
$idpenjualan = intval($_GET['id']);

// Koneksi Database
$host = 'localhost'; $db = 'db_uts'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) { die("Connection failed: " . $e->getMessage()); }

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

// 1. Ambil Header Penjualan (dari VIEW v_riwayat_penjualan)
$stmt = $pdo->prepare("SELECT * FROM v_riwayat_penjualan WHERE idpenjualan = ?");
$stmt->execute([$idpenjualan]);
$penjualan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$penjualan) {
    $_SESSION['error_message'] = "Data penjualan tidak ditemukan.";
    header('Location: penjualan.php');
    exit;
}

// 2. Ambil Detail Barang (dari VIEW v_detail_penjualan_lengkap)
$stmt_detail = $pdo->prepare("SELECT * FROM v_detail_penjualan_lengkap WHERE idpenjualan = ?");
$stmt_detail->execute([$idpenjualan]);
$detail_items = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan #<?php echo $idpenjualan; ?> - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        
        /* Layout & Sidebar */
        .sidebar { position: fixed; left: 0; top: 0; width: 280px; height: 100vh; background: rgba(255, 255, 255, 0.98); box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1); padding: 30px 0; z-index: 1000; overflow-y: auto; }
        .logo-section { padding: 0 30px 30px; border-bottom: 2px solid #f0f0f0; text-align: center; }
        .logo-icon { font-size: 48px; margin-bottom: 10px; }
        .logo-section h2 { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 24px; margin-bottom: 5px; }
        .logo-section p { color: #999; font-size: 12px; }
        .user-info { padding: 20px 30px; background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%); margin: 20px 0; }
        .user-info .avatar { width: 50px; height: 50px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 15px; }
        .user-info .name { font-weight: 600; color: #333; font-size: 16px; margin-bottom: 5px; }
        .user-info .role { color: white; font-size: 12px; font-weight: 500; padding: 4px 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; display: inline-block; }
        .menu { padding: 10px 0; }
        .menu-section-title { padding: 15px 30px 10px; color: #999; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .menu-item { padding: 15px 30px; color: #666; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; font-size: 14px; }
        .menu-item:hover { background: linear-gradient(90deg, rgba(102, 126, 234, 0.1) 0%, transparent 100%); color: #667eea; border-left: 4px solid #667eea; padding-left: 26px; }
        .menu-item.active { background: linear-gradient(90deg, rgba(102, 126, 234, 0.15) 0%, transparent 100%); color: #667eea; border-left: 4px solid #667eea; padding-left: 26px; font-weight: 600; }
        .menu-item .icon { font-size: 20px; width: 25px; text-align: center; }
        
        .main-content { margin-left: 280px; padding: 30px; min-height: 100vh; }
        .top-bar { background: rgba(255, 255, 255, 0.95); padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        .top-bar h1 { color: #333; font-size: 28px; }
        .breadcrumb { color: #999; font-size: 14px; margin-top: 5px; }
        .breadcrumb a { color: #667eea; text-decoration: none; }
        .btn-logout { padding: 10px 25px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; text-decoration: none; }
        .btn-logout:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(245, 87, 108, 0.4); }

        /* Content Card */
        .content-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); max-width: 900px; margin: 0 auto; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0; }
        .card-header h2 { color: #333; font-size: 24px; }

        /* Detail Info */
        .detail-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 25px; display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-row { display: flex; flex-direction: column; }
        .info-label { color: #666; font-weight: 500; font-size: 13px; margin-bottom: 4px; }
        .info-value { font-weight: 600; color: #333; font-size: 16px; }

        /* Table */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        thead th { padding: 15px; text-align: left; color: white; font-weight: 600; font-size: 14px; }
        tbody tr { border-bottom: 1px solid #f0f0f0; }
        tbody tr:hover { background: #f8f9fa; }
        tbody td { padding: 15px; color: #333; font-size: 14px; }
        .text-right { text-align: right; }
        
        /* Footer Table */
        tfoot tr { background: #f8f9fa; }
        tfoot td { padding: 15px; border-top: 1px solid #ddd; }

        /* Buttons */
        .btn-back { padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-back:hover { background: #5a6268; }
        .btn-print { padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; margin-left: 10px; }
        .btn-print:hover { background: #218838; }

        /* Print Mode */
        @media print {
            body { background: white; padding: 0; }
            .sidebar, .top-bar, .btn-back, .btn-print { display: none; }
            .main-content { margin: 0; padding: 0; }
            .content-card { box-shadow: none; border: 1px solid #ddd; width: 100%; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo-section">
            <div class="logo-icon">📦</div>
            <h2>InventoryPro</h2>
            <p>Management System v1.0</p>
        </div>
        <div class="user-info">
             <div class="avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
             <div class="name"><?php echo htmlspecialchars($username); ?></div>
             <div class="role"><?php echo htmlspecialchars($role); ?></div>
        </div>
        <div class="menu">
            <div class="menu-section-title">📊 MAIN MENU</div>
            <a href="dashboard.php" class="menu-item">
                <span class="icon">🏠</span>
                <span>Dashboard</span>
            </a>
            <a href="penjualan.php" class="menu-item active">
                <span class="icon">💰</span>
                <span>Penjualan</span>
            </a>
        </div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h1>👁️ Detail Transaksi</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / <a href="penjualan.php">Penjualan</a> / Detail
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h2>Struk Penjualan #<?php echo $idpenjualan; ?></h2>
                <div>
                    <a href="penjualan.php" class="btn-back">⬅️ Kembali</a>
                    <button onclick="window.print()" class="btn-print">🖨️ Print Struk</button>
                </div>
            </div>
            
            <div class="detail-info">
                <div class="info-row">
                    <span class="info-label">Tanggal Transaksi:</span>
                    <span class="info-value"><?php echo date('d F Y, H:i', strtotime($penjualan['tanggal_penjualan'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Kasir:</span>
                    <span class="info-value"><?php echo htmlspecialchars($penjualan['nama_kasir']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Margin Keuntungan:</span>
                    <span class="info-value"><?php echo number_format($penjualan['margin_digunakan'], 1); ?>%</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status:</span>
                    <span class="info-value" style="color: #28a745;">Lunas</span>
                </div>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Satuan</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detail_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                            <td><?php echo htmlspecialchars($item['nama_satuan']); ?></td>
                            <td class="text-right">Rp <?php echo number_format($item['harga_jual_satuan'], 0, ',', '.'); ?></td>
                            <td class="text-right"><?php echo number_format($item['jumlah']); ?></td>
                            <td class="text-right">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-right">Subtotal</td>
                            <td class="text-right">Rp <?php echo number_format($penjualan['subtotal_nilai'], 0, ',', '.'); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-right">PPN (10%)</td>
                            <td class="text-right">Rp <?php echo number_format($penjualan['ppn'], 0, ',', '.'); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-right" style="font-size: 18px; color: #667eea;"><strong>TOTAL BAYAR</strong></td>
                            <td class="text-right" style="font-size: 18px; color: #667eea;"><strong>Rp <?php echo number_format($penjualan['total_nilai'], 0, ',', '.'); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</body>
</html>