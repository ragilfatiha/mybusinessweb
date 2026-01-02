<?php
session_start();
include 'koneksi.php';

// Cek apakah pengguna sudah login sebagai owner
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: index.php");
    exit();
}

$owner_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// 1. Ambil data Instansi pertama (untuk tampilan profil dashboard)
$instansi_data = null;
$sql_instansi = "SELECT * FROM instansi WHERE owner_id = ? LIMIT 1";
$stmt = $koneksi->prepare($sql_instansi);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $instansi_data = $result->fetch_assoc();
    
    // Ambil jumlah karyawan yang terdaftar di Instansi ini (jika ada)
    $instansi_id_profil = $instansi_data['instansi_id'];
    $sql_karyawan_count = "SELECT COUNT(karyawan_id) AS total_karyawan FROM karyawan WHERE instansi_id = ?";
    $stmt_karyawan = $koneksi->prepare($sql_karyawan_count);
    $stmt_karyawan->bind_param("i", $instansi_id_profil);
    $stmt_karyawan->execute();
    $result_karyawan = $stmt_karyawan->get_result()->fetch_assoc();
    $jumlah_karyawan = $result_karyawan['total_karyawan'];

    // Ambil jumlah produk
    $sql_produk_count = "SELECT COUNT(produk_id) AS total_produk FROM produk WHERE instansi_id = ?";
    $stmt_produk = $koneksi->prepare($sql_produk_count);
    $stmt_produk->bind_param("i", $instansi_id_profil);
    $stmt_produk->execute();
    $result_produk = $stmt_produk->get_result()->fetch_assoc();
    $jumlah_produk = $result_produk['total_produk'];

} else {
    // Jika belum ada instansi
    $jumlah_karyawan = 0;
    $jumlah_produk = 0;
}
$stmt->close();
// Lanjutkan dengan kode HTML
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Owner - <?php echo htmlspecialchars($username); ?></title>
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

    </style>
</head>
<body>

<header class="header">
    <div class="logo">BisnisKu | <?php echo htmlspecialchars($username); ?></div>
    
    <nav class="nav-menu">
        <div class="nav-item">
            <a href="daftar_instansi.php">Daftar Instansi</a>
        </div>
        
        <div class="nav-item">
            <a href="daftar_karyawan.php">Daftar Karyawan</a>
        </div>

        <div class="nav-item">
            <a href="daftar_produk.php">Produk</a>
        </div>

        <div class="nav-item">
            <a>Laporan Harian ▼</a>
            <div class="dropdown-content">
                <a href="laporan_penyaluran.php">Penyaluran</a>
                <a href="laporan_pengeluaran.php">Pengeluaran</a>
            </div>
        </div>

        <div class="nav-item">
            <a href="laporan_bulanan.php">Laporan Bulanan</a>
        </div>

        <div class="nav-item">
            <a href="logout.php">Log Out</a>
        </div>
    </nav>
</header>

<div class="main-content">
    <h1>Dashboard Utama</h1>

    <div class="profile-card">
        <h3>Profil Perusahaan Utama</h3>
        <div class="profile-info">
            <?php if ($instansi_data): ?>
                <table>
                    <tr><td>Nama Instansi</td><td>: <?php echo htmlspecialchars($instansi_data['nama_instansi']); ?></td></tr>
                    <tr><td>Nama Pimpinan</td><td>: <?php echo htmlspecialchars($username); ?></td></tr>
                    <tr><td>Jenis Industri</td><td>: <?php echo htmlspecialchars($instansi_data['informasi']); ?></td></tr>
                    <tr><td>Jumlah Karyawan</td><td>: <?php echo $jumlah_karyawan; ?> orang</td></tr>
                    <tr><td>Jumlah Produk</td><td>: <?php echo $jumlah_produk; ?> jenis</td></tr>
                    <tr><td>Alamat</td><td>: <?php echo htmlspecialchars($instansi_data['alamat']); ?></td></tr>
                    <tr><td>No. Telp</td><td>: <?php echo htmlspecialchars($instansi_data['no_telp']); ?></td></tr>
                    <tr><td>Email</td><td>: <?php echo htmlspecialchars($instansi_data['email']); ?></td></tr>
                </table>
            <?php else: ?>
                <div class="no-data-msg">
                    Anda belum mendaftarkan Instansi. Silakan daftarkan Instansi Anda melalui menu Daftar Instansi.
                </div>
                <table>
                    <tr><td>Nama Pimpinan</td><td>: <?php echo htmlspecialchars($username); ?></td></tr>
                    <tr><td>Instansi</td><td>: -</td></tr>
                    <tr><td>Informasi</td><td>: -</td></tr>
                    <tr><td>Jumlah Karyawan</td><td>: -</td></tr>
                    <tr><td>Alamat</td><td>: -</td></tr>
                    <tr><td>No. Telp</td><td>: -</td></tr>
                    <tr><td>Email</td><td>: -</td></tr>
                    <tr><td>Produk</td><td>: -</td></tr>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (isset($_GET['msg'])): ?>
        <?php 
            $msg = htmlspecialchars($_GET['msg']);
            $type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : 'info';
            $msg_class = ($type == 'success') ? 'alert success' : 'alert error';
        ?>
        <div class="<?php echo $msg_class; ?>"><?php echo $msg; ?></div>
    <?php endif; ?>

</div>

</body>
</html>
