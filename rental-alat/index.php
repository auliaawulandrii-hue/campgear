<?php
// 1. AKTIFKAN SESSION DI BARIS PERTAMA
session_start(); 

// 2. HUBUNGKAN KE DATABASE ONLINE
include "config.php"; 

// 3. AMAN: Membuat fungsi check_login() langsung di sini agar sistem tidak mogok/eror
if (!function_exists('check_login')) {
    function check_login() {
        // Jika kasir/petugas belum masuk, tendang kembali ke halaman login.php
        if (!isset($_SESSION['login']) && !isset($_SESSION['user'])) {
            header("Location: login.php");
            exit;
        }
    }
}

// 4. LOGIKA UTAMA: Jika user BELUM login dan sedang berada di halaman utama polos, tampilkan Landing Page
if (!isset($_GET['page']) && !isset($_SESSION['login'])) {
    include 'pages/landing.php';
    exit; 
}

// 5. JALANKAN CEK LOGIN: Proteksi halaman internal kasir
check_login(); 

// Pastikan variabel `$page` di-set sebelum keluar dari blok PHP
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampGear - Sistem Rental Alat Camping</title>
    
    <!-- PANGGIL FILE CSS SANGAT UTAMA DI SINI -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <nav>
        <div class="brand">
            <a href="index.php?page=dashboard" style="text-decoration:none;">
                <h1>Camp<span>Gear</span></h1>
            </a>
        </div>
        <div class="menu-list">
            <a href="index.php?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>">Dashboard</a>
            <a href="index.php?page=alat" class="<?= $page=='alat'?'active':'' ?>">Data Alat</a>
            <a href="index.php?page=pelanggan" class="<?= $page=='pelanggan'?'active':'' ?>">Pelanggan</a>
            <a href="index.php?page=penyewaan" class="<?= $page=='penyewaan'?'active':'' ?>">Penyewaan</a>
            <a href="index.php?page=pengembalian" class="<?= $page=='pengembalian'?'active':'' ?>">Pengembalian</a>
            <a href="index.php?page=kerusakan" class="<?= $page=='kerusakan'?'active':'' ?>">Kerusakan</a>
            <a href="index.php?page=laporan" class="<?= $page=='laporan'?'active':'' ?>">Log Keuangan</a>
        </div>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-sm" onclick="return confirm('Keluar dari sistem CampGear?')">Keluar Panel</a>
        </div>
    </nav>

    <div class="main-container" style="flex: 1; display: flex; flex-direction: column; min-width: 0; background: transparent;">
        <header style="background: rgba(255, 255, 255, 0.08); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); border-bottom: 1px solid rgba(255, 255, 255, 0.1); padding: 24px 40px; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="font-size: 20px; font-weight: 700; color: #FFFFFF; text-transform: capitalize; margin: 0;">Modul Kelola: <?= htmlspecialchars($page); ?></h2>
            <div class="user-badge" style="background: rgba(255, 255, 255, 0.12); padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 600; color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.15);">
                Petugas: <strong><?= isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']) : 'Guest'; ?></strong>
            </div>
        </header>

        <main style="padding: 40px; flex: 1; overflow-y: auto; background: transparent;">
            <?php 
                $allowed_pages = ['dashboard', 'alat', 'pelanggan', 'penyewaan', 'pengembalian', 'kerusakan', 'laporan'];
                if (in_array($page, $allowed_pages)) {
                    include "pages/" . $page . ".php";
                } else {
                    echo "<h2 style='color: #FFFFFF;'>Halaman Tidak Ditemukan!</h2>";
                }
            ?>
        </main>
    </div>

    <script>
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                let inputs = this.querySelectorAll('input[type="number"]');
                inputs.forEach(input => {
                    if (parseFloat(input.value) < 0) {
                        alert('Error Validasi: Input angka tidak diperbolehkan bernilai negatif!');
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>