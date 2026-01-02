<?php
// Memuat koneksi database
include 'koneksi.php';

// Inisialisasi variabel pesan
$message = '';
$message_type = ''; // success, error, info
$show_register = isset($_GET['p']) && $_GET['p'] == 'daftar';

// --- LOGIKA PENDAFTARAN OWNER BARU ---
if (isset($_POST['register_owner'])) {
    $username = strtolower($_POST['reg_username']);
    $pin = $_POST['reg_pin'];
    $pin_confirm = $_POST['reg_pin_confirm'];

    // 1. Validasi Input
    if (empty($username) || empty($pin) || empty($pin_confirm)) {
        $message = "Semua kolom harus diisi.";
        $message_type = 'error';
    } elseif ($pin != $pin_confirm) {
        $message = "Konfirmasi PIN tidak cocok.";
        $message_type = 'error';
    } elseif (!preg_match('/^[a-z0-9]+$/', $username)) {
        $message = "Username harus berisi huruf kecil dan angka saja.";
        $message_type = 'error';
    } elseif (!preg_match('/^\d{6}$/', $pin)) {
        $message = "PIN harus 6 digit angka.";
        $message_type = 'error';
    } else {
        // 2. Cek ketersediaan Username
        $check_sql = "SELECT username FROM owners WHERE username = ?";
        $stmt = $koneksi->prepare($check_sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Username sudah digunakan, silakan pilih yang lain.";
            $message_type = 'error';
        } else {
            // 3. Simpan data (Disarankan menggunakan hashing untuk pin/password di produksi nyata!)
            // Di contoh ini, kita simpan PIN sebagai teks biasa sesuai permintaan, tapi JANGAN lakukan ini di sistem nyata.
            $insert_sql = "INSERT INTO owners (username, pin) VALUES (?, ?)";
            $stmt_insert = $koneksi->prepare($insert_sql);
            $stmt_insert->bind_param("ss", $username, $pin);

            if ($stmt_insert->execute()) {
                $message = "Pendaftaran berhasil! Silakan Log In.";
                $message_type = 'success';
                $show_register = false; // Kembali ke form login
            } else {
                $message = "Pendaftaran gagal. Silakan coba lagi.";
                $message_type = 'error';
            }
            $stmt_insert->close();
        }
        $stmt->close();
    }
    
    if ($message_type == 'error') {
        $show_register = true; // Tetap di halaman daftar jika ada error
    }
}


// --- LOGIKA LOG IN ---
if (isset($_POST['login'])) {
    $role = $_POST['role'];
    
    if ($role == 'owner') {
        $username = $_POST['username'];
        $pin = $_POST['pin'];

        // Cek Owner
        $sql = "SELECT owner_id, username FROM owners WHERE username = ? AND pin = ?";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("ss", $username, $pin);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $data = $result->fetch_assoc();
            // Inisialisasi Sesi (Simulasi Log In)
            session_start();
            $_SESSION['user_id'] = $data['owner_id'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['role'] = 'owner';
            header("Location: dashboard_owner.php");
            exit();
        } else {
            $message = "Log In Gagal: Username atau PIN salah.";
            $message_type = 'error';
        }
        $stmt->close();

    } elseif ($role == 'karyawan') {
        $kode_khusus = $_POST['kode_khusus'];
        
        // Cek Karyawan
        $sql = "SELECT karyawan_id, nama, jabatan FROM karyawan WHERE kode_khusus = ?";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("s", $kode_khusus);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $data = $result->fetch_assoc();
            // Inisialisasi Sesi (Simulasi Log In)
            session_start();
            $_SESSION['user_id'] = $data['karyawan_id'];
            $_SESSION['username'] = $data['nama'];
            $_SESSION['role'] = $data['jabatan']; // Staff Admin atau Human Resource
            header("Location: dashboard_karyawan.php"); // Alihkan ke dashboard Karyawan
            exit();
        } else {
            $message = "Log In Gagal: Kode Khusus salah.";
            $message_type = 'error';
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In Sistem Bisnis - Elegan</title>
    <style>
        /* CSS Tema Elegan */
        :root {
            --color-primary: #5D50A0; /* Ungu Tua/Lavender */
            --color-secondary: #F8F8F8; /* Abu-abu Sangat Terang */
            --color-text-dark: #333333;
            --color-success: #4CAF50;
            --color-error: #D32F2F;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: var(--color-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            box-sizing: border-box;
        }

        h2 {
            text-align: center;
            color: var(--color-text-dark);
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--color-text-dark);
            font-weight: bold;
        }

        input[type="text"], 
        input[type="password"], 
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus, 
        input[type="password"]:focus, 
        select:focus {
            border-color: var(--color-primary);
            outline: none;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: var(--color-primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #4A4080;
        }

        .role-fields {
            margin-top: 15px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
        }

        .alert.error {
            background-color: #ffebee;
            color: var(--color-error);
            border: 1px solid var(--color-error);
        }

        .alert.success {
            background-color: #e8f5e9;
            color: var(--color-success);
            border: 1px solid var(--color-success);
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .register-link a {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: bold;
        }

        /* Tampilan Khusus Log In Karyawan (di awal disembunyikan) */
        #karyawan-fields {
            display: none;
        }
    </style>
</head>
<body>

<div class="container">
    <?php if ($show_register): ?>
        <h2>Daftar Akun Owner</h2>
        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php?p=daftar">
            <div class="form-group">
                <label for="reg_username">Username</label>
                <input type="text" id="reg_username" name="reg_username" required value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="reg_pin">PIN (6 Digit Angka)</label>
                <input type="password" id="reg_pin" name="reg_pin" maxlength="6" pattern="\d{6}" title="PIN harus 6 digit angka" required>
            </div>
            <div class="form-group">
                <label for="reg_pin_confirm">Konfirmasi PIN</label>
                <input type="password" id="reg_pin_confirm" name="reg_pin_confirm" maxlength="6" pattern="\d{6}" title="PIN harus 6 digit angka" required>
            </div>
            <button type="submit" name="register_owner">Daftar Sekarang</button>
        </form>
        <div class="register-link">
            Sudah punya akun? <a href="index.php">Log In</a>
        </div>
        
    <?php else: ?>
        <h2>Log In BisnisKu</h2>
        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['status']) && $_GET['status'] == 'logout'): ?>
            <div class="alert success">Anda telah berhasil Log Out.</div>
        <?php endif; ?>

        <form method="POST" action="index.php">
            <div class="form-group">
                <label for="role">Log In sebagai :</label>
                <select id="role" name="role" onchange="toggleLoginFields(this.value)">
                    <option value="owner">Owner</option>
                    <option value="karyawan">Karyawan</option>
                </select>
            </div>

            <div class="role-fields" id="owner-fields">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username">
                </div>
                <div class="form-group">
                    <label for="pin">PIN</label>
                    <input type="password" id="pin" name="pin" maxlength="6">
                </div>
            </div>

            <div class="role-fields" id="karyawan-fields">
                <div class="form-group">
                    <label for="kode_khusus">Kode Khusus Karyawan (4 Digit)</label>
                    <input type="text" id="kode_khusus" name="kode_khusus" maxlength="4">
                </div>
            </div>
            
            <button type="submit" name="login">Masuk</button>
        </form>
        
        <div class="register-link">
            Belum punya akun? <a href="index.php?p=daftar">Daftar</a>
        </div>
        
    <?php endif; ?>
</div>

<script>
    // Fungsi untuk menampilkan/menyembunyikan form berdasarkan role
    function toggleLoginFields(role) {
        const ownerFields = document.getElementById('owner-fields');
        const karyawanFields = document.getElementById('karyawan-fields');
        const usernameInput = document.getElementById('username');
        const pinInput = document.getElementById('pin');
        const kodeKhususInput = document.getElementById('kode_khusus');

        if (role === 'owner') {
            ownerFields.style.display = 'block';
            karyawanFields.style.display = 'none';
            // Set required untuk owner
            usernameInput.setAttribute('required', 'required');
            pinInput.setAttribute('required', 'required');
            kodeKhususInput.removeAttribute('required');
        } else if (role === 'karyawan') {
            ownerFields.style.display = 'none';
            karyawanFields.style.display = 'block';
            // Set required untuk karyawan
            kodeKhususInput.setAttribute('required', 'required');
            usernameInput.removeAttribute('required');
            pinInput.removeAttribute('required');
        }
    }

    // Panggil fungsi saat halaman dimuat untuk mengatur tampilan awal
    document.addEventListener('DOMContentLoaded', () => {
        // Tentukan role default (Owner)
        toggleLoginFields(document.getElementById('role').value);
    });
</script>
</body>
</html>
