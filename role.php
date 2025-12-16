<!-- 
===========================================
NAMA FILE: role.php (REVISI - QUERY DIPERBAIKI)
===========================================
CRUD (Create, Read, Update, Delete) untuk Role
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
// INI ADALAH PERBAIKANNYA (Baris 40)
// Kita ambil data langsung dari tabel 'role', bukan dari view.
// ==================================================================
$role_list = $pdo->query("SELECT * FROM role ORDER BY idrole ASC")->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Manajemen Role - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- (Salin-tempel semua CSS dari file pengadaan.php/penerimaan.php di sini) -->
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
        .grid-container { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .content-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        .card-header { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0; }
        .card-header h2 { color: #333; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #333; font-weight: 500; margin-bottom: 8px; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; font-family: 'Poppins', sans-serif; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1); }
        .btn-add { padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; width: 100%; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .btn-cancel { padding: 12px 25px; background: #6c757d; color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; width: 100%; margin-top: 10px; text-align: center; text-decoration: none; display: none; }
        .btn-cancel:hover { background: #5a6268; }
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
        .btn-edit, .btn-delete { padding: 8px 15px; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; transition: all 0.3s ease; text-decoration: none; display: inline-block; margin-right: 5px; }
        .btn-edit { background: #ffc107; } .btn-edit:hover { background: #e0a800; transform: translateY(-2px); }
        .btn-delete { background: #dc3545; } .btn-delete:hover { background: #c82333; transform: translateY(-2px); }
        .btn-delete.disabled { background: #ccc; cursor: not-allowed; transform: none; }
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state .icon { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }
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
            <a href="role.php" class="menu-item active">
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
                <h1>🛡️ Manajemen Role</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Master Data / Manajemen Role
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

        <div class="grid-container">
            <!-- Form Tambah/Edit -->
            <div class="content-card">
                <div class="card-header">
                    <h2 id="formTitle">📝 Tambah Role Baru</h2>
                </div>

                <form id="roleForm" method="POST" action="role_process.php">
                    <input type="hidden" name="aksi" id="formAksi" value="tambah">
                    <input type="hidden" name="idrole" id="formIdRole" value="0">
                    
                    <div class="form-group">
                        <label for="nama_role">Nama Role *</label>
                        <input type="text" id="formNamaRole" name="nama_role" required placeholder="Contoh: Kasir">
                    </div>

                    <button type="submit" class="btn-add" id="btnSimpan">💾 Simpan Role</button>
                    <a href="#" class="btn-cancel" id="btnBatal" onclick="resetForm(event)">Batal Edit</a>
                </form>
            </div>

            <!-- Daftar Role -->
            <div class="content-card">
                <div class="card-header">
                    <h2>📋 Daftar Role</h2>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($role_list) > 0): ?>
                                <?php foreach ($role_list as $role): ?>
                                <tr>
                                    <td>#<?php echo $role['idrole']; ?></td>
                                    <td><?php echo htmlspecialchars($role['nama_role']); ?></td>
                                    <td>
                                        <a href="#" class="btn-edit" onclick="editRole(<?php echo $role['idrole']; ?>, '<?php echo htmlspecialchars($role['nama_role'], ENT_QUOTES); ?>')">
                                            ✏️ Edit
                                        </a>
                                        <?php if ($role['idrole'] > 2): // Melindungi role 1 & 2 ?>
                                            <a href="role_process.php?aksi=hapus&id=<?php echo $role['idrole']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus role ini? User dengan role ini akan kehilangan hak aksesnya.');">
                                                🗑️ Hapus
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="btn-delete disabled" title="Role default tidak bisa dihapus" onclick="event.preventDefault();">
                                                🗑️ Hapus
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3"><div class="empty-state">Belum ada role.</div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('roleForm');
        const formTitle = document.getElementById('formTitle');
        const formAksi = document.getElementById('formAksi');
        const formIdRole = document.getElementById('formIdRole');
        const formNamaRole = document.getElementById('formNamaRole');
        const btnSimpan = document.getElementById('btnSimpan');
        const btnBatal = document.getElementById('btnBatal');

        function editRole(id, nama) {
            formTitle.innerHTML = "✏️ Edit Role";
            formAksi.value = "edit";
            formIdRole.value = id;
            formNamaRole.value = nama;
            btnSimpan.innerHTML = "💾 Simpan Perubahan";
            btnBatal.style.display = 'block';
            form.scrollIntoView({ behavior: 'smooth' });
        }

        function resetForm(event) {
            if(event) event.preventDefault();
            formTitle.innerHTML = "📝 Tambah Role Baru";
            formAksi.value = "tambah";
            formIdRole.value = 0;
            formNamaRole.value = "";
            btnSimpan.innerHTML = "💾 Simpan Role";
            btnBatal.style.display = 'none';
        }
    </script>
</body>
</html>