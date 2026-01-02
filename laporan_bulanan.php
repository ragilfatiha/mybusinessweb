<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'owner' && $_SESSION['role'] !== 'Human Resource')) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Tentukan instansi yang dapat dilihat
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
$bulan_filter = isset($_POST['bulan_filter']) ? $_POST['bulan_filter'] : date('Y-m');

$data_laba_rugi = [];

if ($selected_instansi_id) {
    // 1. Hitung TOTAL PENYALURAN (PENDAPATAN)
    $sql_penyaluran = "SELECT SUM(total) as total_pendapatan FROM penyaluran 
                       WHERE instansi_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?";
    $stmt_penyaluran = $koneksi->prepare($sql_penyaluran);
    $stmt_penyaluran->bind_param("is", $selected_instansi_id, $bulan_filter);
    $stmt_penyaluran->execute();
    $total_pendapatan = $stmt_penyaluran->get_result()->fetch_assoc()['total_pendapatan'] ?? 0;
    $stmt_penyaluran->close();
    
    // 2. Hitung HARGA POKOK PENJUALAN (HPP) - Sederhana: kita anggap HPP adalah harga jual saat produk disalurkan
    // Total HPP (seharusnya menggunakan harga beli/modal, tapi karena tidak ada data harga beli, kita asumsikan 80% dari harga jual saat disalurkan sebagai HPP sederhana)
    // Dalam akuntansi nyata, ini harus dihitung dari stok awal + pembelian - stok akhir.
    $total_hpp_sederhana = $total_pendapatan * 0.8; 
    
    // 3. Hitung TOTAL PENGELUARAN (BIAYA)
    $sql_pengeluaran = "SELECT SUM(nominal) as total_biaya FROM pengeluaran 
                        WHERE instansi_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?";
    $stmt_pengeluaran = $koneksi->prepare($sql_pengeluaran);
    $stmt_pengeluaran->bind_param("is", $selected_instansi_id, $bulan_filter);
    $stmt_pengeluaran->execute();
    $total_biaya = $stmt_pengeluaran->get_result()->fetch_assoc()['total_biaya'] ?? 0;
    $stmt_pengeluaran->close();
    
    // 4. Perhitungan Laba Rugi
    $laba_kotor = $total_pendapatan - $total_hpp_sederhana;
    $laba_bersih = $laba_kotor - $total_biaya;
    
    $data_laba_rugi = [
        'pendapatan' => $total_pendapatan,
        'hpp' => $total_hpp_sederhana,
        'laba_kotor' => $laba_kotor,
        'biaya' => $total_biaya,
        'laba_bersih' => $laba_bersih,
    ];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Laba Rugi</title>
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
    <div class="logo">BisnisKu | <?php echo htmlspecialchars($_SESSION['username']); ?></div>
    <nav class="nav-menu">
        <div class="nav-item"><a href="dashboard_owner.php">Dashboard</a></div>
        <div class="nav-item"><a href="daftar_instansi.php">Daftar Instansi</a></div>
        <div class="nav-item"><a href="daftar_karyawan.php">Daftar Karyawan</a></div>
        <div class="nav-item"><a href="logout.php">Log Out</a></div>
    </nav>
</header>

    <div class="main-content">
        <h1>Laporan Bulanan</h1>
        
        <div class="section-card">
            <h3>Filter Laporan</h3>
            <form method="POST" action="laporan_bulanan.php">
                <div class="form-group">
                    <label for="instansi_filter">Pilih Instansi:</label>
                    <select id="instansi_id" name="instansi_id" required>
                        <?php foreach ($instansi_options as $instansi): ?>
                            <option value="<?php echo $instansi['instansi_id']; ?>">
                                <?php echo htmlspecialchars($instansi['nama_instansi']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="bulan_filter">Pilih Bulan:</label>
                    <input type="month" name="bulan_filter" value="<?php echo $bulan_filter; ?>" required>
                </div>
                <button class="btn-add" type="submit">Tampilkan Laporan</button>
            </form>
        </div>

        <?php if ($data_laba_rugi): ?>
            <div class="section-card">
                <h3>Hasil Laba Rugi Bulan : <?php echo date('F Y', strtotime($bulan_filter)); ?></h3>
                <table class="data-table" style="width: 50%;">
                    <tr><td colspan="2" style="background-color: #f0f0f0;">PENDAPATAN</td></tr>
                    <tr><td>Total Penyaluran</td><td>Rp. <?php echo number_format($data_laba_rugi['pendapatan'], 0, ',', '.'); ?></td></tr>
                    
                    <tr><td colspan="2" style="background-color: #f0f0f0;">HARGA POKOK PENJUALAN (HPP)</td></tr>
                    <tr><td>HPP (Asumsi 80% Penyaluran)</td><td>Rp. (<?php echo number_format($data_laba_rugi['hpp'], 0, ',', '.'); ?>)</td></tr>
                    
                    <tr><td colspan="2" style="background-color: #d1c4e9;">LABA KOTOR</td></tr>
                    <tr><td>LABA KOTOR</td><td>Rp. <?php echo number_format($data_laba_rugi['laba_kotor'], 0, ',', '.'); ?></td></tr>

                    <tr><td colspan="2" style="background-color: #f0f0f0;">BIAYA / PENGELUARAN</td></tr>
                    <tr><td>Total Pengeluaran</td><td>Rp. (<?php echo number_format($data_laba_rugi['biaya'], 0, ',', '.'); ?>)</td></tr>

                    <tr><td colspan="2" style="background-color: #5D50A0; color: white;">LABA / RUGI BERSIH</td></tr>
                    <tr style="font-size: 1.2em; font-weight: bold;">
                        <td style="color: <?php echo ($data_laba_rugi['laba_bersih'] >= 0); ?>">
                            <?php echo ($data_laba_rugi['laba_bersih'] >= 0) ? "LABA BERSIH" : "RUGI BERSIH"; ?>
                        </td>
                        <td style="color: <?php echo ($data_laba_rugi['laba_bersih'] >= 0); ?>">
                            Rp. <?php echo number_format(abs($data_laba_rugi['laba_bersih']), 0, ',', '.'); ?>
                        </td>
                    </tr>
                </table>
                
                <p style="margin-top: 30px;">
                    <a href="generate_excel.php?instansi=<?php echo $selected_instansi_id; ?>&bulan=<?php echo $bulan_filter; ?>" class="btn-add" style="background-color: #1E88E5;">Unduh Laporan</a>
                </p>
            </div>
        <?php else: ?>
             <div class="alert error">Silakan pilih Instansi dan Bulan untuk melihat laporan Laba Rugi.</div>
        <?php endif; ?>
    </div>
</body>
</html>
