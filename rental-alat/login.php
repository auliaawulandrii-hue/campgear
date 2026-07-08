<?php
require 'config.php';

// Inisialisasi nilai default kotak input agar kosong jika tidak ada cookie
$saved_username = "";
$saved_password = "";
$cookie_checked = "";

// 1. CEK COOKIE: Jika ada cookie tersimpan, ambil isinya untuk ditampilkan ke kotak input
if (isset($_COOKIE['remember_username']) && isset($_COOKIE['remember_password'])) {
    $saved_username = $_COOKIE['remember_username'];
    $saved_password = $_COOKIE['remember_password'];
    $cookie_checked = "checked"; // Otomatis mencentang kembali checkbox-nya
}

// Proteksi normal: Jika session login sudah aktif, tetap langsung masuk ke index
if (isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // VALIDASI ADMIN INTERNAL
    if (empty($username) || empty($password)) {
        $error = "Semua kolom input wajib diisi!";
    } elseif ($username === 'admin' && $password === 'admin123') {
        $_SESSION['login'] = true;
        $_SESSION['user'] = 'admin';

        // 2. LOGIKA KUNCI REMEMBER ME:
        if (isset($_POST['remember'])) {
            // Jika dicentang, simpan teks username & password asli ke cookie selama 30 hari
            setcookie('remember_username', $username, time() + (86400 * 30), "/");
            setcookie('remember_password', $password, time() + (86400 * 30), "/");
        } else {
            // Jika TIDAK dicentang, hapus cookie lama (set mundur waktunya)
            setcookie('remember_username', '', time() - 3600, "/");
            setcookie('remember_password', '', time() - 3600, "/");
        }

        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CampGear Admin</title>
    <link rel="stylesheet" href="login-style.css">
</head>
<body>

    <!-- Top Navigation Bar dengan Fungsi Klik Interaktif -->
    <div class="nav-container">
        <div class="logo">Camp<span>Gear</span></div>
        <div class="nav-links">
            <a href="#" class="btn-nav-login active">Login</a>
        </div>
    </div>

    <!-- Kotak Login Glassmorphism -->
    <div class="login-box">
        <div class="close-btn" onclick="alert('Ini adalah halaman utama sistem. Selesaikan autentikasi untuk masuk ke panel.')">✕</div>
        <h2>Login</h2>
        
        <?php if($error): ?><div class="error"><?= $error; ?></div><?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($saved_username); ?>" placeholder="Masukkan username" required autocomplete="off">
                    <span class="input-icon"></span>
                </div>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" value="<?= htmlspecialchars($saved_password); ?>" placeholder="Masukkan password" required>
                    <span class="input-icon"></span>
                </div>
            </div>
            
            <div class="options-bar">
                <label class="remember-group">
                    <input type="checkbox" id="remember" name="remember" <?= $cookie_checked; ?>> Remember me
                </label>
                <a href="#" onclick="openModal('forgot')">Forgot Password?</a>
            </div>
            
            <button type="submit" class="btn">Login</button>
            
            <a href="index.php" style="display: block; text-align: center; text-decoration: none; margin-top: 12px; padding: 14px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); color: #FFFFFF; border-radius: 10px; font-size: 15px; font-weight: 700; transition: all 0.2s ease;" onmouseover="this.style.background='rgba(255,255,255,0.15)'" onmouseout="this.style.background='rgba(255,255,255,0.08)'">
                ⬅️ Kembali ke Beranda
            </a>
        </form>
    </div>

    <!-- ELEMEN MODAL UNTUK JENDELA INFORMASI TOMBOL MENU NAVIGASI -->
    <div id="infoModal" class="nav-modal">
        <div class="nav-modal-content">
            <span class="close-modal-btn" onclick="closeModal()">&times;</span>
            <h3 id="modalTitle">Judul Informasi</h3>
            <p id="modalBody">Isi konten informasi disini...</p>
        </div>
    </div>

    <!-- JAVASCRIPT UNTUK MENGATUR POP-UP MODAL BERFUNGSI -->
    <script>
        function openModal(type) {
            const modal = document.getElementById('infoModal');
            const title = document.getElementById('modalTitle');
            const body = document.getElementById('modalBody');
            
            if (type === 'home') {
                title.innerText = '🏕️ Selamat Datang di CampGear';
                body.innerText = 'CampGear adalah platform manajemen internal terpadu untuk bisnis persewaan alat-alat camping dan logistik outdoor. Sektor operasional kami meliputi tracking inventaris, manajemen denda, hingga pembukuan keuangan basecamp secara real-time.';
            } else if (type === 'about') {
                title.innerText = '🌲 Tentang Aplikasi CampGear';
                body.innerText = 'Sistem ini dibangun khusus untuk memenuhi kebutuhan standarisasi modul praktikum pemrograman web dengan arsitektur basis data relasional yang efisien. Memudahkan operator memantau sisa kuota unit tenda atau carrier gunung tanpa error.';
            } else if (type === 'services') {
                title.innerText = '🛠️ Layanan Sistem';
                body.innerText = 'Fitur inti aplikasi mencakup sinkronisasi otomatis status ketersediaan stok alat camping, kalkulasi otomatis tarif sewa berbasis durasi harian, hingga pencatatan log logistik untuk alat yang rusak akibat pemakaian pelanggan.';
            } else if (type === 'contact') {
                title.innerText = '📞 Kontak Support IT';
                body.innerText = 'Jika Anda mengalami kendala teknis operasional terkait hak akses session admin atau kegagalan sinkronisasi pangkalan data MySQL, silakan hubungi Database Administrator di Laboratorium Informatika Universitas.';
            } else if (type === 'forgot') {
                title.innerText = '🔑 Reset Akses Password';
                body.innerText = 'Sistem Keamanan CampGear mendeteksi bahwa ini adalah panel internal. Silakan hubungi koordinator IT untuk memperbarui kredensial login Anda secara langsung lewat tabel basis data.';
            } else if (type === 'register') {
                title.innerText = '🔒 Registrasi Pengguna Baru';
                body.innerText = 'Akses pendaftaran akun operator baru dibatasi demi keamanan logistik. Akun kasir hanya dapat dibuat dan divalidasi langsung oleh administrator utama melalui hak akses root server database.';
            }
            
            modal.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('infoModal').style.display = 'none';
        }

        // Tutup modal otomatis jika user mengklik area luar kotak putih
        window.onclick = function(event) {
            const modal = document.getElementById('infoModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>