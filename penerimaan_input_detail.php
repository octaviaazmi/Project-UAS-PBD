<!-- 
===========================================
NAMA FILE: penerimaan_input_detail.php (REVISI FINAL - UI & LOGIKA "CICIL")
===========================================
- UI InventoryPro LENGKAP (CSS, Sidebar, Top-Bar)
- LOGIKA "3 Coklat vs 2 Diterima" SUDAH ADA dan TIDAK NaN
- Tombol "Cicil" dan "Finalisasi"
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
if (!isset($_GET['id_penerimaan']) || !isset($_GET['id_pengadaan'])) {
    $_SESSION['error_message'] = "Link tidak valid atau sesi telah berakhir.";
    header('Location: penerimaan.php');
    exit;
}

$idpenerimaan = intval($_GET['id_penerimaan']);
$idpengadaan = intval($_GET['id_pengadaan']);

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

// Ambil info PO (Pengadaan) untuk ditampilkan
$stmt_po = $pdo->prepare("SELECT * FROM v_riwayat_pengadaan WHERE idpengadaan = ?");
$stmt_po->execute([$idpengadaan]);
$po_info = $stmt_po->fetch(PDO::FETCH_ASSOC);

// Ambil info Penerimaan (terutama untuk 'catatan')
$stmt_pen = $pdo->prepare("SELECT * FROM penerimaan WHERE idpenerimaan = ?");
$stmt_pen->execute([$idpenerimaan]);
$penerimaan_info = $stmt_pen->fetch(PDO::FETCH_ASSOC);

if (!$po_info || !$penerimaan_info) {
    $_SESSION['error_message'] = "Data penerimaan atau pengadaan tidak ditemukan.";
    header('Location: penerimaan.php');
    exit;
}

// Ambil detail barang yang SUDAH DITERIMA di penerimaan INI
$stmt_received = $pdo->prepare("SELECT idbarang, jumlah_terima FROM detail_penerimaan WHERE idpenerimaan = ?");
$stmt_received->execute([$idpenerimaan]);
$received_items = $stmt_received->fetchAll(PDO::FETCH_KEY_PAIR); // Format: [idbarang => jumlah_terima]

$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
unset($_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Detail Penerimaan - InventoryPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- INI ADALAH UI LENGKAP-MU -->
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
        .form-group textarea {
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
        .form-group textarea:focus {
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
        .btn-add:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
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
            display: block; /* Diubah dari none */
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
        .item-penerimaan {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 2px solid #e0e0e0;
        }
        .item-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .item-name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
        }
        .item-dipesan {
            color: #666;
            font-size: 13px;
        }
        /* CSS BARU untuk info sisa */
        .item-info-cicil {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 13px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
        }
        .item-sisa {
            color: #dc3545;
            font-weight: 600;
        }

        .input-terima {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
         /* CSS BARU untuk 2 tombol */
        .button-group-cicil { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 15px; 
            margin-top: 20px; 
        }
        .btn-simpan-cicilan { 
            padding: 12px 20px; 
            background: #6c757d; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            cursor: pointer; 
            font-weight: 600; 
            font-size: 14px; 
            transition: all 0.3s ease; 
            width: 100%; 
        }
        .btn-simpan-cicilan:hover { background: #5a6268; }
        .btn-finalisasi { 
            padding: 12px 20px; 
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
        .btn-finalisasi:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .btn-finalisasi:disabled, .btn-simpan-cicilan:disabled { 
            background: #ccc; 
            cursor: not-allowed; 
            transform: none; 
            box-shadow: none;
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
             <div class="menu-section-title">🔄 TRANSAKSI</div>
             <a href="pengadaan.php" class="menu-item">
                 <span class="icon">🛒</span>
                 <span>Pengadaan</span>
             </a>
             <a href="penerimaan.php" class="menu-item active"> <!-- Tandai sebagai aktif -->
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
                <h1>📥 Input Detail Penerimaan</h1>
                <div class="breadcrumb">
                    <a href="dashboard.php">Dashboard</a> / <a href="penerimaan.php">Penerimaan</a> / Input Detail
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <?php if (!empty($error_message)): ?>
        <div class="alert error">
            ❌ <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- UI KONTEN UTAMA YANG SEKARANG SUDAH RAPI -->
        <div class="content-card">
            <div class="card-header">
                <h2>📦 Terima Barang (Langkah 2/2) - ID: #<?php echo $idpenerimaan; ?></h2>
            </div>
            
            <div class="pengadaan-info show">
                 <div class="info-row">
                    <span class="info-label">Menerima dari PO:</span>
                    <span class="info-value">#<?php echo $po_info['idpengadaan']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Vendor:</span>
                    <span class="info-value"><?php echo htmlspecialchars($po_info['nama_vendor']); ?></span>
                </div>
            </div>

            <!-- Form ini akan mengirim data ke prosesor final -->
            <form id="penerimaanDetailForm" method="POST" action="penerimaan_detail_process.php">
                
                <input type="hidden" name="idpenerimaan" value="<?php echo $idpenerimaan; ?>">
                <input type="hidden" name="idpengadaan" value="<?php echo $idpengadaan; ?>">
                
                <h3 style="margin-top: 20px; margin-bottom: 10px;">Detail Barang Diterima</h3>
                
                <div id="itemContainer">
                    <p style="text-align: center; color: #999; padding: 20px;">Memuat detail barang...</p>
                </div>

                <!-- Kolom Catatan yang bisa diedit -->
                <div class="form-group" style="margin-top: 20px;">
                    <label>Catatan (Edit jika perlu):</label>
                    <textarea name="catatan" class="form-group"><?php echo htmlspecialchars($penerimaan_info['catatan']); ?></textarea>
                </div>

                <!-- Tombol dinamis untuk "Cicil" -->
                 <div class="button-group-cicil">
                    <button type="submit" name="aksi" value="simpan_cicilan" class="btn-simpan-cicilan" id="btnSubmitCicilan" disabled>
                        💾 Simpan (Sebagai Cicilan)
                    </button>
                    <button type="submit" name="aksi" value="finalisasi" class="btn-finalisasi" id="btnSubmitFinal" disabled>
                        ✅ Finalisasi Penerimaan Ini
                    </button>
                </div>
                <small style="display: block; text-align: center; margin-top: 10px; color: #666;">
                    Klik "Simpan (Sebagai Cicilan)" jika barang yang datang belum lunas. Status PO akan tetap 'Pending'.
                    <br>
                    Klik "Finalisasi" jika SEMUA barang yang datang sudah sesuai. Status PO akan di-update.
                </small>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const idpengadaan = <?php echo $idpengadaan; ?>;
        const itemContainer = document.getElementById('itemContainer');
        const btnSubmitCicilan = document.getElementById('btnSubmitCicilan');
        const btnSubmitFinal = document.getElementById('btnSubmitFinal');
        
        // Data barang yang sudah pernah di-input di penerimaan INI
        // Format: { idbarang: jumlah_terima }
        const receivedItems = <?php echo json_encode($received_items); ?>;

        // Panggil get_detail_pengadaan.php (yang sudah kita perbaiki)
        fetch(`get_detail_pengadaan.php?id=${idpengadaan}`)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                return res.json();
            })
            .then(data => {
                if (data && data.success) {
                    renderItems(data.items); 
                    btnSubmitCicilan.disabled = false;
                    btnSubmitFinal.disabled = false;
                } else {
                    let errorMsg = data.message || 'Format JSON tidak valid atau data.success bukan true.';
                    alert('Error: ' + errorMsg);
                    itemContainer.innerHTML = `<p style="text-align: center; color: red; padding: 20px;">Gagal memuat data barang. Pesan: ${errorMsg}</p>`;
                }
            })
            .catch(err => {
                console.error('Fetch Error:', err);
                alert('Terjadi kesalahan saat mengambil data barang. Cek Console (F12).');
                itemContainer.innerHTML = '<p style="text-align: center; color: red; padding: 20px;">Terjadi kesalahan JS. Cek Console (F12) untuk detail.</p>';
            });

        // =================================================================
        // INI ADALAH LOGIKA YANG KAMU MAU (3 Coklat vs 2 Diterima)
        // =================================================================
        function renderItems(items) {
            itemContainer.innerHTML = '';
            
            items.forEach((item, index) => {
                const div = document.createElement('div');
                div.className = 'item-penerimaan';
                
                // Ambil data dari FUNCTION `fn_GetSisaPesanan` di DB
                const sisa = parseInt(item.jumlah_sisa);
                
                // Cek apakah barang ini sudah pernah diinput di penerimaan INI
                // Jika ya, gunakan angka itu. Jika tidak (masih 0), default-nya 0.
                const jumlah_sebelumnya = receivedItems[item.idbarang] || 0;
                
                // REVISI LOGIKA INPUT:
                // 'value' (jumlah default) sekarang adalah 0 (jika baru) atau 'jumlah_sebelumnya' (jika edit)
                // 'max' (validasi) adalah 'sisa'
                
                div.innerHTML = `
                    <div class="item-header">
                        <div class="item-name">${item.nama_barang}</div>
                    </div>
                    <!-- INFO CICILAN -->
                    <div class="item-info-cicil">
                        <span class="item-dipesan">Total Dipesan: ${item.jumlah} ${item.nama_satuan}</span>
                        <span class="item-sisa">Sisa Belum Diterima: ${sisa}</span>
                    </div>
                    <div class="input-terima">
                        <div class="form-group" style="margin: 0;">
                            <label>Jumlah Diterima (Kali Ini) *</label>
                            <input type="number" name="jumlah_terima[]" 
                                   min="0" max="${sisa}" 
                                   value="${jumlah_sebelumnya}" required 
                                   placeholder="Maks: ${sisa}">
                            
                            <input type="hidden" name="idbarang[]" value="${item.idbarang}">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label>Harga Satuan (Otomatis)</label>
                            <input type="number" name="harga_satuan[]" 
                                   value="${item.harga_satuan}" 
                                   placeholder="Default: ${item.harga_satuan}">
                        </div>
                    </div>
                `;
                itemContainer.appendChild(div);
            });
        }
        
        // Validasi sebelum submit
        document.getElementById('penerimaanDetailForm').addEventListener('submit', function(e) {
            const jumlahInputs = document.querySelectorAll('input[name="jumlah_terima[]"]');
            let hasInput = false;
            let overLimit = false;

            jumlahInputs.forEach(input => {
                let val = parseInt(input.value);
                let max = parseInt(input.max);
                if (val > 0) {
                    hasInput = true;
                }
                if (val > max) {
                    overLimit = true;
                }
            });

            if (!hasInput) {
                e.preventDefault();
                alert('Minimal terima 1 barang (isi jumlah > 0)!');
            }
             if (overLimit) {
                e.preventDefault();
                // Ini akan ditolak oleh TRIGGER, tapi kita cegah dulu di JS
                alert('Error: Jumlah diterima tidak boleh melebihi Sisa Belum Diterima!');
            }
        });
    });
    </script>
</body>
</html>