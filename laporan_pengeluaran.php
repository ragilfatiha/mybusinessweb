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
    header("Location: dashboard_owner.php");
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

$selected_instansi_id = isset($instansi_options[0]['instansi_id']) ? $instansi_options[0]['instansi_id'] : null;

// --- LOGIKA TAMBAH PENGELUARAN ---
if (isset($_POST['tambah_pengeluaran'])) {
    $tanggal = $_POST['tanggal'];
    $instansi_id = $_POST['instansi_id'];
    $jenis = $_POST['jenis'];
    $nominal = $_POST['nominal'];
    $keterangan = $_POST['keterangan'];

    $sql = "INSERT INTO pengeluaran (tanggal, instansi_id, jenis, nominal, keterangan) VALUES (?, ?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("sisds", $tanggal, $instansi_id, $jenis, $nominal, $keterangan);

    if ($stmt->execute()) {
        $message = "Laporan pengeluaran berhasil ditambahkan.";
        $message_type = 'success';
    } else {
        $message = "Gagal menyimpan pengeluaran: " . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// --- AMBIL DATA PENGELUARAN (1 bulan terakhir) ---
$pengeluaran_list = [];
if ($selected_instansi_id) {
    $one_month_ago = date('Y-m-d', strtotime('-30 days'));
    
    $sql_pengeluaran = "SELECT p.*, i.nama_instansi
                        FROM pengeluaran p
                        JOIN instansi i ON p.instansi_id = i.instansi_id
                        WHERE p.instansi_id = ? AND p.tanggal >= ?
                        ORDER BY p.tanggal DESC";
    $stmt_pengeluaran = $koneksi->prepare($sql_pengeluaran);
    $stmt_pengeluaran->bind_param("is", $selected_instansi_id, $one_month_ago);
    $stmt_pengeluaran->execute();
    $result_pengeluaran = $stmt_pengeluaran->get_result();
    while ($row = $result_pengeluaran->fetch_assoc()) {
        $pengeluaran_list[] = $row;
    }
    $stmt_pengeluaran->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pengeluaran</title>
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
        <h1>Laporan Pengeluaran (1 Bulan Terakhir)</h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <a href="#" class="btn-add" onclick="document.getElementById('form-tambah').style.display='block';">Tambah Pengeluaran</a>

        <div class="section-card" id="form-tambah" style="display:none;">
            <h3>Form Tambah Pengeluaran</h3>
            <form method="POST" action="laporan_pengeluaran.php">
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
                    <label for="jenis">Jenis Pengeluaran:</label>
                    <select id="jenis" name="jenis" required>
                        <option value="Gaji Karyawan">Gaji Karyawan</option>
                        <option value="Operasional">Operasional</option>
                        <option value="Konsumsi">Konsumsi</option>
                        <option value="Pajak">Pajak</option>
                    </select>
                </div>
                <div class="form-group"><label for="nominal">Nominal (Rp.):</label><input type="number" step="0.01" name="nominal" required></div>
                <div class="form-group"><label for="keterangan">Keterangan:</label><textarea name="keterangan"></textarea></div>
                
                <div class="form-actions"><button type="submit" name="tambah_pengeluaran">Simpan Pengeluaran</button></div>
            </form>
        </div>
        
        <div class="section-card">
            <h3>Rekap Pengeluaran</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Instansi</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                        <th>Opsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pengeluaran_list)): ?>
                        <tr><td colspan="6" style="text-align:center;">Tidak ada data pengeluaran dalam 30 hari terakhir.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pengeluaran_list as $data): ?>
                        <tr>
                            <td><?php echo date('d-m-Y', strtotime($data['tanggal'])); ?></td>
                            <td><?php echo htmlspecialchars($data['nama_instansi']); ?></td>
                            <td><?php echo htmlspecialchars($data['jenis']); ?></td>
                            <td>**Rp. <?php echo number_format($data['nominal'], 0, ',', '.'); ?>**</td>
                            <td><?php echo htmlspecialchars($data['keterangan']); ?></td>
                            <td>
                                <a href="edit_pengeluaran.php?id=<?php echo $data['pengeluaran_id']; ?>" class="action-link">Edit</a>
                                <a href="laporan_pengeluaran.php?action=hapus&id=<?php echo $data['pengeluaran_id']; ?>" class="action-link delete" onclick="return confirm('Yakin hapus laporan ini?');">Hapus</a>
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
