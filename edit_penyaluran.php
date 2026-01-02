<?php
session_start();
include 'koneksi.php';

// Cek autentikasi dan role (Owner/Admin/HR boleh mengedit)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'owner' && $_SESSION['role'] !== 'Staff Admin' && $_SESSION['role'] !== 'Human Resource')) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$message = '';
$message_type = '';
$penyaluran_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$data_penyaluran = null;

// --- 1. READ DATA PENYALURAN LAMA ---
if ($penyaluran_id > 0) {
    // Join dengan tabel produk untuk mendapatkan harga satuan dan stok saat ini
    $sql_read = "SELECT p.*, pr.stok AS stok_saat_ini, pr.merk, pr.jenis, pr.variasi
                 FROM penyaluran p
                 JOIN produk pr ON p.produk_id = pr.produk_id
                 WHERE p.penyaluran_id = ?";
    $stmt_read = $koneksi->prepare($sql_read);
    $stmt_read->bind_param("i", $penyaluran_id);
    $stmt_read->execute();
    $result_read = $stmt_read->get_result();
    
    if ($result_read->num_rows == 1) {
        $data_penyaluran = $result_read->fetch_assoc();
        $stok_saat_ini = $data_penyaluran['stok_saat_ini'];
        $qty_lama = $data_penyaluran['qty'];
        $harga_satuan = $data_penyaluran['harga_satuan'];
    } else {
        $message = "Data Penyaluran tidak ditemukan.";
        $message_type = 'error';
    }
    $stmt_read->close();
}

// --- 2. LOGIKA UPDATE PENYALURAN DAN STOK ---
if (isset($_POST['update_penyaluran']) && $data_penyaluran) {
    $produk_id = $data_penyaluran['produk_id'];
    $tanggal_baru = $_POST['tanggal'];
    $qty_baru = (int)$_POST['qty'];

    // Hitung perbedaan kuantitas
    $perubahan_qty = $qty_baru - $qty_lama; // Jika +10, stok berkurang 10 lagi. Jika -10, stok bertambah 10.
    $stok_setelah_perubahan = $stok_saat_ini - $perubahan_qty;

    if ($stok_setelah_perubahan < 0) {
        $message = "Gagal memperbarui: Stok tidak mencukupi untuk kuantitas baru. Stok tersedia: " . ($stok_saat_ini + $qty_lama);
        $message_type = 'error';
    } else {
        // Hitung total baru
        $total_baru = $harga_satuan * $qty_baru;

        // 1. UPDATE TABEL PRODUK (STOK)
        // Stok diperbarui berdasarkan perubahan qty (stok lama + qty lama - qty baru)
        $sql_update_stok = "UPDATE produk SET stok = stok - ? WHERE produk_id = ?";
        $stmt_stok = $koneksi->prepare($sql_update_stok);
        $stmt_stok->bind_param("ii", $perubahan_qty, $produk_id);
        
        // 2. UPDATE TABEL PENYALURAN
        $sql_update_penyaluran = "UPDATE penyaluran SET tanggal=?, qty=?, total=? WHERE penyaluran_id=?";
        $stmt_penyaluran = $koneksi->prepare($sql_update_penyaluran);
        $stmt_penyaluran->bind_param("sidi", $tanggal_baru, $qty_baru, $total_baru, $penyaluran_id);

        if ($stmt_stok->execute() && $stmt_penyaluran->execute()) {
            header("Location: laporan_penyaluran.php?msg=Data%20penyaluran%20berhasil%20diperbarui%20dan%20stok%20telah%20disesuaikan.&type=success");
            exit();
        } else {
            $message = "Gagal memperbarui data: " . $koneksi->error;
            $message_type = 'error';
        }
        $stmt_stok->close();
        $stmt_penyaluran->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Penyaluran</title>
        <style>
        :root {
            --color-primary: #5D50A0; 
            --color-secondary: #F8F8F8;
            --color-text-dark: #333333;
            --color-success: #4CAF50;
            --color-error: #D32F2F;
            --color-card-bg: #FFFFFF;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--color-secondary);
            color: var(--color-text-dark);
        }
        
        /* HEADER/NAVIGASI */
        .header {
            background-color: var(--color-primary);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        .nav-menu {
            display: flex;
            gap: 20px;
        }
        .nav-item {
            position: relative;
        }
        .nav-item > a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            display: block;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .nav-item > a:hover {
            background-color: #4A4080;
        }
        
        /* DROPDOWN */
        .dropdown-content {
            display: none;
            position: absolute;
            background-color: white;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 5px;
            top: 100%; /* Turun di bawah link utama */
            left: 0;
        }
        .dropdown-content a {
            color: var(--color-text-dark);
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            white-space: nowrap;
        }
        .dropdown-content a:hover {
            background-color: var(--color-secondary);
        }
        .nav-item:hover .dropdown-content {
            display: block;
        }

        /* MAIN CONTENT */
        .main-content {
            padding: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: var(--color-primary);
            margin-bottom: 25px;
        }
        
        /* PROFIL CARD */
        .profile-card {
            background: var(--color-card-bg);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        .profile-card h3 {
            border-bottom: 2px solid var(--color-primary);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .profile-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .profile-info td {
            padding: 8px 0;
        }
        .profile-info td:first-child {
            font-weight: bold;
            width: 200px;
        }
        .no-data-msg {
            padding: 20px;
            background-color: #ffe0b2; /* Orange light */
            color: #e65100; /* Orange dark */
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            margin-top: 20px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 10px;
                padding: 15px;
            }
            .nav-menu {
                flex-direction: column;
                gap: 5px;
                width: 100%;
            }
            .nav-item {
                width: 100%;
            }
            .nav-item > a {
                text-align: center;
            }
            .dropdown-content {
                position: static;
                width: 100%;
            }
            .profile-info td {
                display: block;
                width: 100% !important;
            }
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: bold;
        }
        .alert.error { background-color: #ffebee; color: var(--color-error); border: 1px solid var(--color-error); }
        .alert.success { background-color: #e8f5e9; color: var(--color-success); border: 1px solid var(--color-success); }
        
        .section-card {
            background: var(--color-card-bg);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        .btn-add {
            background-color: var(--color-success);
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
            display: inline-block;
            text-decoration: none;
        }
        .btn-add:hover {
            background-color: #388E3C;
        }
        
        /* TABLE STYLING */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th, .data-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .data-table th {
            background-color: #eee;
            color: var(--color-text-dark);
        }
        .data-table tr:nth-child(even) {
            background-color: var(--color-secondary);
        }
        
        .action-link {
            text-decoration: none;
            color: var(--color-primary);
            margin-right: 10px;
        }
        .action-link.delete {
            color: var(--color-error);
        }

        /* FORM STYLING */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .form-actions button {
            background-color: var(--color-primary);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-canc {
            background-color: white;
            color: #5D50A0;
            padding: 10px 15px;
            border: 2;
            border-color: #5D50A0;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
            display: inline-block;
            text-decoration: none;
            padding: 10px 20px;
            cursor: pointer;
        }
        
    </style>
</head>
<body>
    <div class="main-content">
        <h1>📝 Edit Laporan Penyaluran</h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($data_penyaluran): ?>
            <div class="section-card">
                <h3>Produk : <?php echo htmlspecialchars($data_penyaluran['merk'] . ' (' . $data_penyaluran['variasi'] . ')'); ?></h3>
                <p>Harga Satuan: Rp. <?php echo number_format($data_penyaluran['harga_satuan'], 0, ',', '.'); ?></p>
                <p>Stok Tersedia : <?php echo number_format($stok_saat_ini + $qty_lama, 0); ?></p>
                
                <form method="POST" action="edit_penyaluran.php?id=<?php echo $penyaluran_id; ?>">
                    <div class="form-group">
                        <label for="tanggal">Tanggal Penyaluran:</label>
                        <input type="date" id="tanggal" name="tanggal" value="<?php echo htmlspecialchars($data_penyaluran['tanggal']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="qty">Kuantitas (Qty) Baru:</label>
                        <input type="number" id="qty" name="qty" value="<?php echo $data_penyaluran['qty']; ?>" required min="1" oninput="calculateTotal()">
                    </div>
                    
                    <p>Total Penyaluran : <span id="total-display">Rp. <?php echo number_format($data_penyaluran['total'], 0, ',', '.'); ?></span></p>

                    <div class="form-actions">
                        <button type="submit" name="update_penyaluran">Simpan</button>
                        <a class="btn-canc" href="laporan_penyaluran.php">Batal</a>
                    </div>
                </form>
            </div>
            
            <script>
                // Skrip untuk menghitung total baru secara realtime di sisi klien
                function calculateTotal() {
                    const harga = <?php echo $harga_satuan; ?>;
                    const qty = parseFloat(document.getElementById('qty').value) || 0;
                    const total = harga * qty;
                    
                    document.getElementById('total-display').textContent = 'Rp. ' + total.toLocaleString('id-ID');
                }
                document.addEventListener('DOMContentLoaded', calculateTotal);
            </script>
        <?php else: ?>
            <div class="alert error">Data tidak valid atau tidak ditemukan.</div>
        <?php endif; ?>
    </div>
</body>
</html>
