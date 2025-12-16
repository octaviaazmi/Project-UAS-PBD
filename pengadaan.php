<!-- 
===========================================
NAMA FILE: pengadaan.php (REVISI - Pakai VIEW Aktif)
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

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

// ==================================================================
// REVISI: Menggunakan VIEW data AKTIF (Sesuai Poin #7)
// ==================================================================
// Get all pengadaan using VIEW (Ini sudah benar)
$pengadaan_list = $pdo->query("SELECT * FROM v_riwayat_pengadaan ORDER BY tanggal_pengadaan DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get vendor (HANYA YANG AKTIF dari VIEW)
$vendor_list = $pdo->query("SELECT * FROM v_aktif_vendor ORDER BY nama_vendor")->fetchAll(PDO::FETCH_ASSOC);

// Get barang (HANYA YANG AKTIF dan Jenis 'B' dari VIEW)
$barang_list = $pdo->query("SELECT * FROM v_aktif_barang WHERE jenis = 'B' ORDER BY nama_barang")->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Pengadaan - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- (Salin-tempel semua CSS dari file pengadaan.php lamamu di sini) -->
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
        .grid-container { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .content-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        .card-header { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f0f0f0; }
        .card-header h2 { color: #333; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #333; font-weight: 500; margin-bottom: 8px; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; font-family: 'Poppins', sans-serif; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1); }
        .btn-add { padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; width: 100%; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .item-list { margin: 20px 0; }
        .item-row { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 60px; gap: 10px; margin-bottom: 10px; align-items: end; }
        .btn-remove { padding: 10px; background: #dc3545; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; }
        .btn-remove:hover { background: #c82333; }
        .summary-box { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 20px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .summary-row.total { font-size: 18px; font-weight: 700; color: #667eea; border-top: 2px solid #dee2e6; padding-top: 10px; margin-top: 10px; }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: slideDown 0.3s ease; }
        .alert.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .table-responsive { overflow-x: auto; max-height: 500px; overflow-y: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); position: sticky; top: 0; z-index: 10; }
        thead th { padding: 15px; text-align: left; color: white; font-weight: 600; font-size: 14px; }
        tbody tr { border-bottom: 1px solid #f0f0f0; transition: all 0.3s ease; }
        tbody tr:hover { background: #f8f9fa; }
        tbody td { padding: 15px; color: #333; font-size: 14px; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge.pending { background: #fff3cd; color: #856404; }
        .badge.completed { background: #d4edda; color: #155724; }
        .badge.cancelled { background: #f8d7da; color: #721c24; }
        .btn-detail { padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; transition: all 0.3s ease; text-decoration: none; display: inline-block; }
        .btn-detail:hover { background: #5568d3; transform: translateY(-2px); }
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state .icon { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }
        @media (max-width: 1200px) { .grid-container { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="sidebar">
        <!-- (Salin-tempel sidebar-mu di sini) -->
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
             <a href="pengadaan.php" class="menu-item active">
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
                <h1>🛒 Pengadaan</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Transaksi / Pengadaan
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <?php if (!empty($success_message)): ?>
        <div class="alert success">
            ✅ <?php echo $success_message; ?>
        </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): // Tambahkan penampil error ?>
        <div class="alert error">
            ❌ <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
        <?php endif; ?>

        <div class="grid-container">
            <!-- Form Pengadaan Baru -->
            <div class="content-card">
                <div class="card-header">
                    <h2>📝 Buat Purchase Order</h2>
                </div>

                <form id="pengadaanForm" method="POST" action="pengadaan_process.php">
                    <div class="form-group">
                        <label>Pilih Vendor *</label>
                        <select name="idvendor" required>
                            <option value="">-- Pilih Vendor --</option>
                            <?php foreach ($vendor_list as $vendor): ?>
                            <!-- Data diambil dari v_aktif_vendor -->
                            <option value="<?php echo $vendor['idvendor']; ?>">
                                <?php echo htmlspecialchars($vendor['nama_vendor']); ?>
                                <?php echo $vendor['badan_hukum'] == 'Y' ? '(Badan Hukum)' : ''; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Pilih Barang</label>
                        <select id="selectBarang">
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($barang_list as $barang): ?>
                            <!-- ================================================================== -->
                            <!-- REVISI: Menyesuaikan nama kolom dari VIEW v_aktif_barang -->
                            <!-- ================================================================== -->
                            <option value="<?php echo $barang['idbarang']; ?>" 
                                    data-nama="<?php echo htmlspecialchars($barang['nama_barang']); ?>"
                                    data-satuan="<?php echo htmlspecialchars($barang['nama_satuan']); ?>"
                                    data-harga="<?php echo $barang['harga_beli']; ?>"> <!-- diubah dari 'harga' -->
                                <?php echo htmlspecialchars($barang['nama_barang']); ?> - 
                                Rp <?php echo number_format($barang['harga_beli'], 0, ',', '.'); ?> / 
                                <?php echo htmlspecialchars($barang['nama_satuan']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="itemList" class="item-list"></div>

                    <div class="summary-box">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <strong id="displaySubtotal">Rp 0</strong>
                        </div>
                        <div class="summary-row">
                            <!-- REVISI PPN 10% (Poin #1) -->
                            <span>PPN (10%):</span> 
                            <strong id="displayPPN">Rp 0</strong>
                        </div>
                        <div class="summary-row total">
                            <span>TOTAL:</span>
                            <strong id="displayTotal">Rp 0</strong>
                        </div>
                    </div>

                    <!-- Input-input hidden ini sudah tidak diperlukan, 
                         karena total akan dihitung oleh Trigger di backend -->
                    <!-- <input type="hidden" name="subtotal" id="inputSubtotal"> -->
                    <!-- <input type="hidden" name="ppn" id="inputPPN"> -->
                    <!-- <input type="hidden" name="total" id="inputTotal"> -->
                    
                    <!-- Kita hanya perlu mengirim item-itemnya -->
                    <input type="hidden" name="items" id="inputItems">

                    <button type="submit" class="btn-add" style="margin-top: 20px;">💾 Simpan Pengadaan</button>
                </form>
            </div>

            <!-- Riwayat Pengadaan -->
            <div class="content-card">
                <div class="card-header">
                    <h2>📋 Riwayat Pengadaan</h2>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Vendor</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($pengadaan_list) > 0): ?>
                                <?php foreach ($pengadaan_list as $pengadaan): ?>
                                <tr>
                                    <td>#<?php echo $pengadaan['idpengadaan']; ?></td>
                                    <td><?php echo htmlspecialchars($pengadaan['nama_vendor']); ?></td>
                                    <td><strong>Rp <?php echo number_format($pengadaan['total_nilai'], 0, ',', '.'); ?></strong></td>
                                    <td>
                                        <span class="badge <?php 
                                            // REVISI: Status diubah ke 'Selesai' (Poin #6)
                                            echo $pengadaan['status_pengadaan'] == 'Pending' ? 'pending' : 
                                                 ($pengadaan['status_pengadaan'] == 'Selesai' ? 'completed' : 'cancelled'); 
                                        ?>">
                                            <?php echo $pengadaan['status_pengadaan']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="pengadaan_detail.php?id=<?php echo $pengadaan['idpengadaan']; ?>" class="btn-detail">
                                            👁️ Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="icon">🛒</div>
                                            <p>Belum ada pengadaan</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        let items = []; // Variabel untuk menyimpan item

        document.getElementById('selectBarang').addEventListener('change', function() {
            if (this.value) {
                const option = this.options[this.selectedIndex];
                const idbarang = this.value;
                const nama = option.dataset.nama;
                const satuan = option.dataset.satuan;
                const harga = parseInt(option.dataset.harga);

                const existingIndex = items.findIndex(item => item.idbarang === idbarang);
                
                if (existingIndex >= 0) {
                    items[existingIndex].jumlah++;
                } else {
                    items.push({
                        idbarang: idbarang,
                        nama: nama,
                        satuan: satuan,
                        harga: harga, // Ini adalah harga beli (modal)
                        jumlah: 1
                    });
                }
                renderItems();
                this.value = ''; // Reset dropdown
            }
        });

        function renderItems() {
            const container = document.getElementById('itemList');
            container.innerHTML = '';

            items.forEach((item, index) => {
                const row = document.createElement('div');
                row.className = 'item-row';
                row.innerHTML = `
                    <div class="form-group" style="margin: 0;">
                        <input type="text" value="${item.nama}" readonly>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <input type="number" value="${item.jumlah}" min="1" 
                               onchange="updateJumlah(${index}, this.value)">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <input type="text" value="Rp ${item.harga.toLocaleString('id-ID')}" readonly>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <input type="text" value="Rp ${(item.harga * item.jumlah).toLocaleString('id-ID')}" readonly>
                    </div>
                    <button type="button" class="btn-remove" onclick="removeItem(${index})">🗑️</button>
                `;
                container.appendChild(row);
            });
            calculateTotal();
            // Update input hidden
            document.getElementById('inputItems').value = JSON.stringify(items);
        }

        function updateJumlah(index, jumlah) {
            items[index].jumlah = parseInt(jumlah);
            if (items[index].jumlah < 1) items[index].jumlah = 1; // Pastikan minimal 1
            renderItems();
        }

        function removeItem(index) {
            items.splice(index, 1);
            renderItems();
        }

        function calculateTotal() {
            const subtotal = items.reduce((sum, item) => sum + (item.harga * item.jumlah), 0);
            
            // ===================================
            // REVISI PPN 10% (Poin #1)
            // ===================================
            const ppn = Math.round(subtotal * 0.10); 
            // ===================================

            const total = subtotal + ppn;

            document.getElementById('displaySubtotal').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            document.getElementById('displayPPN').textContent = 'Rp ' + ppn.toLocaleString('id-ID');
            document.getElementById('displayTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');

            // Kita tidak perlu lagi mengirim total ke backend,
            // karena backend (Trigger) akan menghitungnya sendiri.
            // Tapi kita tetap simpan 'items'
            document.getElementById('inputItems').value = JSON.stringify(items);
        }

        document.getElementById('pengadaanForm').addEventListener('submit', function(e) {
            if (items.length === 0) {
                e.preventDefault();
                alert('Tambahkan minimal 1 barang!');
            }
        });
    </script>
</body>
</html>