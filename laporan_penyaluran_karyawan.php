<?php
session_start();
include 'koneksi.php';

// Cek autentikasi & Role yang diizinkan (Karyawan, bukan Owner)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] === 'owner')) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role'];
$instansi_id = isset($_SESSION['instansi_id']) ? $_SESSION['instansi_id'] : 0; 
$instansi_name = isset($_SESSION['instansi_name']) ? $_SESSION['instansi_name'] : 'N/A'; 

if ($instansi_id == 0) {
    header("Location: dashboard_karyawan.php?msg=Instansi%20belum%20ditentukan&type=error");
    exit();
}

$message = isset($_GET['msg']) ? $_GET['msg'] : '';
$message_type = isset($_GET['type']) ? $_GET['type'] : '';


// --- LOGIKA INPUT PENYALURAN BARU (Otomatis Kurangi Stok) ---
if (isset($_POST['tambah_penyaluran'])) {
    $tanggal = $_POST['tanggal'];
    $produk_id = (int)$_POST['produk_id'];
    $qty = (int)$_POST['qty'];

    if ($qty > 0) {
        // 1. Ambil data produk (harga dan stok)
        $sql_produk = "SELECT harga, stok FROM produk WHERE produk_id = ? AND instansi_id = ?";
        $stmt_produk = $koneksi->prepare($sql_produk);
        $stmt_produk->bind_param("ii", $produk_id, $instansi_id);
        $stmt_produk->execute();
        $res_produk = $stmt_produk->get_result();
        $data_produk = $res_produk->fetch_assoc();
        $stmt_produk->close();

        if ($data_produk && $data_produk['stok'] >= $qty) {
            $harga_satuan = $data_produk['harga'];
            
            // 2. Insert Transaksi Penyaluran
            $sql_insert = "INSERT INTO penyaluran (tanggal, instansi_id, produk_id, qty, harga_satuan) VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $koneksi->prepare($sql_insert);
            $stmt_insert->bind_param("siiid", $tanggal, $instansi_id, $produk_id, $qty, $harga_satuan);
            
            if ($stmt_insert->execute()) {
                // 3. Update Stok (KURANGI STOK)
                $sql_update_stok = "UPDATE produk SET stok = stok - ? WHERE produk_id = ?";
                $stmt_update_stok = $koneksi->prepare($sql_update_stok);
                $stmt_update_stok->bind_param("ii", $qty, $produk_id);
                $stmt_update_stok->execute();
                $stmt_update_stok->close();

                $message = "Penyaluran berhasil dicatat dan Stok telah dikurangi!";
                $message_type = 'success';
            } else {
                $message = db_error($koneksi, "Gagal mencatat penyaluran.");
                $message_type = 'error';
            }
            $stmt_insert->close();
        } else {
            $message = "Stok tidak mencukupi atau produk tidak valid/bukan milik instansi ini.";
            $message_type = 'error';
        }
    } else {
        $message = "Kuantitas tidak valid.";
        $message_type = 'error';
    }
    header("Location: laporan_penyaluran_karyawan.php?msg=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// --- LOGIKA HAPUS PENYALURAN (Otomatis Tambah Stok) ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    
    // 1. Ambil QTY dan Produk ID sebelum hapus
    $sql_check = "SELECT produk_id, qty FROM penyaluran WHERE penyaluran_id = ? AND instansi_id = ?";
    $stmt_check = $koneksi->prepare($sql_check);
    $stmt_check->bind_param("ii", $delete_id, $instansi_id);
    $stmt_check->execute();
    $data_delete = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    if ($data_delete) {
        $produk_id_del = $data_delete['produk_id'];
        $qty_del = $data_delete['qty'];

        // 2. Hapus Transaksi Penyaluran
        $sql_delete = "DELETE FROM penyaluran WHERE penyaluran_id = ?";
        $stmt_delete = $koneksi->prepare($sql_delete);
        $stmt_delete->bind_param("i", $delete_id);
        
        if ($stmt_delete->execute() && $stmt_delete->affected_rows > 0) {
            // 3. Update Stok (TAMBAH STOK KEMBALI)
            $sql_revert_stok = "UPDATE produk SET stok = stok + ? WHERE produk_id = ?";
            $stmt_revert_stok = $koneksi->prepare($sql_revert_stok);
            $stmt_revert_stok->bind_param("ii", $qty_del, $produk_id_del);
            $stmt_revert_stok->execute();
            $stmt_revert_stok->close();

            $message = "Penyaluran berhasil dihapus dan Stok telah dikembalikan.";
            $message_type = 'success';
        } else {
            $message = "Gagal menghapus atau data tidak ditemukan.";
            $message_type = 'error';
        }
        $stmt_delete->close();
    } else {
        $message = "Data transaksi tidak valid atau bukan milik Instansi Anda.";
        $message_type = 'error';
    }
    header("Location: laporan_penyaluran_karyawan.php?msg=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// --- AMBIL DATA PRODUK UNTUK DROPDOWN INPUT ---
$produk_options = [];
$sql_produk_opt = "SELECT produk_id, merk, jenis, variasi, harga, stok FROM produk WHERE instansi_id = ? AND stok > 0 ORDER BY merk";
$stmt_produk_opt = $koneksi->prepare($sql_produk_opt);
$stmt_produk_opt->bind_param("i", $instansi_id);
$stmt_produk_opt->execute();
$result_produk_opt = $stmt_produk_opt->get_result();
while ($row = $result_produk_opt->fetch_assoc()) {
    $produk_options[] = $row;
}
$stmt_produk_opt->close();


// --- AMBIL DATA PENYALURAN UNTUK DITAMPILKAN ---
$data_penyaluran = [];
$sql_view = "SELECT p.*, pr.merk, pr.jenis, pr.variasi FROM penyaluran p 
             JOIN produk pr ON p.produk_id = pr.produk_id 
             WHERE p.instansi_id = ? 
             ORDER BY p.tanggal DESC, p.penyaluran_id DESC";
$stmt_view = $koneksi->prepare($sql_view);
$stmt_view->bind_param("i", $instansi_id);
$stmt_view->execute();
$result_view = $stmt_view->get_result();
while ($row = $result_view->fetch_assoc()) {
    $data_penyaluran[] = $row;
}
$stmt_view->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penyaluran Harian - Karyawan</title>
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
            border: 2px;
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
    <header class="header">
        <?php include 'navigasi_karyawan.php'; ?>
    </header>

    <div class="main-content">
        <h1>💰 Catat Penyaluran Instansi: <?php echo htmlspecialchars($instansi_name); ?></h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="section-card">
            <h2>Input Penyaluran Baru</h2>
            <form method="POST" action="laporan_penyaluran_karyawan.php">
                <p>Pencatatan ini akan mengurangi Stok Instansi: **<?php echo htmlspecialchars($instansi_name); ?>**</p>
                
                <div class="form-group"><label for="tanggal">Tanggal:</label><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required></div>
                
                <div class="form-group">
                    <label for="produk_id">Produk (Stok Tersedia):</label>
                    <select name="produk_id" required>
                        <?php if (empty($produk_options)): ?>
                            <option value="">-- Tidak Ada Produk atau Stok Habis --</option>
                        <?php endif; ?>
                        <?php foreach ($produk_options as $produk): ?>
                            <option value="<?php echo $produk['produk_id']; ?>">
                                <?php echo htmlspecialchars($produk['merk'] . ' - ' . $produk['jenis'] . ' (' . $produk['variasi'] . ') | Stok: ' . $produk['stok'] . ' | Harga: ' . format_rp($produk['harga'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group"><label for="qty">Kuantitas (QTY):</label><input type="number" name="qty" required min="1"></div>
                
                <div class="form-actions"><button type="submit" name="tambah_penyaluran">Catat Penyaluran</button></div>
            </form>
        </div>

        <div class="section-card">
            <h2>Daftar Penyaluran Anda</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>QTY</th>
                        <th>Harga Satuan</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data_penyaluran)): ?>
                        <tr><td colspan="6" style="text-align: center;">Belum ada data penyaluran untuk Instansi ini.</td></tr>
                    <?php else: ?>
                        <?php $grand_total = 0; ?>
                        <?php foreach ($data_penyaluran as $data): ?>
                            <?php $total = $data['qty'] * $data['harga_satuan']; $grand_total += $total; ?>
                            <tr>
                                <td><?php echo htmlspecialchars(date('d-m-Y', strtotime($data['tanggal']))); ?></td>
                                <td><?php echo htmlspecialchars($data['merk'] . ' - ' . $data['jenis']); ?></td>
                                <td><?php echo number_format($data['qty']); ?></td>
                                <td><?php echo format_rp($data['harga_satuan']); ?></td>
                                <td>**<?php echo format_rp($total); ?>**</td>
                                <td>
                                    <a href="edit_penyaluran.php?id=<?php echo $data['penyaluran_id']; ?>" class="action-link">Edit</a>
                                    <a href="laporan_penyaluran_karyawan.php?action=delete&id=<?php echo $data['penyaluran_id']; ?>" onclick="return confirm('Yakin ingin menghapus data ini? (Stok akan dikembalikan)')" class="action-link delete">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tfoot>
                            <tr>
                                <td colspan="4">**GRAND TOTAL TAMPILAN**</td>
                                <td>**<?php echo format_rp($grand_total); ?>**</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>