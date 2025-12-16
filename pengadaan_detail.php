<!-- 
===========================================
NAMA FILE: pengadaan_detail.php (FILE BARU)
===========================================
- UI InventoryPro LENGKAP
- Menampilkan Rincian/Isi dari sebuah PO (Read-Only)
- Menggunakan VIEW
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

// Ambil ID dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "ID Pengadaan tidak valid.";
    header('Location: pengadaan.php');
    exit;
}
$idpengadaan = intval($_GET['id']);

// Database connection (PDO)
$host = 'localhost';
$db = 'db_uts';
$user = 'root';
$pass = ''; // Sesuaikan jika ada password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: ". $e->getMessage());
}

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

// 1. Ambil data HEADER pengadaan (Info utama PO)
// Kita pakai VIEW v_riwayat_pengadaan
$stmt_header = $pdo->prepare("SELECT * FROM v_riwayat_pengadaan WHERE idpengadaan = ?");
$stmt_header->execute([$idpengadaan]);
$header = $stmt_header->fetch(PDO::FETCH_ASSOC);

// 2. Ambil data DETAIL pengadaan (Rincian barang)
// Kita pakai VIEW v_detail_pengadaan_lengkap
$stmt_detail = $pdo->prepare("SELECT * FROM v_detail_pengadaan_lengkap WHERE idpengadaan = ?");
$stmt_detail->execute([$idpengadaan]);
$details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

if (!$header) {
    $_SESSION['error_message'] = "Data pengadaan tidak ditemukan.";
    header('Location: pengadaan.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengadaan - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- UI LENGKAP-MU (CSS) -->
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
        .card-header { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; }
        .card-header h2 { color: #333; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .btn-back { padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-back:hover { background: #5a6268; }
        .detail-info { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 25px; display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-row { display: flex; flex-direction: column; }
        .info-label { color: #666; font-weight: 500; font-size: 13px; margin-bottom: 4px; }
        .info-value { font-weight: 600; color: #333; font-size: 16px; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        thead th { padding: 15px; text-align: left; color: white; font-weight: 600; font-size: 14px; }
        tbody tr { border-bottom: 1px solid #f0f0f0; }
        tbody tr:hover { background: #f8f9fa; }
        tbody td { padding: 15px; color: #333; font-size: 14px; }
        tfoot tr { background: #f8f9fa; font-weight: 600; border-top: 2px solid #e0e0e0; }
        tfoot td { padding: 15px; }
        .text-right { text-align: right; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge.pending { background: #fff3cd; color: #856404; }
        .badge.completed { background: #d4edda; color: #155724; }
        .badge.cancelled { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="sidebar">
        <!-- Salin-tempel kode <div class="sidebar">...</div> lengkapmu di sini -->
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
             <!-- (Sisa menu...) -->
             <div class="menu-section-title">🔄 TRANSAKSI</div>
             <a href="pengadaan.php" class="menu-item active"> <!-- SET AKTIF -->
                 <span class="icon">🛒</span>
                 <span>Pengadaan</span>
             </a>
             <a href="penerimaan.php" class="menu-item">
                 <span class="icon">📥</span>
                 <span>Penerimaan</span>
             </a>
             <!-- (Sisa menu...) -->
        </div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h1>👁️ Detail Pengadaan</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / <a href="pengadaan.php">Pengadaan</a> / Detail
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h2>Detail PO #<?php echo $header['idpengadaan']; ?></h2>
                <a href="pengadaan.php" class="btn-back">⬅️ Kembali ke Riwayat</a>
            </div>
            
            <!-- Menampilkan Info Header Pengadaan -->
            <div class="detail-info">
                <div class="info-row">
                    <span class_label>Vendor:</span>
                    <span class="info-value"><?php echo htmlspecialchars($header['nama_vendor']); ?></span>
                </div>
                <div class="info-row">
                    <span class_label>Staff Pembuat:</span>
                    <span class="info-value"><?php echo htmlspecialchars($header['nama_staff']); ?></span>
                </div>
                <div class="info-row">
                    <span class_label>Tanggal Dibuat:</span>
                    <span class="info-value"><?php echo date('d F Y, H:i', strtotime($header['tanggal_pengadaan'])); ?></span>
                </div>
                <div class="info-row">
                    <span class_label>Status PO:</span>
                    <span class="info-value">
                        <span class="badge <?php echo $header['status_pengadaan'] == 'Pending' ? 'pending' : 'completed'; ?>">
                            <?php echo $header['status_pengadaan']; ?>
                        </span>
                    </span>
                </div>
            </div>
            
            <h3 style="margin-top: 30px;">Barang yang Dipesan</h3>
            
            <!-- Menampilkan Detail Barang yang Dipesan -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Satuan</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                            <td><?php echo htmlspecialchars($item['nama_satuan']); ?></td>
                            <td class="text-right"><?php echo $item['jumlah']; ?></td>
                            <td class="text-right">Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                            <td class="text-right">Rp <?php echo number_format($item['sub_total'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <!-- Menampilkan Total dari Header -->
                        <tr>
                            <td colspan="4" class="text-right">Subtotal Nilai</td>
                            <td class="text-right">Rp <?php echo number_format($header['subtotal_nilai'], 0, ',', '.'); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-right">PPN (10%)</td>
                            <td class="text-right">Rp <?php echo number_format($header['ppn'], 0, ',', '.'); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-right"><strong>Total Nilai Pengadaan</strong></td>
                            <td class="text-right"><strong>Rp <?php echo number_format($header['total_nilai'], 0, ',', '.'); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</body>
</html>