<!-- 
===========================================
NAMA FILE: kartu_stok.php (FILE BARU - LENGKAP)
===========================================
- UI InventoryPro LENGKAP (CSS, Sidebar, Top-Bar)
- Menampilkan Laporan Kartu Stok (Read-Only)
- Data diambil dari VIEW `v_kartu_stok_lengkap`
- Data diisi OTOMATIS oleh TRIGGER
===========================================
-->
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Check if logged in & Super Admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['nama_role'] !== 'Super Admin') {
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

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

// Menggunakan VIEW v_kartu_stok_lengkap
// Mengurutkan dari yang terbaru (DESC)
$stok_list = $pdo->query("SELECT * FROM v_kartu_stok_lengkap ORDER BY tanggal_transaksi DESC, idkartu_stok DESC")->fetchAll(PDO::FETCH_ASSOC);

$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kartu Stok - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- UI LENGKAP DARI FILE-MU (CSS) -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px 0;
            z-index: 1000;
            overflow-y: auto;
        }
        .logo-section {
            padding: 0 30px 30px;
            border-bottom: 2px solid #f0f0f0;
            text-align: center;
        }
        .logo-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .logo-section h2 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 24px;
            margin-bottom: 5px;
        }
        .logo-section p {
            color: #999;
            font-size: 12px;
        }
        .user-info {
            padding: 20px 30px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            margin: 20px 0;
        }
        .user-info .avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .user-info .name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
            margin-bottom: 5px;
        }
        .user-info .role {
            color: white;
            font-size: 12px;
            font-weight: 500;
            padding: 4px 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            display: inline-block;
        }
        .menu {
            padding: 10px 0;
        }
        .menu-section-title {
            padding: 15px 30px 10px;
            color: #999;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .menu-item {
            padding: 15px 30px;
            color: #666;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        .menu-item:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.1) 0%, transparent 100%);
            color: #667eea;
            border-left: 4px solid #667eea;
            padding-left: 26px;
        }
        .menu-item.active {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.15) 0%, transparent 100%);
            color: #667eea;
            border-left: 4px solid #667eea;
            padding-left: 26px;
            font-weight: 600;
        }
        .menu-item .icon {
            font-size: 20px;
            width: 25px;
            text-align: center;
        }
        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
        }
        .top-bar {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .top-bar h1 {
            color: #333;
            font-size: 28px;
        }
        .breadcrumb {
            color: #999;
            font-size: 14px;
            margin-top: 5px;
        }
        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }
        .btn-logout {
            padding: 10px 25px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 87, 108, 0.4);
        }
        .content-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        .card-header h2 {
            color: #333;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .table-responsive {
            overflow-x: auto;
            max-height: 600px; /* Lebih tinggi untuk laporan */
            overflow-y: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        thead th {
            padding: 15px;
            text-align: left;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        tbody tr {
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }
        tbody tr:hover {
            background: #f8f9fa;
        }
        tbody td {
            padding: 15px;
            color: #333;
            font-size: 14px;
        }
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        /* Badge EYECATCHING untuk Masuk/Keluar */
        .badge.masuk {
            background: #d4edda;
            color: #155724;
        }
        .badge.keluar {
            background: #f8d7da;
            color: #721c24;
        }
        .text-right {
            text-align: right;
        }
        .stok-akhir {
            font-weight: 700;
            color: #667eea;
            font-size: 16px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <!-- Salin Sidebar-mu ke sini -->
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
            <a href="penerimaan.php" class="menu-item">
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
            <a href="kartu_stok.php" class="menu-item active"> <!-- SET AKTIF -->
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
                <h1>📋 Laporan Kartu Stok</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Laporan / Kartu Stok
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h2>Riwayat Keluar Masuk Barang</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Barang</th>
                            <th>Jenis Transaksi</th>
                            <th class="text-right">Masuk</th>
                            <th class="text-right">Keluar</th>
                            <th class="text-right">Stok Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($stok_list) > 0): ?>
                            <?php foreach ($stok_list as $stok): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($stok['tanggal_transaksi'])); ?></td>
                                <td><?php echo htmlspecialchars($stok['nama_barang']); ?></td>
                                <td>
                                    <!-- Badge "Eyecatching" -->
                                    <span class="badge <?php echo $stok['masuk'] > 0 ? 'masuk' : 'keluar'; ?>">
                                        <?php echo $stok['jenis_transaksi_desc']; ?>
                                    </span>
                                </td>
                                <td class="text-right" style="color: #155724; font-weight: 600;">
                                    <?php echo $stok['masuk'] > 0 ? '+'.$stok['masuk'] : '0'; ?>
                                </td>
                                <td class="text-right" style="color: #721c24; font-weight: 600;">
                                    <?php echo $stok['keluar'] > 0 ? '-'.$stok['keluar'] : '0'; ?>
                                </td>
                                <td class="text-right stok-akhir">
                                    <?php echo $stok['stok']; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6"><div class="empty-state"><div class="icon">📋</div><p>Belum ada transaksi. Coba lakukan Penerimaan atau Penjualan.</p></div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>