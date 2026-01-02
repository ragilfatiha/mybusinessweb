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
    // Jika karyawan tidak terikat instansi (seharusnya sudah dihandle di dashboard)
    header("Location: dashboard_karyawan.php?msg=Instansi%20belum%20ditentukan&type=error");
    exit();
}

$message = isset($_GET['msg']) ? $_GET['msg'] : '';
$message_type = isset($_GET['type']) ? $_GET['type'] : '';

// --- LOGIKA INPUT PENGELUARAN BARU ---
if (isset($_POST['tambah_pengeluaran'])) {
    $tanggal = $_POST['tanggal'];
    $jenis = $_POST['jenis'];
    $nominal = $_POST['nominal'];
    $keterangan = $_POST['keterangan'];

    $sql_insert = "INSERT INTO pengeluaran (tanggal, instansi_id, jenis, nominal, keterangan) VALUES (?, ?, ?, ?, ?)";
    $stmt_insert = $koneksi->prepare($sql_insert);
    // Instansi ID diambil langsung dari sesi, bukan dari input form
    $stmt_insert->bind_param("sisds", $tanggal, $instansi_id, $jenis, $nominal, $keterangan);
    
    if ($stmt_insert->execute()) {
        $message = "Pengeluaran berhasil dicatat untuk Instansi " . $instansi_name . "!";
        $message_type = 'success';
    } else {
        $message = db_error($koneksi, "Gagal mencatat pengeluaran.");
        $message_type = 'error';
    }
    $stmt_insert->close();
    header("Location: laporan_pengeluaran_karyawan.php?msg=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// --- LOGIKA HAPUS PENGELUARAN ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    
    // Pastikan data yang dihapus benar-benar milik instansi karyawan ini
    $sql_delete = "DELETE FROM pengeluaran WHERE pengeluaran_id = ? AND instansi_id = ?";
    $stmt_delete = $koneksi->prepare($sql_delete);
    $stmt_delete->bind_param("ii", $delete_id, $instansi_id);
    
    if ($stmt_delete->execute() && $stmt_delete->affected_rows > 0) {
        $message = "Pengeluaran berhasil dihapus.";
        $message_type = 'success';
    } else {
        $message = "Gagal menghapus atau data tidak ditemukan.";
        $message_type = 'error';
    }
    $stmt_delete->close();
    header("Location: laporan_pengeluaran_karyawan.php?msg=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// --- AMBIL DATA UNTUK DITAMPILKAN ---
$data_pengeluaran = [];
// Karyawan hanya melihat data dari instansi mereka
$sql_view = "SELECT * FROM pengeluaran WHERE instansi_id = ? ORDER BY tanggal DESC, pengeluaran_id DESC";
$stmt_view = $koneksi->prepare($sql_view);
$stmt_view->bind_param("i", $instansi_id);
$stmt_view->execute();
$result_view = $stmt_view->get_result();
while ($row = $result_view->fetch_assoc()) {
    $data_pengeluaran[] = $row;
}
$stmt_view->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pengeluaran Harian - Karyawan</title>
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
        <h1>Pengeluaran : <?php echo htmlspecialchars($instansi_name); ?></h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="section-card">
            <h2>Input Pengeluaran Baru</h2>
            <form method="POST" action="laporan_pengeluaran_karyawan.php">
                <p>Pengeluaran akan dicatat untuk : <?php echo htmlspecialchars($instansi_name); ?></p>
                
                <div class="form-group"><label for="tanggal">Tanggal:</label><input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="form-group">
                    <label for="jenis">Jenis Pengeluaran:</label>
                    <select name="jenis" required>
                        <option value="Gaji Karyawan">Gaji Karyawan</option>
                        <option value="Operasional">Operasional</option>
                        <option value="Konsumsi">Konsumsi</option>
                        <option value="Pajak">Pajak</option>
                        <option value="Lain-lain">Lain-lain</option>
                    </select>
                </div>
                <div class="form-group"><label for="nominal">Nominal (Rp):</label><input type="number" step="0.01" name="nominal" required min="100"></div>
                <div class="form-group"><label for="keterangan">Keterangan:</label><textarea name="keterangan" required></textarea></div>
                <div class="form-actions"><button type="submit" name="tambah_pengeluaran">Catat Pengeluaran</button></div>
            </form>
        </div>

        <div class="section-card">
            <h2>Daftar Pengeluaran Anda</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data_pengeluaran)): ?>
                        <tr><td colspan="5" style="text-align: center;">Belum ada data pengeluaran untuk Instansi ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data_pengeluaran as $data): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(date('d-m-Y', strtotime($data['tanggal']))); ?></td>
                                <td><?php echo htmlspecialchars($data['jenis']); ?></td>
                                <td><?php echo format_rp($data['nominal']); ?></td>
                                <td><?php echo htmlspecialchars($data['keterangan']); ?></td>
                                <td>
                                    <a href="edit_pengeluaran.php?id=<?php echo $data['pengeluaran_id']; ?>" class="action-link">Edit</a>
                                    <a href="laporan_pengeluaran_karyawan.php?action=delete&id=<?php echo $data['pengeluaran_id']; ?>" onclick="return confirm('Yakin ingin menghapus data ini?')" class="action-link delete">Hapus</a>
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