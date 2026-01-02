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
$instansi_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$data = null;

// --- READ DATA YANG AKAN DIEDIT ---
if ($instansi_id > 0) {
    $sql_read = "SELECT * FROM instansi WHERE instansi_id = ? AND owner_id = ?";
    $stmt_read = $koneksi->prepare($sql_read);
    $stmt_read->bind_param("ii", $instansi_id, $owner_id);
    $stmt_read->execute();
    $result_read = $stmt_read->get_result();
    if ($result_read->num_rows == 1) {
        $data = $result_read->fetch_assoc();
    } else {
        $message = "Instansi tidak ditemukan atau Anda tidak memiliki akses.";
        $message_type = 'error';
    }
    $stmt_read->close();
}

// --- LOGIKA UPDATE ---
if (isset($_POST['update_instansi']) && $data) {
    $nama = $_POST['nama_instansi'];
    $informasi = $_POST['informasi'];
    $alamat = $_POST['alamat'];
    $telp = $_POST['no_telp'];
    $email = $_POST['email'];

    $sql_update = "UPDATE instansi SET nama_instansi=?, informasi=?, alamat=?, no_telp=?, email=? WHERE instansi_id=? AND owner_id=?";
    $stmt_update = $koneksi->prepare($sql_update);
    $stmt_update->bind_param("sssssii", $nama, $informasi, $alamat, $telp, $email, $instansi_id, $owner_id);

    if ($stmt_update->execute()) {
        header("Location: daftar_instansi.php?msg=Data%20telah%20diperbarui&type=success");
        exit();
    } else {
        $message = "Gagal memperbarui data instansi: " . $stmt_update->error;
        $message_type = 'error';
    }
    $stmt_update->close();
}

// Jika data tidak ditemukan, kembali ke daftar
if (!$data && $message_type !== 'error') {
    header("Location: daftar_instansi.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Instansi</title>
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
    <div class="main-content">
        <h1><?php echo htmlspecialchars($data['nama_instansi'] ?? 'N/A'); ?></h1>

        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($data): ?>
            <div class="section-card">
                <h3>Form Edit Instansi</h3>
                <form method="POST" action="edit_instansi.php?id=<?php echo $instansi_id; ?>">
                    <div class="form-group">
                        <label for="nama_instansi">Nama Instansi :</label>
                        <input type="text" name="nama_instansi" value="<?php echo htmlspecialchars($data['nama_instansi']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="informasi">Jenis Industri :</label>
                        <select name="informasi" required>
                            <?php 
                            $options = ['Industri', 'Minyak dan Gas', 'Food & Beverage', 'Automotives', 'Telco'];
                            foreach ($options as $opt) {
                                $selected = ($data['informasi'] == $opt) ? 'selected' : '';
                                echo "<option value='{$opt}' {$selected}>{$opt}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group"><label for="alamat">Alamat :</label><textarea name="alamat"><?php echo htmlspecialchars($data['alamat']); ?></textarea></div>
                    <div class="form-group"><label for="no_telp">No. Telp :</label><input type="text" name="no_telp" value="<?php echo htmlspecialchars($data['no_telp']); ?>"></div>
                    <div class="form-group"><label for="email">Email :</label><input type="email" name="email" value="<?php echo htmlspecialchars($data['email']); ?>"></div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_instansi">Simpan</button>
                        <a class="btn-canc" href="daftar_instansi.php">Batal</a></button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
