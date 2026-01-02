<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: index.php");
    exit();
}

$owner_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Fungsi untuk menghasilkan Kode Khusus 4 digit unik
function generate_unique_code($koneksi) {
    $kode = '';
    do {
        // Hasilkan 4 digit angka acak
        $kode = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Cek apakah kode sudah ada di database
        $check_sql = "SELECT kode_khusus FROM karyawan WHERE kode_khusus = ?";
        $stmt = $koneksi->prepare($check_sql);
        $stmt->bind_param("s", $kode);
        $stmt->execute();
        $stmt->store_result();
        $is_unique = $stmt->num_rows == 0;
        $stmt->close();
    } while (!$is_unique);
    return $kode;
}

// --- LOGIKA TAMBAH KARYAWAN ---
if (isset($_POST['tambah_karyawan'])) {
    $nama = $_POST['nama'];
    $jabatan = $_POST['jabatan'];
    $alamat = $_POST['alamat'];
    $telp = $_POST['no_telp'];
    $email = $_POST['email'];
    $instansi_id = $_POST['instansi_id']; // ID instansi tempat karyawan bekerja

    // Buat kode khusus unik
    $kode_undangan = generate_unique_code($koneksi); 

    $sql = "INSERT INTO karyawan (owner_id, nama, jabatan, alamat, no_telp, email, kode_khusus, instansi_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("issssssi", $owner_id, $nama, $jabatan, $alamat, $telp, $email, $kode_undangan, $instansi_id);

    if ($stmt->execute()) {
        $message = "Karyawan **" . htmlspecialchars($nama) . "** berhasil ditambahkan. Kode Khusus Login: **" . $kode_undangan . "**";
        $message_type = 'success';
    } else {
        $message = "Gagal menambahkan karyawan: " . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// --- LOGIKA HAPUS KARYAWAN ---
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $karyawan_id_to_delete = $_GET['id'];
    
    $sql = "DELETE FROM karyawan WHERE karyawan_id = ? AND owner_id = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ii", $karyawan_id_to_delete, $owner_id);

    if ($stmt->execute()) {
        $message = "Data karyawan berhasil dihapus.";
        $message_type = 'success';
    } else {
        $message = "Gagal menghapus data: " . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}


// --- AMBIL DATA KARYAWAN & INSTANSI UNTUK DROPDOWN ---
$karyawan_list = [];
$sql_list = "SELECT k.*, i.nama_instansi FROM karyawan k
             LEFT JOIN instansi i ON k.instansi_id = i.instansi_id
             WHERE k.owner_id = ?";
$stmt_list = $koneksi->prepare($sql_list);
$stmt_list->bind_param("i", $owner_id);
$stmt_list->execute();
$result_list = $stmt_list->get_result();
while ($row = $result_list->fetch_assoc()) {
    $karyawan_list[] = $row;
}
$stmt_list->close();

// Ambil list instansi untuk dropdown form
$instansi_options = [];
$sql_instansi_opt = "SELECT instansi_id, nama_instansi FROM instansi WHERE owner_id = ?";
$stmt_opt = $koneksi->prepare($sql_instansi_opt);
$stmt_opt->bind_param("i", $owner_id);
$stmt_opt->execute();
$result_opt = $stmt_opt->get_result();
while ($row = $result_opt->fetch_assoc()) {
    $instansi_options[] = $row;
}
$stmt_opt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Karyawan</title>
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
        /* CSS yang sama dengan daftar_instansi.php harus diimplementasikan di sini */
        :root {
            --color-primary: #5D50A0; 
            --color-secondary: #F8F8F8;
            --color-text-dark: #333333;
            --color-success: #4CAF50;
            --color-error: #D32F2F;
            --color-card-bg: #FFFFFF;
        }
        /* ... (CSS Navigasi, Dropdown, Main Content, Alert, Table Styling dari file daftar_instansi.php) ... */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--color-secondary);
            color: var(--color-text-dark);
        }
        .header { /* ... */ }
        .nav-menu { /* ... */ }
        .main-content { /* ... */ }
        .alert.error { background-color: #ffebee; color: var(--color-error); border: 1px solid var(--color-error); }
        .alert.success { background-color: #e8f5e9; color: var(--color-success); border: 1px solid var(--color-success); }
        .section-card { /* ... */ }
        .btn-add { /* ... */ }
        .data-table { /* ... */ }
        .action-link { /* ... */ }
        .form-group { /* ... */ }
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
    <h1>Daftar Karyawan</h1>

    <?php if ($message): ?>
        <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <a href="#" class="btn-add" onclick="document.getElementById('form-tambah').style.display='block';">Tambah Karyawan</a>

    <div class="section-card" id="form-tambah" style="display:none;">
        <h3>Form Tambah Karyawan Baru</h3>
        <?php if (empty($instansi_options)): ?>
            <div class="alert error">
                ⚠️ Anda harus mendaftarkan Instansi terlebih dahulu melalui menu Daftar Instansi sebelum menambahkan karyawan.
            </div>
        <?php else: ?>
            <form method="POST" action="daftar_karyawan.php">
                <div class="form-group">
                    <label for="instansi_id">Bekerja di Instansi :</label>
                    <select id="instansi_id" name="instansi_id" required>
                        <?php foreach ($instansi_options as $instansi): ?>
                            <option value="<?php echo $instansi['instansi_id']; ?>">
                                <?php echo htmlspecialchars($instansi['nama_instansi']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nama">Nama :</label>
                    <input type="text" id="nama" name="nama" required>
                </div>
                <div class="form-group">
                    <label for="jabatan">Jabatan :</label>
                    <select id="jabatan" name="jabatan" required>
                        <option value="Staff Admin">Staff Admin</option>
                        <option value="Human Resource">Human Resource</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="alamat">Alamat :</label>
                    <textarea id="alamat" name="alamat"></textarea>
                </div>
                <div class="form-group">
                    <label for="no_telp">No. Telp :</label>
                    <input type="text" id="no_telp" name="no_telp">
                </div>
                <div class="form-group">
                    <label for="email">Email :</label>
                    <input type="email" id="email" name="email">
                </div>
                <div class="form-actions">
                    <button type="submit" name="tambah_karyawan">Simpan</button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h3>Tabel Karyawan Anda</h3>
        <?php if (empty($karyawan_list)): ?>
            <div class="no-data-msg" style="background-color: #fff3e0; color: #ff9800;">
                Anda belum memiliki karyawan. Silakan tambahkan data karyawan.
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Jabatan</th>
                        <th>No. Telp</th>
                        <th>Nama Instansi</th>
                        <th>Kode Login</th>
                        <th>Opsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($karyawan_list as $karyawan): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($karyawan['nama']); ?></td>
                            <td><?php echo htmlspecialchars($karyawan['jabatan']); ?></td>
                            <td><?php echo htmlspecialchars($karyawan['no_telp']); ?></td>
                            <td><?php echo htmlspecialchars($karyawan['nama_instansi'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($karyawan['kode_khusus']); ?></td>
                            <td>
                                <a href="edit_karyawan.php?id=<?php echo $karyawan['karyawan_id']; ?>" class="action-link">Edit</a>
                                <a href="daftar_karyawan.php?action=hapus&id=<?php echo $karyawan['karyawan_id']; ?>" class="action-link delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data karyawan ini?');">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
