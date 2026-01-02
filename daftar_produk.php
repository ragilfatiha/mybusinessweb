<?php
session_start();
include 'koneksi.php';

// Cek autentikasi dan role
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';
$can_access = false;
$filter_instansi_id = null;

// Tentukan hak akses dan Instansi ID
if ($user_role === 'owner') {
    $can_access = true;
    // Owner bisa melihat semua produk dari semua instansi miliknya,
    // tapi kita akan buat filter default ke Instansi pertama.
    // Dapatkan semua Instansi ID milik Owner
    $sql_instansi_ids = "SELECT instansi_id FROM instansi WHERE owner_id = ?";
    $stmt_ids = $koneksi->prepare($sql_instansi_ids);
    $stmt_ids->bind_param("i", $user_id);
    $stmt_ids->execute();
    $result_ids = $stmt_ids->get_result();
    $instansi_ids = [];
    while ($row = $result_ids->fetch_assoc()) {
        $instansi_ids[] = $row['instansi_id'];
    }
    $stmt_ids->close();

    if (empty($instansi_ids)) {
        // Owner belum punya instansi
        $filter_instansi_id = 0; 
    } else {
        // Owner default melihat instansi pertama, atau yang dipilih dari dropdown (jika dibuat)
        $filter_instansi_id = $instansi_ids[0];
    }
    
} elseif ($user_role === 'Staff Admin') {
    // Karyawan Admin hanya bisa melihat produk di Instansi tempat dia bekerja
    $sql_karyawan = "SELECT instansi_id FROM karyawan WHERE karyawan_id = ?";
    $stmt_karyawan = $koneksi->prepare($sql_karyawan);
    $stmt_karyawan->bind_param("i", $user_id);
    $stmt_karyawan->execute();
    $result_karyawan = $stmt_karyawan->get_result();
    if ($result_karyawan->num_rows == 1) {
        $data = $result_karyawan->fetch_assoc();
        $filter_instansi_id = $data['instansi_id'];
        if ($filter_instansi_id) {
            $can_access = true;
        }
    }
    $stmt_karyawan->close();
}

if (!$can_access && $user_role !== 'owner') {
    $message = "Anda tidak memiliki akses ke halaman ini atau belum terhubung ke instansi.";
    $message_type = 'error';
}

// --- LOGIKA TAMBAH PRODUK ---
if (isset($_POST['tambah_produk']) && $can_access) {
    $instansi_id = $_POST['instansi_id'];
    $merk = $_POST['merk'];
    $jenis = $_POST['jenis'];
    $variasi = $_POST['variasi'];
    $harga = $_POST['harga'];
    $supplier = $_POST['supplier'];
    $stok = $_POST['stok'];

    $sql = "INSERT INTO produk (instansi_id, merk, jenis, variasi, harga, supplier, stok) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("issdsdi", $instansi_id, $merk, $jenis, $variasi, $harga, $supplier, $stok);

    if ($stmt->execute()) {
        $message = "Produk telah ditambahkan.";
        $message_type = 'success';
    } else {
        $message = "Gagal menambahkan produk: " . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// --- LOGIKA HAPUS PRODUK ---
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id']) && $can_access) {
    $produk_id_to_delete = $_GET['id'];
    
    // Pastikan produk milik instansi yang berhak diakses pengguna
    $sql = "DELETE FROM produk WHERE produk_id = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $produk_id_to_delete);

    if ($stmt->execute()) {
        $message = "Data produk berhasil dihapus.";
        $message_type = 'success';
    } else {
        $message = "Gagal menghapus data: " . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// --- AMBIL DATA PRODUK & INSTANSI UNTUK DROPDOWN ---
$produk_list = [];
$instansi_options = [];

if ($filter_instansi_id !== 0) { // Hanya query jika ada instansi
    // Query untuk daftar produk
    if ($user_role === 'owner' && !empty($instansi_ids)) {
         $in_clause = implode(',', array_fill(0, count($instansi_ids), '?'));
         $sql_list = "SELECT p.*, i.nama_instansi FROM produk p JOIN instansi i ON p.instansi_id = i.instansi_id WHERE p.instansi_id IN ($in_clause)";
         $stmt_list = $koneksi->prepare($sql_list);
         $types = str_repeat('i', count($instansi_ids));
         $stmt_list->bind_param($types, ...$instansi_ids);

    } elseif ($user_role === 'Staff Admin' && $filter_instansi_id) {
        $sql_list = "SELECT p.*, i.nama_instansi FROM produk p JOIN instansi i ON p.instansi_id = i.instansi_id WHERE p.instansi_id = ?";
        $stmt_list = $koneksi->prepare($sql_list);
        $stmt_list->bind_param("i", $filter_instansi_id);
    }
    
    if (isset($stmt_list)) {
        $stmt_list->execute();
        $result_list = $stmt_list->get_result();
        while ($row = $result_list->fetch_assoc()) {
            $produk_list[] = $row;
        }
        $stmt_list->close();
    }
    
    // Ambil list instansi untuk dropdown (hanya Owner)
    if ($user_role === 'owner') {
        $sql_instansi_opt = "SELECT instansi_id, nama_instansi FROM instansi WHERE owner_id = ?";
        $stmt_opt = $koneksi->prepare($sql_instansi_opt);
        $stmt_opt->bind_param("i", $user_id);
        $stmt_opt->execute();
        $result_opt = $stmt_opt->get_result();
        while ($row = $result_opt->fetch_assoc()) {
            $instansi_options[] = $row;
        }
        $stmt_opt->close();
    } elseif ($filter_instansi_id) {
        // Karyawan hanya punya 1 opsi instansi
        $instansi_options[] = ['instansi_id' => $filter_instansi_id, 'nama_instansi' => 'Instansi Anda'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Produk</title>
    <style>
                /* ... Salin semua CSS dari dashboard_owner.php ke sini ... */
        :root {
            --color-primary: #5D50A0; 
            --color-secondary: #F8F8F8;
            --color-text-dark: #333333;
            --color-success: #4CAF50;
            --color-error: #D32F2F;
            --color-card-bg: #FFFFFF;
        }
        body { /* ... dst. ... */ }
        .header { /* ... dst. ... */ }
        /* ... (CSS Navigasi, Dropdown, Main Content dari file sebelumnya) ... */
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
        /* ... (Lanjutkan CSS lain yang diperlukan) ... */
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
        /* ... CSS yang Sama ... */
        :root {
            --color-primary: #5D50A0; /* ... */
        }
        /* ... (Implementasikan semua CSS dasar di sini) ... */
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">BisnisKu | Produk <!-----<?php echo htmlspecialchars($user_role); ?>---> </div>
        <nav class="nav-menu">
            <?php if ($user_role == 'owner'): ?>
                <div class="nav-item"><a href="dashboard_owner.php">Dashboard</a></div>
                <?php else: ?>
                <div class="nav-item"><a href="dashboard_karyawan.php">Dashboard</a></div>
                <?php endif; ?>
            <div class="nav-item"><a href="logout.php">Log Out</a></div>
        </nav>
    </header>

    <div class="main-content">
        <h1>Daftar Produk Perusahaan</h1>
        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($can_access && !empty($instansi_options)): ?>
            <a href="#" class="btn-add" onclick="document.getElementById('form-tambah').style.display='block';">Tambah Produk</a>

            <div class="section-card" id="form-tambah" style="display:none;">
                <h3>Form Penambahan Produk</h3>
                <form method="POST" action="daftar_produk.php">
                    <?php if ($user_role == 'owner'): ?>
                    <div class="form-group">
                        <label for="instansi_id">Instansi:</label>
                        <select id="instansi_id" name="instansi_id" required>
                            <?php foreach ($instansi_options as $instansi): ?>
                                <option value="<?php echo $instansi['instansi_id']; ?>">
                                    <?php echo htmlspecialchars($instansi['nama_instansi']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: // Karyawan hanya punya 1 instansi ?>
                        <input type="hidden" name="instansi_id" value="<?php echo $filter_instansi_id; ?>">
                        <p>Instansi: **<?php echo htmlspecialchars($instansi_options[0]['nama_instansi']); ?>**</p>
                    <?php endif; ?>

                    <div class="form-group"><label for="merk">Merk :</label><input type="text" name="merk" required></div>
                    <div class="form-group"><label for="jenis">Jenis :</label><input type="text" name="jenis"></div>
                    <div class="form-group"><label for="variasi">Variasi :</label><input type="text" name="variasi"></div>
                    <div class="form-group"><label for="harga">Harga /pcs (Rp.) :</label><input type="number" step="0.01" name="harga" required></div>
                    <div class="form-group"><label for="supplier">Supplier :</label><input type="text" name="supplier"></div>
                    <div class="form-group"><label for="stok">Stok :</label><input type="number" name="stok" required></div>
                    <div class="form-actions"><button type="submit" name="tambah_produk">Simpan Produk</button></div>
                </form>
            </div>

            <div class="section-card">
                <h3>Tabel Data Produk</h3>
                <?php if (empty($produk_list)): ?>
                    <div class="no-data-msg" style="background-color: #fff3e0; color: #ff9800;">
                        Belum ada data produk untuk instansi yang dipilih.
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Merk</th>
                                <th>Jenis</th>
                                <th>Variasi</th>
                                <th>Harga /pcs</th>
                                <th>Supplier</th>
                                <th>Stok</th>
                                <?php if ($user_role == 'owner'): ?><th>Instansi</th><?php endif; ?>
                                <th>Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produk_list as $produk): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($produk['merk']); ?></td>
                                    <td><?php echo htmlspecialchars($produk['jenis']); ?></td>
                                    <td><?php echo htmlspecialchars($produk['variasi']); ?></td>
                                    <td>Rp. <?php echo number_format($produk['harga'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($produk['supplier']); ?></td>
                                    <td><?php echo number_format($produk['stok'], 0, ',', '.'); ?></td>
                                    <?php if ($user_role == 'owner'): ?><td><?php echo htmlspecialchars($produk['nama_instansi']); ?></td><?php endif; ?>
                                    <td>
                                        <a href="edit_produk.php?id=<?php echo $produk['produk_id']; ?>" class="action-link">Edit</a>
                                        <a href="daftar_produk.php?action=hapus&id=<?php echo $produk['produk_id']; ?>" class="action-link delete" onclick="return confirm('Yakin hapus produk ini?');">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <div class="alert error">Anda harus memiliki instansi terlebih dahulu untuk mengelola produk.</div>
        <?php endif; ?>
    </div>
</body>
</html>
