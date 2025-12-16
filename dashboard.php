<!-- 
===========================================
NAMA FILE: dashboard.php
===========================================
Dashboard utama dengan role-based access
Super Admin: Akses semua modul
Admin: Akses penjualan saja
===========================================
-->

<?php
session_start();

// Check if logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Database connection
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

// Get user info
$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];
$is_superadmin = ($role === 'Super Admin');

// Dashboard statistics
$stats = [];

if ($is_superadmin) {
    // Super admin bisa lihat semua stats
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM barang WHERE status = 1");
    $stats['barang'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM vendor WHERE status = 'A'");
    $stats['vendor'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengadaan WHERE status = 'P'");
    $stats['pengadaan_pending'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("
        SELECT COALESCE(SUM(latest_stok.stok), 0) as total 
        FROM (
            SELECT idbarang, MAX(stok) as stok 
            FROM kartu_stok 
            GROUP BY idbarang
        ) as latest_stok
    ");
    $stats['total_stok'] = $stmt->fetch()['total'];
}

// Statistik penjualan (semua role bisa lihat)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM penjualan WHERE DATE(created_at) = CURDATE()");
$stats['penjualan_hari_ini'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COALESCE(SUM(total_nilai), 0) as total FROM penjualan WHERE DATE(created_at) = CURDATE()");
$stats['total_penjualan_hari_ini'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM penjualan WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
$stats['penjualan_bulan_ini'] = $stmt->fetch()['total'];

// Recent activities
$recent_penjualan = $pdo->query("
    SELECT * FROM v_riwayat_penjualan 
    ORDER BY tanggal_penjualan DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

        /* Sidebar */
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
            cursor: pointer;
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

        /* Main Content */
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

        .top-bar-right {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .datetime {
            color: #666;
            font-size: 14px;
            text-align: right;
        }

        .datetime .date {
            font-weight: 600;
        }

        .datetime .time {
            color: #999;
            font-size: 12px;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.purple::before { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); }
        .stat-card.blue::before { background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%); }
        .stat-card.orange::before { background: linear-gradient(90deg, #fa709a 0%, #fee140 100%); }
        .stat-card.green::before { background: linear-gradient(90deg, #30cfd0 0%, #330867 100%); }
        .stat-card.pink::before { background: linear-gradient(90deg, #ff9a9e 0%, #fecfef 100%); }
        .stat-card.teal::before { background: linear-gradient(90deg, #a18cd1 0%, #fbc2eb 100%); }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card .icon {
            font-size: 40px;
            margin-bottom: 15px;
            display: block;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: #666;
            font-size: 14px;
        }

        /* Module Cards */
        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .module-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
            border-top: 4px solid;
        }

        .module-card.vendor-card { border-color: #4facfe; }
        .module-card.barang-card { border-color: #fa709a; }
        .module-card.pengadaan-card { border-color: #30cfd0; }
        .module-card.penerimaan-card { border-color: #a18cd1; }
        .module-card.penjualan-card { border-color: #667eea; }
        .module-card.retur-card { border-color: #f5576c; }
        .module-card.stok-card { border-color: #fee140; }

        .module-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
        }

        .module-card .icon {
            font-size: 48px;
            margin-bottom: 20px;
            display: block;
        }

        .module-card h3 {
            color: #333;
            font-size: 20px;
            margin-bottom: 10px;
        }

        .module-card p {
            color: #666;
            font-size: 13px;
            line-height: 1.6;
        }

        /* Recent Activity */
        .recent-activity {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .recent-activity h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .activity-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            background: #f8f9fa;
            border-radius: 8px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-info {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: #333;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .activity-details {
            display: flex;
            gap: 15px;
            margin-top: 5px;
        }

        .activity-date {
            color: #999;
            font-size: 12px;
        }

        .activity-user {
            color: #667eea;
            font-size: 12px;
            font-weight: 500;
        }

        .activity-amount {
            font-weight: 700;
            color: #667eea;
            font-size: 18px;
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

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-280px);
                transition: transform 0.3s ease;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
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
            <a href="dashboard.php" class="menu-item active">
                <span class="icon">🏠</span>
                <span>Dashboard</span>
            </a>

            <?php if ($is_superadmin): ?>
            <!-- Menu khusus Super Admin -->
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
            <?php endif; ?>

            <!-- Menu untuk semua role -->
            <a href="penjualan.php" class="menu-item">
                <span class="icon">💰</span>
                <span>Penjualan</span>
            </a>

            <?php if ($is_superadmin): ?>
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
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <h1>Dashboard</h1>
            <div class="top-bar-right">
                <div class="datetime">
                    <div class="date" id="currentDate"></div>
                    <div class="time" id="currentTime"></div>
                </div>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <?php if ($is_superadmin): ?>
            <div class="stat-card purple">
                <div class="icon">📦</div>
                <div class="value"><?php echo number_format($stats['barang']); ?></div>
                <div class="label">Total Barang Aktif</div>
            </div>

            <div class="stat-card blue">
                <div class="icon">🏢</div>
                <div class="value"><?php echo number_format($stats['vendor']); ?></div>
                <div class="label">Vendor Aktif</div>
            </div>

            <div class="stat-card orange">
                <div class="icon">⏳</div>
                <div class="value"><?php echo number_format($stats['pengadaan_pending']); ?></div>
                <div class="label">Pengadaan Pending</div>
            </div>

            <div class="stat-card green">
                <div class="icon">📊</div>
                <div class="value"><?php echo number_format($stats['total_stok']); ?></div>
                <div class="label">Total Stok</div>
            </div>
            <?php endif; ?>

            <div class="stat-card pink">
                <div class="icon">💰</div>
                <div class="value"><?php echo number_format($stats['penjualan_hari_ini']); ?></div>
                <div class="label">Penjualan Hari Ini</div>
            </div>

            <div class="stat-card teal">
                <div class="icon">💵</div>
                <div class="value">Rp <?php echo number_format($stats['total_penjualan_hari_ini'], 0, ',', '.'); ?></div>
                <div class="label">Total Penjualan Hari Ini</div>
            </div>
        </div>

        <?php if ($is_superadmin): ?>
        <!-- Module Grid untuk Super Admin -->
        <h3 style="color: white; margin-bottom: 20px; font-size: 20px;">⚡ Akses Cepat</h3>
        <div class="module-grid">
            <a href="vendor.php" class="module-card vendor-card">
                <div class="icon">🏢</div>
                <h3>Vendor</h3>
                <p>Kelola data vendor dan supplier untuk pengadaan barang</p>
            </a>

            <a href="barang.php" class="module-card barang-card">
                <div class="icon">📦</div>
                <h3>Barang</h3>
                <p>Manajemen master data barang dan jasa</p>
            </a>

            <a href="pengadaan.php" class="module-card pengadaan-card">
                <div class="icon">🛒</div>
                <h3>Pengadaan</h3>
                <p>Proses pengadaan barang dari vendor</p>
            </a>

            <a href="penerimaan.php" class="module-card penerimaan-card">
                <div class="icon">📥</div>
                <h3>Penerimaan</h3>
                <p>Terima barang hasil pengadaan</p>
            </a>

            <a href="penjualan.php" class="module-card penjualan-card">
                <div class="icon">💰</div>
                <h3>Penjualan</h3>
                <p>Transaksi penjualan barang dan jasa</p>
            </a>

            <a href="retur.php" class="module-card retur-card">
                <div class="icon">↩️</div>
                <h3>Retur</h3>
                <p>Proses pengembalian barang ke vendor</p>
            </a>

            <a href="kartu_stok.php" class="module-card stok-card">
                <div class="icon">📋</div>
                <h3>Kartu Stok</h3>
                <p>Monitoring keluar masuk stok barang</p>
            </a>
        </div>
        <?php else: ?>
        <!-- Module Grid untuk Admin -->
        <h3 style="color: white; margin-bottom: 20px; font-size: 20px;">⚡ Akses Cepat</h3>
        <div class="module-grid">
            <a href="penjualan.php" class="module-card penjualan-card">
                <div class="icon">💰</div>
                <h3>Penjualan</h3>
                <p>Transaksi penjualan barang dan jasa</p>
            </a>
        </div>
        <?php endif; ?>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h3><span>📊</span> Aktivitas Penjualan Terbaru</h3>
            <div class="activity-list">
                <?php if (count($recent_penjualan) > 0): ?>
                    <?php foreach ($recent_penjualan as $penjualan): ?>
                    <div class="activity-item">
                        <div class="activity-info">
                            <div class="activity-title">Penjualan #<?php echo $penjualan['idpenjualan']; ?></div>
                            <div class="activity-details">
                                <span class="activity-date">
                                    📅 <?php echo date('d M Y H:i', strtotime($penjualan['tanggal_penjualan'])); ?>
                                </span>
                                <span class="activity-user">
                                    👤 <?php echo htmlspecialchars($penjualan['nama_kasir']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="activity-amount">
                            Rp <?php echo number_format($penjualan['total_nilai'], 0, ',', '.'); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">📭</div>
                        <p>Belum ada transaksi penjualan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Update datetime
        function updateDateTime() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const dateStr = now.toLocaleDateString('id-ID', options);
            const timeStr = now.toLocaleTimeString('id-ID');
            
            document.getElementById('currentDate').textContent = dateStr;
            document.getElementById('currentTime').textContent = timeStr;
        }

        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>