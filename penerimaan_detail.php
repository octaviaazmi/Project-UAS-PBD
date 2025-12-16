<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['nama_role'] !== 'Super Admin') {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "ID Penerimaan tidak valid.";
    header('Location: penerimaan.php');
    exit;
}
$idpenerimaan = intval($_GET['id']);

$host = 'localhost';
$db = 'db_uts';
$user = 'root';
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: ". $e->getMessage());
}

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

$stmt_header = $pdo->prepare("
    SELECT 
        pen.idpenerimaan, 
        pen.created_at, 
        pen.catatan,
        p.idpengadaan, 
        v.nama_vendor, 
        u.username AS nama_staff
    FROM penerimaan pen
    LEFT JOIN pengadaan p ON pen.idpengadaan = p.idpengadaan
    LEFT JOIN vendor v ON p.idvendor = v.idvendor
    LEFT JOIN user u ON pen.iduser = u.iduser
    WHERE pen.idpenerimaan = ?
");
$stmt_header->execute([$idpenerimaan]);
$header = $stmt_header->fetch(PDO::FETCH_ASSOC);

$stmt_detail = $pdo->prepare("
    SELECT 
        dp.*, 
        b.nama AS nama_barang, 
        s.nama_satuan
    FROM detail_penerimaan dp
    JOIN barang b ON dp.idbarang = b.idbarang
    LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
    WHERE dp.idpenerimaan = ?
");
$stmt_detail->execute([$idpenerimaan]);
$details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

if (!$header) {
    $_SESSION['error_message'] = "Data penerimaan tidak ditemukan.";
    header('Location: penerimaan.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penerimaan - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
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
        .content-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        .card-header { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0; }
        .card-header h2 { color: #333; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .btn-back { padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-back:hover { background: #5a6268; }
        .detail-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 25px; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 15px; padding-bottom: 12px; border-bottom: 1px dashed #e0e0e0; }
        .info-row:last-child { border-bottom: none; padding-bottom: 0; margin-bottom: 0; }
        .info-label { color: #666; font-weight: 500; }
        .info-value { font-weight: 600; color: #333; }
        .catatan-box { margin-top: 20px; }
        .catatan-box label { font-weight: 600; color: #333; font-size: 16px; }
        .catatan-content { background: #f8f9fa; border: 2px dashed #e0e0e0; border-radius: 8px; padding: 15px; margin-top: 10px; min-height: 60px; color: #333; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        thead th { padding: 15px; text-align: left; color: white; font-weight: 600; font-size: 14px; }
        tbody tr { border-bottom: 1px solid #f0f0f0; }
        tbody tr:hover { background: #f8f9fa; }
        tbody td { padding: 15px; color: #333; font-size: 14px; }
        .text-right { text-align: right; }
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
             <div class="menu-section-title">📦 MASTER DATA</div>
             <a href="vendor.php" class="menu-item">
                <span class="icon">🏢</span>
                <span>Data Vendor</span>
             </a>
             <a href="barang.php" class="menu-item">
                <span class="icon">📦</span>
                <span>Data Barang</span>
             </a>
             <a href="satuan.php" class="menu-item">
                <span class="icon">📏</span>
                <span>Data Satuan</span>
             </a>
             <a href="role.php" class="menu-item">
                <span class="icon">🛡️</span>
                <span>Manajemen Role</span>
             </a>
             <div class="menu-section-title">🔄 TRANSAKSI</div>
             <a href="pengadaan.php" class="menu-item">
                 <span class="icon">🛒</span>
                 <span>Pengadaan</span>
             </a>
             <a href="penerimaan.php" class="menu-item active"> <!-- SET AKTIF -->
                 <span class="icon">📥</span>
                 <span>Penerimaan</span>
             </a>
             <a href="penjualan.php" class="menu-item">
                <span class="icon">💰</span>
                <span>Penjualan</span>
             </a>
             <a href="retur.php" class="menu-item">
                <span class="icon">↩️</span>
                <span>Retur</span>
             </a>
             <div class="menu-section-title">📊 LAPORAN</div>
             <a href="kartu_stok.php" class="menu-item">
                <span class="icon">📋</span>
                <span>Kartu Stok</span>
             </a>
             <a href="margin.php" class="menu-item">
                <span class="icon">📈</span>
                <span>Margin Penjualan</span>
             </a>
        </div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h1>👁️ Detail Penerimaan</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / <a href="penerimaan.php">Penerimaan</a> / Detail
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <div class="content-card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2>Detail Penerimaan ID: #<?php echo $header['idpenerimaan']; ?></h2>
                <a href="penerimaan.php" class="btn-back">⬅️ Kembali</a>
            </div>
            
            <!-- Menampilkan Info Header Penerimaan -->
            <div class="detail-info">
                <div class="info-row">
                    <span class="info-label">ID Pengadaan (PO):</span>
                    <span class="info-value">#<?php echo $header['idpengadaan']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Vendor:</span>
                    <span class="info-value"><?php echo htmlspecialchars($header['nama_vendor']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Diterima oleh:</span>
                    <span class="info-value"><?php echo htmlspecialchars($header['nama_staff']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal Diterima:</span>
                    <span class="info-value"><?php echo date('d F Y, H:i', strtotime($header['created_at'])); ?></span>
                </div>
            </div>
            
            <h3 style="margin-top: 30px;">Barang yang Diterima</h3>
            
            <!-- Menampilkan Detail Barang yang Diterima -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Satuan</th>
                            <th class="text-right">Jumlah Diterima</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grand_total = 0;
                        foreach ($details as $item): 
                            $grand_total += $item['sub_total_terima'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                            <td><?php echo htmlspecialchars($item['nama_satuan']); ?></td>
                            <td class="text-right"><?php echo $item['jumlah_terima']; ?></td>
                            <td class="text-right">Rp <?php echo number_format($item['harga_satuan_terima'], 0, ',', '.'); ?></td>
                            <td class="text-right">Rp <?php echo number_format($item['sub_total_terima'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f8f9fa; font-weight: 600;">
                            <td colspan="4" class="text-right">Total Nilai Barang Diterima:</td>
                            <td class="text-right">Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Menampilkan Catatan -->
            <div class="catatan-box">
                <label>Catatan Penerimaan:</label>
                <div class="catatan-content">
                    <?php if (!empty($header['catatan'])): ?>
                        <?php echo nl2br(htmlspecialchars($header['catatan'])); ?>
                    <?php else: ?>
                        <span style="color: #999;">Tidak ada catatan.</span>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</body>
</html>