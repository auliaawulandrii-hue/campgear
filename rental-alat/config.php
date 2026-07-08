<?php
// UBAH KEMBALI KE SETELAN LOCALHOST LAPTOP (XAMPP)
$host     = "localhost";        // Wajib pakai localhost
$user     = "root";             // User bawaan XAMPP adalah root
$password = "";                 // Password bawaan XAMPP adalah kosong/tanpa spasi
$dbname   = "rentalalat";         // Sesuaikan dengan nama databasemu yang ada di localhost/phpmyadmin

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Koneksi ke database gagal: " . $conn->connect_error);
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// LETAKKAN KODE INI DI BAGIAN PALING BAWAH FILE config.php
function check_login() {
    // Memastikan session sudah aktif sebelum mengecek data
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // MENYELARASKAN DENGAN SESS_LOGIN ASLI DI FILE login.php KAMU
    // Di login.php kamu menggunakan $_SESSION['login'] = true;
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header("Location: login.php");
        exit;
    }
}
