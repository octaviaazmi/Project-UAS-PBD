<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Check if logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Database connection
$host = 'localhost'; $db = 'db_uts'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) { die("Connection failed: " . $e->getMessage()); }

$username = $_SESSION['username'];
$role = $_SESSION['nama_role'];

// 1. Ambil margin aktif
$stmt_margin = $pdo->query("SELECT fn_GetActiveMarginPercentage() AS margin_aktif");
$margin_aktif = $stmt_margin->fetchColumn();

// 2. Ambil barang aktif BESERTA STOK TERAKHIRNYA
// Kita gunakan Subquery untuk mengintip tabel kartu_stok
$query_barang = "
    SELECT 
        b.*, 
        COALESCE((
            SELECT stok 
            FROM kartu_stok ks 
            WHERE ks.idbarang = b.idbarang 
            ORDER BY idkartu_stok DESC 
            LIMIT 1
        ), 0) AS stok_sekarang
    FROM v_aktif_barang b
    WHERE b.jenis = 'B' 
    ORDER BY b.nama_barang
";
$barang_list = $pdo->query($query_barang)->fetchAll(PDO::FETCH_ASSOC);

// 3. Ambil riwayat penjualan
$penjualan_list = $pdo->query("SELECT * FROM v_riwayat_penjualan ORDER BY tanggal_penjualan DESC")->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Kasir Penjualan - InventoryPro</title>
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
        .alert.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .table-responsive { overflow-x: auto; max-height: 500px; overflow-y: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); position: sticky; top: 0; z-index: 10; }
        thead th { padding: 15px; text-align: left; color: white; font-weight: 600; font-size: 14px; }
        thead th:first-child { border-radius: 10px 0 0 0; }
        thead th:last-child { border-radius: 0 10px 0 0; }
        tbody tr { border-bottom: 1px solid #f0f0f0; transition: all 0.3s ease; }
        tbody tr:hover { background: #f8f9fa; }
        tbody td { padding: 15px; color: #333; font-size: 14px; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .btn-detail { padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; transition: all 0.3s ease; text-decoration: none; display: inline-block; }
        .btn-detail:hover { background: #5568d3; transform: translateY(-2px); }
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state .icon { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }
        @media (max-width: 1200px) { .grid-container { grid-template-columns: 1fr; } }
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
             <?php if ($role == 'Super Admin'): ?>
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
             <?php endif; ?>
             
             <div class="menu-section-title">🔄 TRANSAKSI</div>
             <?php if ($role == 'Super Admin'): ?>
                 <a href="pengadaan.php" class="menu-item">
                     <span class="icon">🛒</span>
                     <span>Pengadaan</span>
                 </a>
                 <a href="penerimaan.php" class="menu-item">
                     <span class="icon">📥</span>
                     <span>Penerimaan</span>
                 </a>
             <?php endif; ?>
             
             <a href="penjualan.php" class="menu-item active">
                <span class="icon">💰</span>
                <span>Penjualan</span>
             </a>
             <a href="retur.php" class="menu-item">
                <span class="icon">↩️</span>
                <span>Retur</span>
             </a>
             
             <div class="menu-section-title">📊 LAPORAN</div>
             <?php if ($role == 'Super Admin'): ?>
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

    <div class="main-content">
        <div class="top-bar">
            <div>
                <h1>💰 Kasir Penjualan</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / Transaksi / Penjualan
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
            <div class="content-card">
                <div class="card-header">
                    <h2>🛒 Keranjang Belanja</h2>
                </div>

                <form id="penjualanForm" method="POST" action="penjualan_process.php">
                    <div class="form-group">
                        <label>Kasir:</label>
                        <input type="text" value="<?php echo htmlspecialchars($username); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Margin Penjualan Aktif:</label>
                        <input type="text" value="<?php echo $margin_aktif; ?>%" readonly>
                    </div>

                    <div class="form-group">
                        <label>Pilih Barang (Hanya Stok > 0)</label>
                        <select id="selectBarang">
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($barang_list as $barang): ?>
                                <?php 
                                    // Ambil stok dari query
                                    $stok = intval($barang['stok_sekarang']);
                                    // Logika DISABLED: Jika stok 0, matikan opsi ini
                                    $disabled = ($stok <= 0) ? 'disabled' : '';
                                    $stok_text = ($stok <= 0) ? '(STOK HABIS)' : "(Stok: $stok)";
                                    $style = ($stok <= 0) ? 'color: red;' : '';
                                ?>
                                <option value="<?php echo $barang['idbarang']; ?>" 
                                        data-nama="<?php echo htmlspecialchars($barang['nama_barang']); ?>"
                                        data-satuan="<?php echo htmlspecialchars($barang['nama_satuan']); ?>"
                                        data-harga_beli="<?php echo $barang['harga_beli']; ?>"
                                        data-stok="<?php echo $stok; ?>"
                                        <?php echo $disabled; ?>
                                        style="<?php echo $style; ?>">
                                    <?php echo htmlspecialchars($barang['nama_barang']) . " $stok_text"; ?>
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
                            <span>PPN (10%):</span> 
                            <strong id="displayPPN">Rp 0</strong>
                        </div>
                        <div class="summary-row total">
                            <span>TOTAL:</span>
                            <strong id="displayTotal">Rp 0</strong>
                        </div>
                    </div>
                    
                    <input type="hidden" name="items" id="inputItems">

                    <button type="submit" class="btn-add" style="margin-top: 20px;">💰 Proses Pembayaran</button>
                </form>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h2>📋 Riwayat Penjualan Hari Ini</h2>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Waktu</th>
                                <th>Kasir</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($penjualan_list) > 0): ?>
                                <?php foreach ($penjualan_list as $penjualan): ?>
                                <tr>
                                    <td>#<?php echo $penjualan['idpenjualan']; ?></td>
                                    <td><?php echo date('H:i:s', strtotime($penjualan['tanggal_penjualan'])); ?></td>
                                    <td><?php echo htmlspecialchars($penjualan['nama_kasir']); ?></td>
                                    <td><strong>Rp <?php echo number_format($penjualan['total_nilai'], 0, ',', '.'); ?></strong></td>
                                    <td>
                                        <a href="penjualan_detail.php?id=<?php echo $penjualan['idpenjualan']; ?>" class="btn-detail">
    👁️ Detail
</a>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5"><div class="empty-state">Belum ada penjualan hari ini.</div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        let items = [];
        const margin_aktif = <?php echo $margin_aktif / 100; ?>; 

        document.getElementById('selectBarang').addEventListener('change', function() {
            if (this.value) {
                const option = this.options[this.selectedIndex];
                
                // Validasi Stok di JS (Double Check)
                const stok = parseInt(option.dataset.stok);
                if (stok <= 0) {
                    alert("Maaf, stok barang ini habis!");
                    this.value = '';
                    return;
                }

                const idbarang = this.value;
                const nama = option.dataset.nama;
                const satuan = option.dataset.satuan;
                const harga_beli = parseInt(option.dataset.harga_beli);
                
                // Hitung harga jual
                const harga_jual = Math.round(harga_beli * (1 + margin_aktif));

                const existingIndex = items.findIndex(item => item.idbarang === idbarang);
                
                if (existingIndex >= 0) {
                    // Cek stok sebelum nambah
                    if (items[existingIndex].jumlah + 1 > stok) {
                        alert("Stok tidak mencukupi! Sisa stok: " + stok);
                    } else {
                        items[existingIndex].jumlah++;
                    }
                } else {
                    items.push({
                        idbarang: idbarang,
                        nama: nama,
                        satuan: satuan,
                        harga_jual: harga_jual, 
                        jumlah: 1,
                        stok_max: stok // Simpan info stok max
                    });
                }
                renderItems();
                this.value = '';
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
                        <small style="color: #666;">Sisa Stok: ${item.stok_max - item.jumlah}</small>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <input type="number" value="${item.jumlah}" min="1" max="${item.stok_max}"
                               onchange="updateJumlah(${index}, this.value)">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <input type="text" value="Rp ${item.harga_jual.toLocaleString('id-ID')}" readonly>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <input type="text" value="Rp ${(item.harga_jual * item.jumlah).toLocaleString('id-ID')}" readonly>
                    </div>
                    <button type="button" class="btn-remove" onclick="removeItem(${index})">🗑️</button>
                `;
                container.appendChild(row);
            });
            calculateTotal();
            document.getElementById('inputItems').value = JSON.stringify(items);
        }

        function updateJumlah(index, jumlah) {
            let qty = parseInt(jumlah);
            if (qty < 1) qty = 1;
            
            // Validasi Stok saat edit jumlah
            if (qty > items[index].stok_max) {
                alert("Jumlah melebihi stok tersedia! Stok saat ini: " + items[index].stok_max);
                qty = items[index].stok_max;
            }
            
            items[index].jumlah = qty;
            renderItems();
        }

        function removeItem(index) {
            items.splice(index, 1);
            renderItems();
        }

        function calculateTotal() {
            const subtotal = items.reduce((sum, item) => sum + (item.harga_jual * item.jumlah), 0);
            const ppn = Math.round(subtotal * 0.10); 
            const total = subtotal + ppn;

            document.getElementById('displaySubtotal').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            document.getElementById('displayPPN').textContent = 'Rp ' + ppn.toLocaleString('id-ID');
            document.getElementById('displayTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('inputItems').value = JSON.stringify(items);
        }

        document.getElementById('penjualanForm').addEventListener('submit', function(e) {
            if (items.length === 0) {
                e.preventDefault();
                alert('Keranjang belanja masih kosong!');
            }
        });
    </script>
</body>
</html>