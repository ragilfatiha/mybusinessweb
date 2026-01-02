<?php
session_start();
include 'koneksi.php';

// Cek autentikasi dan role yang diizinkan mengedit laporan
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'owner' && $_SESSION['role'] !== 'Staff Admin' && $_SESSION['role'] !== 'Human Resource')) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role'];
$message = '';
$message_type = '';
$pengeluaran_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$data_pengeluaran = null;
$instansi_options = [];

// --- 1. READ DATA PENGELUARAN LAMA ---
if ($pengeluaran_id > 0) {
    // Ambil data pengeluaran dan nama instansi
    $sql_read = "SELECT p.*, i.nama_instansi 
                 FROM pengeluaran p
                 JOIN instansi i ON p.instansi_id = i.instansi_id
                 WHERE p.pengeluaran_id = ?";
    $stmt_read = $koneksi->prepare($sql_read);
    $stmt_read->bind_param("i", $pengeluaran_id);
    $stmt_read->execute();
    $result_read = $stmt_read->get_result();
    
    if ($result_read->num_rows == 1) {
        $data_pengeluaran = $result_read->fetch_assoc();
    } else {
        $message = "Data Pengeluaran tidak ditemukan.";
        $message_type = 'error';
    }
    $stmt_read->close();
}

// --- 2. LOGIKA UPDATE PENGELUARAN ---
if (isset($_POST['update_pengeluaran']) && $data_pengeluaran) {
    $tanggal = $_POST['tanggal'];
    $jenis = $_POST['jenis'];
    $nominal = $_POST['nominal'];
    $keterangan = $_POST['keterangan'];

    $sql_update = "UPDATE pengeluaran SET tanggal=?, jenis=?, nominal=?, keterangan=? WHERE pengeluaran_id=?";
    $stmt_update = $koneksi->prepare($sql_update);
    $stmt_update->bind_param("sdsi", $tanggal, $jenis, $nominal, $keterangan, $pengeluaran_id);
    
    if ($stmt_update->execute()) {
        header("Location: laporan_pengeluaran.php?msg=Data%20pengeluaran%20berhasil%20diperbarui&type=success");
        exit();
    } else {
        $message = db_error($koneksi, "Gagal memperbarui data pengeluaran.");
        $message_type = 'error';
    }
    $stmt_update->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengeluaran</title>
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
    <header class="header">
        </header>

    <div class="main-content">
        <h1>Edit Laporan Pengeluaran</h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($data_pengeluaran): ?>
            <div class="section-card">
                <h3><?php echo htmlspecialchars($data_pengeluaran['nama_instansi']); ?></h3>
                
                <form method="POST" action="edit_pengeluaran.php?id=<?php echo $pengeluaran_id; ?>">
                    <div class="form-group">
                        <label for="tanggal">Tanggal Pengeluaran:</label>
                        <input type="date" name="tanggal" value="<?php echo htmlspecialchars($data_pengeluaran['tanggal']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="jenis">Jenis Pengeluaran:</label>
                        <select name="jenis" required>
                            <?php 
                            $options = ['Gaji Karyawan', 'Operasional', 'Konsumsi', 'Pajak', 'Lain-lain'];
                            foreach ($options as $opt) {
                                $selected = ($data_pengeluaran['jenis'] == $opt) ? 'selected' : '';
                                echo "<option value='{$opt}' {$selected}>{$opt}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nominal">Nominal (Rp.):</label>
                        <input type="number" step="0.01" name="nominal" value="<?php echo htmlspecialchars($data_pengeluaran['nominal']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="keterangan">Keterangan:</label>
                        <textarea name="keterangan"><?php echo htmlspecialchars($data_pengeluaran['keterangan']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_pengeluaran">Simpan</button>
                        <a class="btn-canc" href="laporan_pengeluaran.php">Batal</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="alert error">Data pengeluaran tidak valid atau tidak ditemukan.</div>
        <?php endif; ?>
    </div>
</body>
</html>