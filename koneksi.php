<?php
// koneksi.php

$host = "localhost";    // Host database Anda
$user = "root";         // Username database Anda
$pass = "";             // Password database Anda
$db = "db_bisnis_owner"; // Nama database Anda

$koneksi = new mysqli($host, $user, $pass, $db);

if ($koneksi->connect_error) {
    // Di lingkungan produksi, jangan tampilkan connect_error
    die("Koneksi gagal.");
}
$koneksi->set_charset("utf8mb4");

// Fungsi pembantu untuk error handling
function db_error($koneksi, $msg = "Terjadi kesalahan sistem. Data gagal diproses.") {
    // Di sini, Anda bisa mencatat error $koneksi->error ke log server
    // Tapi kita hanya akan menampilkan pesan generik
    return $msg;
}

// Fungsi format Rupiah
function format_rp($angka) {
    return 'Rp. ' . number_format($angka, 0, ',', '.');
}
// --- Tambahkan kode ini ke file koneksi.php Anda ---

// Fungsi untuk memformat angka menjadi format Rupiah
if (!function_exists('format_rp')) {
    function format_rp($angka) {
        $hasil_rupiah = "Rp " . number_format($angka, 0, ',', '.');
        return $hasil_rupiah;
    }
}
// ---------------------------------------------------
?>
