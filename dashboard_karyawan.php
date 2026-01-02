<?php
session_start();
include 'koneksi.php';

// Cek autentikasi dan role (hanya Karyawan yang diizinkan)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'Staff Admin' && $_SESSION['role'] !== 'Human Resource')) {
    header("Location: index.php");
    exit();
}

$karyawan_id = $_SESSION['user_id'];
$nama_karyawan = $_SESSION['username'];
$jabatan = $_SESSION['role']; // 'Staff Admin' atau 'Human Resource'
$instansi_name = "N/A";
$instansi_id = 0;

// --- Dapatkan Detail Instansi tempat Karyawan bekerja ---
$sql_instansi = "SELECT k.instansi_id, i.nama_instansi 
                 FROM karyawan k
                 JOIN instansi i ON k.instansi_id = i.instansi_id
                 WHERE k.karyawan_id = ?";
$stmt_instansi = $koneksi->prepare($sql_instansi);
$stmt_instansi->bind_param("i", $karyawan_id);
$stmt_instansi->execute();
$result_instansi = $stmt_instansi->get_result();

if ($result_instansi->num_rows === 1) {
    $data_instansi = $result_instansi->fetch_assoc();
    $instansi_name = $data_instansi['nama_instansi'];
    $instansi_id = $data_instansi['instansi_id'];
    
    // Simpan Instansi ID di sesi untuk kemudahan filter laporan
    $_SESSION['instansi_id'] = $instansi_id; 
    $_SESSION['instansi_name'] = $instansi_name;
} else {
    $message = "Error: Anda belum ditugaskan ke Instansi manapun. Hubungi Owner.";
    $message_type = 'error';
}
$stmt_instansi->close();

// --- Dapatkan Statistik Ringkas (Opsional) ---
$total_produk = 0;
$total_penyaluran_hari_ini = 0;

if ($instansi_id > 0) {
    // 1. Total Produk
    $sql_produk = "SELECT COUNT(*) AS total FROM produk WHERE instansi_id = ?";
    $stmt_produk = $koneksi->prepare($sql_produk);
    $stmt_produk->bind_param("i", $instansi_id);
    $stmt_produk->execute();
    $total_produk = $stmt_produk->get_result()->fetch_assoc()['total'];
    $stmt_produk->close();

    // 2. Total Penyaluran Hari Ini
    $hari_ini = date('Y-m-d');
    $sql_penyaluran = "SELECT SUM(total) AS total_penyaluran FROM penyaluran WHERE instansi_id = ? AND tanggal = ?";
    $stmt_penyaluran = $koneksi->prepare($sql_penyaluran);
    $stmt_penyaluran->bind_param("is", $instansi_id, $hari_ini);
    $stmt_penyaluran->execute();
    $total_penyaluran_hari_ini = $stmt_penyaluran->get_result()->fetch_assoc()['total_penyaluran'] ?? 0;
    $stmt_penyaluran->close();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Karyawan</title>
    <link rel="stylesheet" href="style.css">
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
        
        /* CSS tambahan untuk tampilan card di dashboard */
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .info-card {
            background-color: var(--color-card-bg);
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid var(--color-primary);
        }
        .info-card h4 {
            margin-top: 0;
            color: #777;
            font-size: 0.9em;
            text-transform: uppercase;
        }
        .info-card p {
            font-size: 2em;
            font-weight: bold;
            color: var(--color-text-dark);
            margin: 0;
        }
    </style>
</head>
<body>

<header class="header">
    <div class="logo">BisnisKu | <?php echo htmlspecialchars($jabatan); ?></div>
    
    <nav class="nav-menu">
        <div class="nav-item"><a href="dashboard_karyawan.php">Dashboard</a></div>
        <div class="nav-item"><a href="daftar_produk.php">Produk</a></div>
        
        <div class="nav-item">
            <a>Laporan Harian ▼</a>
            <div class="dropdown-content">
                <a href="laporan_penyaluran_karyawan.php">Penyaluran</a>
                <a href="laporan_pengeluaran_karyawan.php">Pengeluaran</a>
            </div>
        </div>

        <?php if ($jabatan == 'Human Resource'): ?>
        <div class="nav-item"><a href="laporan_bulanan.php">Laporan Bulanan</a></div>
        <?php endif; ?>

        <div class="nav-item"><a href="logout.php">Log Out</a></div>
    </nav>
</header>

<div class="main-content">
    <h1>Selamat Datang, <?php echo htmlspecialchars($nama_karyawan); ?>! 👋</h1>
    <p>Anda bertanggung jawab untuk : <?php echo htmlspecialchars($instansi_name); ?>.</p>
    

    <?php if ($instansi_id > 0): ?>
    
        <h2>Ringkasan Hari Ini (<?php echo date('d F Y'); ?>)</h2>
        <div class="card-container">
            <div class="info-card">
                <h4>Total Produk Dikelola</h4>
                <p><?php echo number_format($total_produk, 0, ',', '.'); ?></p>
            </div>
            <div class="info-card" style="border-left-color: var(--color-success);">
                <h4>Total Penyaluran Hari Ini</h4>
                <p><?php echo format_rp($total_penyaluran_hari_ini); ?></p>
            </div>
            <div class="info-card" style="border-left-color: #FFA000;">
                <h4>Jabatan Anda</h4>
                <p><?php echo htmlspecialchars($jabatan); ?></p>
            </div>
        </div>
        
    <?php endif; ?>
</div>
</body>
</html>