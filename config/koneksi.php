<?php
/**
 * FILE KONEKSI DATABASE
 * ================================
 * File ini digunakan untuk menghubungkan
 * aplikasi PHP ke database MySQL
 */

// KONFIGURASI DATABASE
$servername = "localhost";    // Nama server
$username = "root";           // Username MySQL (default: root)
$password = "";               // Password MySQL (default: kosong)
$dbname = "perpustakaan2";     // Nama database yang dibuat

// BUAT KONEKSI
$conn = new mysqli($servername, $username, $password, $dbname);

// CEK KONEKSI BERHASIL ATAU TIDAK
if ($conn->connect_error) {
    die("❌ Koneksi Gagal: " . $conn->connect_error);
}

// SET CHARSET (AGAR KARAKTER INDONESIA TAMPIL DENGAN BAIK)
$conn->set_charset("utf8");

// KALAU BERHASIL
echo "✅ Koneksi Database Berhasil!";

?>