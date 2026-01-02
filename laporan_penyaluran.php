<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';
$can_access = ($user_role == 'owner' || $user_role == 'Staff Admin' || $user_role == 'Human Resource');

if (!$can_access) {
    header("Location: dashboard_owner.php"); // Atau dashboard yang relevan
    exit();
}

// Dapatkan Instansi ID yang relevan untuk dropdown
$instansi_options = [];
if ($user_role == 'owner') {
    $sql_instansi = "SELECT instansi_id, nama_instansi FROM instansi WHERE owner_id = ?";
    $stmt = $koneksi->prepare($sql_instansi);
    $stmt->bind_param("i", $user_id);
} else {
    $sql_instansi = "SELECT i.instansi_id, i.nama_instansi FROM karyawan k JOIN instansi i ON k.instansi_id = i.instansi_id WHERE k.karyawan_id = ?";
    $stmt = $koneksi->prepare($sql_instansi);
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $instansi_options[] = $row;
}
$stmt->close();

$selected_instansi_id = isset($_POST['instansi_filter']) ? $_POST['instansi_filter'] : (isset($instansi_options[0]['instansi_id']) ? $instansi_options[0]['instansi_id'] : null);
$selected_date = isset($_POST['tanggal_filter']) ? $_POST['tanggal_filter'] : date('Y-m-d');


// --- LOGIKA TAMBAH PENYALURAN ---
if (isset($_POST['tambah_penyaluran'])) {
    $tanggal = $_POST['tanggal'];
    $instansi_id = $_POST['instansi_id'];
    $produk_id = $_POST['produk_id'];
    $qty = $_POST['qty'];

    // Ambil harga saat ini dan cek stok
    $sql_produk_info = "SELECT harga, stok FROM produk WHERE produk_id = ?";
    $stmt_info = $koneksi->prepare($sql_produk_info);
    $stmt_info->bind_param("i", $produk_id);
    $stmt_info->execute();
    $produk_info = $stmt_info->get_result()->fetch_assoc();
    $stmt_info->close();

    if (!$produk_info || $produk_info['stok'] < $qty) {
        $message = "Stok tidak mencukupi atau produk tidak ditemukan.";
        $message_type = 'error';
    } else {
        $harga_satuan = $produk_info['harga'];
        
        // 1. Masukkan data penyaluran
        $sql_insert = "INSERT INTO penyaluran (tanggal, instansi_id, produk_id, qty, harga_satuan) VALUES (?, ?, ?, ?, ?)";
        $stmt_insert = $koneksi->prepare($sql_insert);
        $stmt_insert->bind_param("siiid", $tanggal, $instansi_id, $produk_id, $qty, $harga_satuan);

        // 2. Update stok
        $sql_update_stok = "UPDATE produk SET stok = stok - ? WHERE produk_id = ?";
        $stmt_update = $koneksi->prepare($sql_update_stok);
        $stmt_update->bind_param("ii", $qty, $produk_id);

        if ($stmt_insert->execute() && $stmt_update->execute()) {
            $message = "Laporan penyaluran berhasil ditambahkan dan stok telah diperbarui.";
            $message_type = 'success';
        } else {
            $message = "Gagal menyimpan data penyaluran: " . $koneksi->error;
            $message_type = 'error';
        }
        $stmt_insert->close();
        $stmt_update->close();
    }
}

// --- AMBIL DATA PENYALURAN (1 bulan terakhir) ---
$penyaluran_list = [];
if ($selected_instansi_id) {
    $one_month_ago = date('Y-m-d', strtotime('-30 days'));
    
    $sql_penyaluran = "SELECT p.*, i.nama_instansi, pr.merk, pr.jenis, pr.variasi
                       FROM penyaluran p
                       JOIN instansi i ON p.instansi_id = i.instansi_id
                       JOIN produk pr ON p.produk_id = pr.produk_id
                       WHERE p.instansi_id = ? AND p.tanggal >= ?
                       ORDER BY p.tanggal DESC";
    $stmt_penyaluran = $koneksi->prepare($sql_penyaluran);
    $stmt_penyaluran->bind_param("is", $selected_instansi_id, $one_month_ago);
    $stmt_penyaluran->execute();
    $result_penyaluran = $stmt_penyaluran->get_result();
    while ($row = $result_penyaluran->fetch_assoc()) {
        $penyaluran_list[] = $row;
    }
    $stmt_penyaluran->close();
}

// Ambil daftar produk untuk dropdown tambah penyaluran
$produk_options = [];
if ($selected_instansi_id) {
    $sql_produk = "SELECT produk_id, merk, jenis, variasi, harga FROM produk WHERE instansi_id = ?";
    $stmt_produk = $koneksi->prepare($sql_produk);
    $stmt_produk->bind_param("i", $selected_instansi_id);
    $stmt_produk->execute();
    $result_produk = $stmt_produk->get_result();
    while ($row = $result_produk->fetch_assoc()) {
        $produk_options[] = $row;
    }
    $stmt_produk->close();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penyaluran</title>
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
    <div class="logo">Manajemen Bisnis | Owner: <?php echo htmlspecialchars($_SESSION['username']); ?></div>
    <nav class="nav-menu">
        <div class="nav-item"><a href="dashboard_owner.php">Dashboard</a></div>
        <div class="nav-item"><a href="daftar_instansi.php">Daftar Instansi</a></div>
        <div class="nav-item"><a href="daftar_karyawan.php">Daftar Karyawan</a></div>
        <div class="nav-item"><a href="logout.php">Log Out</a></div>
    </nav>
</header>

    <div class="main-content">
        <h1>Laporan Penyaluran (1 Bulan Terakhir)</h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (empty($instansi_options)): ?>
            <div class="alert error">Anda belum memiliki instansi untuk mengelola laporan.</div>
            <?php exit; ?>
        <?php endif; ?>

        <a href="#" class="btn-add" onclick="document.getElementById('form-tambah').style.display='block';">Tambah Penyaluran</a>

        <div class="section-card" id="form-tambah" style="display:none;">
            <h3>Form Tambah Penyaluran</h3>
            <form method="POST" action="laporan_penyaluran.php">
                <div class="form-group"><label for="tanggal">Tanggal:</label><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="form-group">
                    <label for="instansi_id">Nama Instansi:</label>
                    <select id="instansi_id" name="instansi_id" required>
                        <?php foreach ($instansi_options as $instansi): ?>
                            <option value="<?php echo $instansi['instansi_id']; ?>">
                                <?php echo htmlspecialchars($instansi['nama_instansi']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="produk_id">Nama Produk (Jenis/Variasi):</label>
                    <select id="produk_id" name="produk_id" required>
                        <?php if (empty($produk_options)): ?>
                            <option value="">-- Tambah Produk dulu --</option>
                        <?php else: ?>
                            <?php foreach ($produk_options as $produk): ?>
                                <option value="<?php echo $produk['produk_id']; ?>" data-harga="<?php echo $produk['harga']; ?>">
                                    <?php echo htmlspecialchars($produk['merk'] . ' - ' . $produk['jenis'] . ' (' . $produk['variasi'] . ') | Rp. ' . number_format($produk['harga'], 0)); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group"><label for="qty">Qty:</label><input type="number" id="qty" name="qty" required oninput="calculateTotal()"></div>
                
                <p>Harga Satuan: <span id="harga-satuan-display">Rp. 0</span></p>
                <p>Total Penyaluran: <span id="total-display">Rp. 0</span></p>

                <div class="form-actions"><button type="submit" name="tambah_penyaluran">Simpan Penyaluran</button></div>
            </form>
            <script>
                function calculateTotal() {
                    const select = document.getElementById('produk_id');
                    const qty = parseFloat(document.getElementById('qty').value) || 0;
                    const selectedOption = select.options[select.selectedIndex];
                    const harga = parseFloat(selectedOption.getAttribute('data-harga')) || 0;

                    const total = harga * qty;
                    document.getElementById('harga-satuan-display').textContent = 'Rp. ' + harga.toLocaleString('id-ID');
                    document.getElementById('total-display').textContent = 'Rp. ' + total.toLocaleString('id-ID');
                }
                // Panggil saat load dan saat produk berubah
                document.getElementById('produk_id').addEventListener('change', calculateTotal);
                document.addEventListener('DOMContentLoaded', calculateTotal);
            </script>
        </div>
        
        <div class="section-card">
            <h3>Rekap Penyaluran (Total Transaksi: <?php echo count($penyaluran_list); ?>)</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Instansi</th>
                        <th>Nama Produk</th>
                        <th>Qty</th>
                        <th>Harga Satuan</th>
                        <th>Total</th>
                        <th>Opsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($penyaluran_list)): ?>
                        <tr><td colspan="7" style="text-align:center;">Tidak ada data penyaluran dalam 30 hari terakhir.</td></tr>
                    <?php else: ?>
                        <?php foreach ($penyaluran_list as $data): ?>
                        <tr>
                            <td><?php echo date('d-m-Y', strtotime($data['tanggal'])); ?></td>
                            <td><?php echo htmlspecialchars($data['nama_instansi']); ?></td>
                            <td><?php echo htmlspecialchars($data['merk'] . ' (' . $data['variasi'] . ')'); ?></td>
                            <td><?php echo number_format($data['qty'], 0, ',', '.'); ?></td>
                            <td>Rp. <?php echo number_format($data['harga_satuan'], 0, ',', '.'); ?></td>
                            <td>**Rp. <?php echo number_format($data['total'], 0, ',', '.'); ?>**</td>
                            <td>
                                <a href="edit_penyaluran.php?id=<?php echo $data['penyaluran_id']; ?>" class="action-link">Edit</a>
                                <a href="laporan_penyaluran.php?action=hapus&id=<?php echo $data['penyaluran_id']; ?>" class="action-link delete" onclick="return confirm('Yakin hapus laporan ini? (Stok akan dikembalikan)');">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
