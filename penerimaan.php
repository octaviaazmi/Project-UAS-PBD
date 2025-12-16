<!-- 
===========================================
NAMA FILE: penerimaan.php (REVISI FINAL - UI LENGKAP + LOGIKA CICIL)
===========================================
- UI InventoryPro LENGKAP (CSS, Sidebar, Top-Bar)
- Form Langkah 1/2: Pilih PO + Catatan
- Riwayat dengan Status & Tombol "Lanjut/Edit" (Poin #8)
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

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

// Get pengadaan yang belum diterima (status Pending)
$pengadaan_pending = $pdo->query("
    SELECT p.*, v.nama_vendor 
    FROM pengadaan p 
    LEFT JOIN vendor v ON p.idvendor = v.idvendor 
    WHERE p.status = 'P' -- 'P' = Pending (Belum lunas)
    ORDER BY p.timestamp DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get all penerimaan (untuk riwayat)
$penerimaan_list = $pdo->query("
    SELECT pen.*, p.idpengadaan, v.nama_vendor, u.username
    FROM penerimaan pen
    LEFT JOIN pengadaan p ON pen.idpengadaan = p.idpengadaan
    LEFT JOIN vendor v ON p.idvendor = v.idvendor
    LEFT JOIN user u ON pen.iduser = u.iduser
    ORDER BY pen.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Penerimaan Barang - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- UI LENGKAP-MU (CSS) -->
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

        .grid-container {
            display: grid;
            grid-template-columns: 1fr 1.5fr; /* Disesuaikan agar tabel riwayat lebih besar */
            gap: 30px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group select,
        .form-group input,
        .form-group textarea { /* Pastikan textarea juga di-style */
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus { /* Pastikan textarea juga di-style */
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .btn-add {
            padding: 12px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .pengadaan-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .pengadaan-info.show {
            display: block;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .info-label {
            color: #666;
        }

        .info-value {
            font-weight: 600;
            color: #333;
        }

        .table-responsive {
            overflow-x: auto;
            max-height: 500px;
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
        
        /* CSS BARU UNTUK STATUS CICILAN */
        .badge.proses {
            background: #fff3cd;
            color: #856404;
        }
        .badge.selesai {
            background: #d4edda;
            color: #155724;
        }

        .btn-detail, .btn-edit {
            padding: 8px 15px;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        /* TOMBOL BIRU UNTUK LIHAT DETAIL */
        .btn-detail {
            background: #667eea;
        }
        .btn-detail:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        
        /* TOMBOL KUNING UNTUK EDIT CICILAN */
        .btn-edit {
            background: #ffc107;
            color: #212529;
        }
        .btn-edit:hover {
            background: #e0a800;
            transform: translateY(-2px);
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

        @media (max-width: 1200px) {
            .grid-container {
                grid-template-columns: 1fr;
            }
        }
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
                <h1>📥 Penerimaan Barang</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Transaksi / Penerimaan
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <?php if (!empty($success_message)): ?>
        <div class="alert success">
            ✅ <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
        <div class="alert error">
            ❌ <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <div class="grid-container">
            <!-- Form Penerimaan Baru (Langkah 1) -->
            <div class="content-card">
                <div class="card-header">
                    <h2>📦 Terima Barang (Langkah 1/2)</h2>
                </div>

                <!-- Form ini akan mengirim ke 'penerimaan_process.php' -->
                <form id="penerimaanForm" method="POST" action="penerimaan_process.php">
                    <div class="form-group">
                        <label>Pilih Pengadaan (Pending) *</label>
                        <select name="idpengadaan" id="selectPengadaan" required>
                            <option value="">-- Pilih Pengadaan (Hanya PO Pending) --</option>
                            <?php foreach ($pengadaan_pending as $pengadaan): ?>
                            <option value="<?php echo $pengadaan['idpengadaan']; ?>"
                                    data-vendor="<?php echo htmlspecialchars($pengadaan['nama_vendor']); ?>"
                                    data-total="<?php echo number_format($pengadaan['total_nilai'], 0, ',', '.'); ?>">
                                PO #<?php echo $pengadaan['idpengadaan']; ?> - 
                                <?php echo htmlspecialchars($pengadaan['nama_vendor']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="pengadaanInfo" class="pengadaan-info"></div>
                    
                    <!-- Tambah kolom catatan (SESUAI PERMINTAANMU) -->
                    <div class="form-group">
                        <label>Catatan (Opsional):</label>
                        <textarea name="catatan" class="form-group" style="height: 80px;" placeholder="Misal: Kardus basah, segel rusak, dll."></textarea>
                    </div>

                    <!-- Tombol ini HANYA menyimpan header dan redirect -->
                    <button type="submit" class="btn-add" style="margin-top: 20px;">
                        ➡️ Lanjut ke Input Detail Barang
                    </button>
                </form>
            </div>

            <!-- Riwayat Penerimaan -->
            <div class="content-card">
                <div class="card-header">
                    <h2>📋 Riwayat Penerimaan</h2>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>PO</th>
                                <th>Vendor</th>
                                <th>Tanggal</th>
                                <th>Status</th> <!-- KOLOM BARU -->
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($penerimaan_list) > 0): ?>
                                <?php foreach ($penerimaan_list as $penerimaan): ?>
                                <tr>
                                    <td>#<?php echo $penerimaan['idpenerimaan']; ?></td>
                                    <td>PO #<?php echo $penerimaan['idpengadaan']; ?></td>
                                    <td><?php echo htmlspecialchars($penerimaan['nama_vendor']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($penerimaan['created_at'])); ?></td>
                                    <td>
                                        <!-- LOGIKA STATUS BARU (Poin #6 & #8) -->
                                        <?php if ($penerimaan['status'] == 'S'): // Selesai ?>
                                            <span class="badge selesai">Selesai</span>
                                        <?php else: // 'P' (Proses) ?>
                                            <span class="badge proses">Proses</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <!-- LOGIKA TOMBOL BARU (Poin #8) -->
                                        <?php if ($penerimaan['status'] == 'S'): ?>
                                            <!-- Jika "Selesai", hanya bisa lihat detail -->
                                            <a href="penerimaan_detail.php?id=<?php echo $penerimaan['idpenerimaan']; ?>" class="btn-detail">
                                                👁️ Detail
                                            </a>
                                        <?php else: ?>
                                            <!-- Jika "Proses", bisa melanjutkan input/edit cicilan -->
                                            <a href="penerimaan_input_detail.php?id_penerimaan=<?php echo $penerimaan['idpenerimaan']; ?>&id_pengadaan=<?php echo $penerimaan['idpengadaan']; ?>" class="btn-edit">
                                                ✏️ Lanjut/Edit
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6"><div class="empty-state"><div class="icon">📥</div><p>Belum ada penerimaan</p></div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Sederhana untuk info PO -->
    <script>
    document.getElementById('selectPengadaan').addEventListener('change', function() {
        const pengadaanInfo = document.getElementById('pengadaanInfo');
        if (this.value) {
            const option = this.options[this.selectedIndex];
            pengadaanInfo.classList.add('show');
            pengadaanInfo.innerHTML = `
                <div class="info-row">
                    <span class="info-label">Vendor:</span>
                    <span class="info-value">${option.dataset.vendor}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Nilai PO:</span>
                    <span class="info-value">Rp ${option.dataset.total}</span>
                </div>
            `;
        } else {
            pengadaanInfo.classList.remove('show');
        }
    });
    </script>
</body>
</html>