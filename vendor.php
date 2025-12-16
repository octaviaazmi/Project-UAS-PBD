<!-- 
===========================================
NAMA FILE: vendor.php (REVISI FINAL - LENGKAP)
===========================================
- UI InventoryPro LENGKAP (CSS, Sidebar, Top-Bar)
- Menampilkan SEMUA Vendor (Aktif & Inaktif) dengan FILTER
- Menggunakan VIEW: v_master_vendor & v_aktif_vendor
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

// ==================================================================
// LOGIKA FILTER (Sama seperti barang.php)
// ==================================================================
$filter_mode = $_GET['filter'] ?? 'aktif'; // Default 'aktif'

if ($filter_mode == 'all') {
    // Ambil SEMUA data dari v_master_vendor
    $stmt = $pdo->query("SELECT * FROM v_master_vendor ORDER BY idvendor ASC");
    $filter_title = "Daftar Vendor (Semua)";
    $filter_all_active = 'active';
    $filter_aktif_active = '';
} else {
    // Ambil HANYA data aktif dari v_aktif_vendor
    $stmt = $pdo->query("SELECT * FROM v_aktif_vendor ORDER BY idvendor ASC");
    $filter_title = "Daftar Vendor (Hanya Aktif)";
    $filter_all_active = '';
    $filter_aktif_active = 'active';
}
$vendor_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
// ==================================================================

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
    <title>Data Vendor - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- (Salin-tempel semua CSS dari file pengadaan.php-mu di sini) -->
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
        .card-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; /* PENTING AGAR SEJAJAR */
            margin-bottom: 25px; 
            padding-bottom: 20px; 
            border-bottom: 2px solid #f0f0f0; 
        }
        .card-header h2 { color: #333; font-size: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #333; font-weight: 500; margin-bottom: 8px; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; font-family: 'Poppins', sans-serif; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1); }
        
        /* RADIO GROUP (Untuk Modal) */
        .radio-group { display: flex; gap: 20px; padding: 10px; background: #f8f9fa; border-radius: 8px; border: 2px solid #e0e0e0; }
        .radio-group label { font-weight: 400; margin-bottom: 0; display: flex; align-items: center; gap: 5px; cursor: pointer; }
        .radio-group input[type="radio"] { width: auto; accent-color: #667eea; }

        .btn-add { padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
        .alert.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        .table-responsive { overflow-x: auto; max-height: 500px; overflow-y: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); position: sticky; top: 0; z-index: 10; }
        thead th { padding: 15px; text-align: left; color: white; font-weight: 600; font-size: 14px; }
        /* Ini untuk ujung KIRI atas header tabel */
        thead th:first-child {
            border-radius: 10px 0 0 0; /* <--- UBAH ANGKA INI (misal jadi 20px) */
        }

        /* Ini untuk ujung KANAN atas header tabel */
        thead th:last-child {
            border-radius: 0 10px 0 0; /* <--- UBAH ANGKA INI (misal jadi 20px) */
        }
        tbody tr { border-bottom: 1px solid #f0f0f0; transition: all 0.3s ease; }
        tbody tr:hover { background: #f8f9fa; }
        tbody td { padding: 15px; color: #333; font-size: 14px; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        /* Warna Badge */
        .badge.aktif { background: #d4edda; color: #155724; }
        .badge.inaktif { background: #f8d7da; color: #721c24; }
        .badge.ya { background: #cce5ff; color: #004085; }
        .badge.tidak { background: #fff3cd; color: #856404; }
        
        /* Tombol Aksi */
        .action-buttons { display: flex; gap: 8px; }
        .btn-action { padding: 8px 15px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; transition: all 0.3s ease; }
        .btn-edit { background: #ffc107; color: #000; }
        .btn-edit:hover { background: #ffb300; transform: translateY(-2px); }
        .btn-delete { background: #dc3545; color: white; }
        .btn-delete:hover { background: #c82333; transform: translateY(-2px); }
        
        /* CSS KHUSUS FILTER */
        .filter-group { display: flex; background: #f0f0f0; border-radius: 8px; padding: 4px; }
        .btn-filter { padding: 6px 12px; font-size: 12px; font-weight: 600; color: #666; text-decoration: none; border-radius: 6px; transition: all 0.3s ease; }
        .btn-filter.active { background: white; color: #667eea; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 40px; border-radius: 20px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); animation: slideUp 0.3s ease; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { margin-bottom: 25px; }
        .modal-header h3 { color: #333; font-size: 24px; margin-bottom: 5px; }
        .modal-header p { color: #999; font-size: 14px; }
        .form-actions { display: flex; gap: 10px; margin-top: 30px; }
        .btn-submit { flex: 1; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .btn-cancel { flex: 1; padding: 12px; background: #6c757d; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; }
        .btn-cancel:hover { background: #5a6268; }
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state .icon { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }
        @media (max-width: 1200px) { .grid-container { grid-template-columns: 1fr; } }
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
             <a href="vendor.php" class="menu-item active"> <!-- SET AKTIF -->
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
                <h1>🏢 Manajemen Data Vendor</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Master Data / Vendor
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <?php if (!empty($success_message)): ?>
        <div class="alert success">✅ <?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
        <div class="alert error">❌ <?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="content-card">
            <div class="card-header">
                <h2 id="tableTitle"><?php echo $filter_title; ?></h2>
                
                <!-- TOMBOL FILTER BARU -->
                <div class="filter-group">
                    <a href="vendor.php?filter=aktif" class="btn-filter <?php echo $filter_aktif_active; ?>">Hanya Aktif</a>
                    <a href="vendor.php?filter=all" class="btn-filter <?php echo $filter_all_active; ?>">Tampilkan Semua</a>
                </div>
                
                <button class="btn-add" onclick="openModal()">+ Tambah Vendor</button>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Vendor</th>
                            <th>Badan Hukum</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($vendor_list) > 0): ?>
                            <?php foreach ($vendor_list as $vendor): ?>
                            <tr>
                                <td>#<?php echo $vendor['idvendor']; ?></td>
                                <td><strong><?php echo htmlspecialchars($vendor['nama_vendor']); ?></strong></td>
                                <td>
                                    <span class="badge <?php echo $vendor['badan_hukum'] == 'Y' ? 'ya' : 'tidak'; ?>">
                                        <?php echo $vendor['badan_hukum'] == 'Y' ? 'Ya' : 'Tidak'; ?>
                                    </span>
                                </td>
                                <td>
                                    <!-- Logika Badge Status -->
                                    <span class="badge <?php echo $vendor['status_text'] == 'Aktif' ? 'aktif' : 'inaktif'; ?>">
                                        <?php echo $vendor['status_text']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- Tombol Edit -->
                                        <!-- PERHATIAN: Kita perlu data mentah untuk form edit (0/1), bukan teks -->
                                        <!-- Tapi karena kita tidak punya file get_vendor.php, kita akali sedikit -->
                                        <!-- Kita akan kirim status_text ke JS, lalu JS akan konversi kembali -->
                                        <button class="btn-action btn-edit" onclick='editVendor(<?php echo json_encode($vendor); ?>)'>
                                            ✏️ Edit
                                        </button>
                                        <button class="btn-action btn-delete" onclick="deleteVendor(<?php echo $vendor['idvendor']; ?>, '<?php echo htmlspecialchars($vendor['nama_vendor']); ?>')">
                                            🗑️ Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5"><div class="empty-state">Belum ada data vendor.</div></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Pop-up untuk Tambah/Edit -->
    <div class="modal" id="vendorModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Vendor Baru</h3>
                <p>Lengkapi form di bawah ini</p>
            </div>
            <form id="vendorForm" method="POST" action="vendor_process.php">
                <input type="hidden" name="aksi" id="formAksi" value="create">
                <input type="hidden" name="idvendor" id="formIdVendor" value="0">

                <div class="form-group">
                    <label for="nama_vendor">Nama Vendor *</label>
                    <input type="text" id="formNamaVendor" name="nama_vendor" placeholder="Contoh: PT Sinar Jaya" required>
                </div>

                <div class="form-group">
                    <label for="badan_hukum">Badan Hukum *</label>
                    <select id="formBadanHukum" name="badan_hukum" required>
                        <option value="">-- Pilih --</option>
                        <option value="Y">Ya</option>
                        <option value="N">Tidak</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status *</label>
                    <div class="radio-group">
                        <label><input type="radio" name="status" value="A" id="statusAktif" checked> Aktif</label>
                        <label><input type="radio" name="status" value="I" id="statusInaktif"> Tidak Aktif</label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn-submit" id="btnSimpan">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('vendorModal');
        const form = document.getElementById('vendorForm');
        
        function openModal() {
            modal.classList.add('active');
            document.getElementById('modalTitle').textContent = 'Tambah Vendor Baru';
            document.getElementById('formAksi').value = 'create';
            form.reset();
            document.getElementById('formIdVendor').value = 0;
            document.getElementById('statusAktif').checked = true; // Default Aktif
        }

        function closeModal() {
            modal.classList.remove('active');
        }

        function editVendor(vendor) {
            modal.classList.add('active');
            document.getElementById('modalTitle').textContent = 'Edit Vendor';
            document.getElementById('formAksi').value = 'update';
            
            // Isi form
            document.getElementById('formIdVendor').value = vendor.idvendor;
            document.getElementById('formNamaVendor').value = vendor.nama_vendor;
            document.getElementById('formBadanHukum').value = vendor.badan_hukum;
            
            // Atur radio button status
            // Note: VIEW kita mengembalikan 'Aktif'/'Tidak Aktif', bukan 'A'/'I'
            // Jadi kita harus cek stringnya
            if (vendor.status_text === 'Aktif') {
                document.getElementById('statusAktif').checked = true;
            } else {
                document.getElementById('statusInaktif').checked = true;
            }
        }

        function deleteVendor(id, nama) {
            if (confirm(`Yakin ingin menonaktifkan (hapus) vendor "${nama}"?`)) {
                window.location.href = `vendor_process.php?aksi=hapus&id=${id}`;
            }
        }
        
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>