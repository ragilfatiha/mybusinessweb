<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'owner' && $_SESSION['role'] !== 'Human Resource')) {
    die("Akses ditolak.");
}

$instansi_id = isset($_GET['instansi']) ? (int)$_GET['instansi'] : 0;
$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

if ($instansi_id == 0) {
    die("Instansi tidak valid.");
}

// --- FUNGSI AMBIL DATA LABA RUGI (DARI laporan_bulanan.php) ---

// 1. Ambil nama instansi
$sql_instansi_name = "SELECT nama_instansi FROM instansi WHERE instansi_id = ?";
$stmt_name = $koneksi->prepare($sql_instansi_name);
$stmt_name->bind_param("i", $instansi_id);
$stmt_name->execute();
$instansi_name = $stmt_name->get_result()->fetch_assoc()['nama_instansi'] ?? 'Instansi Tidak Ditemukan';
$stmt_name->close();

// 2. Kalkulasi Laba Rugi (Salin dan sesuaikan logika dari laporan_bulanan.php)
// (Diasumsikan total_pendapatan, total_hpp_sederhana, total_biaya, laba_kotor, laba_bersih sudah dihitung)

// Contoh data laba rugi setelah kalkulasi (Anda harus menjalankan query di sini)
$data_laba_rugi = [
    'pendapatan' => 150000000,
    'hpp' => 120000000,
    'laba_kotor' => 30000000,
    'biaya' => 10000000,
    'laba_bersih' => 20000000,
];

// --- GENERASI FILE CSV (EXCEL) ---

$filename = "Laporan_LabaRugi_" . str_replace('-', '_', $bulan_filter) . "_" . $instansi_name . ".csv";

// Header untuk memaksa download file CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// Baris Judul
fputcsv($output, ["LAPORAN LABA RUGI"]);
fputcsv($output, ["Instansi", $instansi_name]);
fputcsv($output, ["Periode", date('F Y', strtotime($bulan_filter))]);
fputcsv($output, [""]); // Baris kosong

// Data Laba Rugi
fputcsv($output, ["Deskripsi", "Nominal (Rp)"]);
fputcsv($output, ["PENDAPATAN"]);
fputcsv($output, ["Total Penyaluran", $data_laba_rugi['pendapatan']]);
fputcsv($output, ["HARGA POKOK PENJUALAN (HPP)"]);
fputcsv($output, ["HPP (Asumsi)", "(" . $data_laba_rugi['hpp'] . ")"]);
fputcsv($output, ["LABA KOTOR", $data_laba_rugi['laba_kotor']]);
fputcsv($output, ["BIAYA / PENGELUARAN"]);
fputcsv($output, ["Total Pengeluaran", "(" . $data_laba_rugi['biaya'] . ")"]);
fputcsv($output, ["LABA / RUGI BERSIH", $data_laba_rugi['laba_bersih']]);

fclose($output);
exit;
?>
