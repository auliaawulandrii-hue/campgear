<?php
// AMBIL DATA INVENTARIS ASLI DARI DATABASE
$katalog_full = $conn->query("SELECT * FROM alat ORDER BY id DESC");
?>

@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

<style>
    /* BENTENG PENGAMAN: Menyembunyikan Navigasi Utama Kasir saat Landing Page Aktif */
    .sidebar, .main-nav, nav:not(.landing-nav), header:not(#hero), .nav-modal, .options-bar, .sidebar-menu {
        display: none !important;
    }
    
    /* Reset total layout mengikuti latar belakang gelap kabut halaman login */
    body, .content, main {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        background: linear-gradient(rgba(20, 35, 50, 0.65), rgba(15, 23, 30, 0.9)), url('https://images.unsplash.com/photo-1448375240586-882707db888b?q=80&w=1920') no-repeat center center fixed !important;
        background-size: cover !important;
        color: #FFFFFF !important;
    }

    html {
        scroll-behavior: smooth;
    }

/* ================= TAMPILAN KATALOG KACA PREMIUM (KONTRAS & BERSIH) ================= */
    .catalog-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 25px;
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    /* Kunci Kontras: Mengubah background menjadi putih transparan yang lebih tebal */
    .catalog-item {
        background: rgba(255, 255, 255, 0.85) !important; /* Terang, kontras, tapi tetap tembus pandang */
        backdrop-filter: blur(20px) !important;
        -webkit-backdrop-filter: blur(20px) !important;
        border: 1px solid rgba(255, 255, 255, 0.6) !important; /* Garis tepi putih tegas */
        border-radius: 14px !important;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        text-align: left;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15); /* Bayangan lembut agar kotak terlihat melayang */
    }

    .catalog-item:hover {
        transform: translateY(-8px);
        background: rgba(255, 255, 255, 0.95) !important; /* Lebih solid saat diarahkan kursor */
        box-shadow: 0 16px 35px rgba(0, 0, 0, 0.3);
    }

    .catalog-image-wrapper {
        position: relative;
        width: 100%;
        height: 200px;
        background-color: #EAEAEA;
        overflow: hidden;
    }

    .catalog-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .catalog-item:hover .catalog-image {
        transform: scale(1.04); /* Efek zoom-in halus saat di-hover agar interaktif */
    }

    /* Mengembalikan warna badge stok agar tegas di latar belakang terang */
    .catalog-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        z-index: 2;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .badge-success {
        background-color: #E8F5E9 !important;
        color: #1B5E20 !important;
        border: 1px solid #C8E6C9;
    }

    .badge-danger {
        background-color: #FFEBEE !important;
        color: #B71C1C !important;
        border: 1px solid #FFCDD2;
    }

    .catalog-body {
        padding: 22px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    /* Warna komponen teks disesuaikan kembali menjadi gelap tajam agar terbaca sempurna */
    .catalog-category {
        font-size: 10px;
        background: #F0F2F0 !important;
        color: #4F5E55 !important;
        padding: 4px 10px;
        border-radius: 4px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        align-self: flex-start;
    }

    .catalog-title {
        margin: 12px 0 6px 0;
        color: #1B3B2B !important; /* Hijau gelap CampGear asli */
        font-size: 18px;
        font-weight: 700;
        line-height: 1.4;
        letter-spacing: -0.3px;
    }

    .catalog-price {
        margin-top: auto;
        padding-top: 14px;
        border-top: 1px solid #E5E0D8 !important; /* Garis pembatas solid abu-abu tipis murni */
        font-size: 16px;
        font-weight: 700;
        color: #E07A5F !important; /* Warna oranye terracotta khas kasir */
    }

    /* BACKGROUND UTAMA CARD: Diubah dari putih solid menjadi kaca transparan gelap kabut */
    .catalog-item {
        background: rgba(20, 35, 50, 0.4) !important; /* Kaca Gelap Transparan */
        backdrop-filter: blur(15px) !important;
        -webkit-backdrop-filter: blur(15px) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important; /* Bingkai tipis transparan */
        border-radius: 12px !important;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: all 0.3s ease;
        position: relative;
        text-align: left;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .catalog-item:hover {
        transform: translateY(-5px);
        background: rgba(20, 35, 50, 0.6) !important; /* Lebih tegas saat di-hover */
        border-color: rgba(255, 255, 255, 0.25) !important;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.4);
    }

    .catalog-image-wrapper {
        position: relative;
        width: 100%;
        height: 200px;
        background-color: rgba(0, 0, 0, 0.2);
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .catalog-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.9; /* Mengurangi kecerahan gambar agar pas dengan tema */
    }

    .catalog-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        z-index: 2;
    }

    /* Warna teks badge di dalam gambar dibuat lebih soft dan seimbang */
    .badge-success {
        background-color: rgba(46, 125, 50, 0.25) !important;
        color: #A5D6A7 !important;
        border: 1px solid rgba(76, 175, 80, 0.3);
    }

    .badge-danger {
        background-color: rgba(198, 40, 40, 0.25) !important;
        color: #EF9A9A !important;
        border: 1px solid rgba(244, 67, 54, 0.3);
    }

    .catalog-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    /* Mengubah warna teks komponen dalam card agar kontras di atas warna gelap */
    .catalog-category {
        font-size: 11px;
        background: rgba(255, 255, 255, 0.1) !important;
        color: rgba(255, 255, 255, 0.7) !important;
        padding: 4px 10px;
        border-radius: 4px;
        font-weight: 600;
        text-transform: uppercase;
        align-self: flex-start;
    }

    .catalog-title {
        margin: 12px 0 6px 0;
        color: #FFFFFF !important; /* Judul Alat Camping diubah menjadi Putih */
        font-size: 17px;
        font-weight: 700;
        line-height: 1.4;
    }

    .catalog-price {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px dashed rgba(255, 255, 255, 0.15) !important;
        font-size: 15px;
        font-weight: 700;
        color: #FFD2D4 !important; /* Warna harga tetap pink salem estetik */
    }
</style>

<nav class="landing-nav" style="position: fixed; top: 0; left: 0; width: 100%; display: flex; justify-content: space-between; align-items: center; padding: 25px 50px; box-sizing: border-box; z-index: 99999; background: rgba(15, 23, 30, 0.8); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255,255,255,0.05);">
    <div class="logo" style="color: #FFFFFF; font-size: 22px; font-weight: 800; letter-spacing: -0.5px;">⛺ CampGear</div>
    <div class="menu" style="display: flex; gap: 30px; align-items: center;">
        <a href="#hero" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 14px; font-weight: 600;">Home</a>
        <a href="#keunggulan" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 14px; font-weight: 600;">Keunggulan</a>
        <a href="#katalog" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 14px; font-weight: 600;">Katalog</a>
        <a href="login.php" style="background: #131921; color: white; padding: 10px 24px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 700; border: 1px solid rgba(255,255,255,0.15); transition: 0.2s;">Masuk Konsol</a>
    </div>
</nav>

<header id="hero" style="height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 0 20px; box-sizing: border-box;">
    <h1 style="font-size: 52px; font-weight: 800; margin: 0; letter-spacing: -1px; color: #FFFFFF; text-shadow: 0 4px 10px rgba(0,0,0,0.4);">Jelajahi Alam Bebas Tanpa Batas</h1>
    <p style="font-size: 17px; margin: 18px 0 35px 0; max-width: 600px; color: rgba(255,255,255,0.75); font-weight: 400; line-height: 1.6;">
        Penyedia layanan rental perlengkapan camping premium terlengkap. Tenda kokoh, ransel carrier nyaman, dan peralatan higienis siap menemani petualangan Anda.
    </p>
</header>

<section id="keunggulan" style="padding: 100px 50px; text-align: center; box-sizing: border-box; background: rgba(15, 23, 30, 0.4);">
    <h2 style="color: #FFFFFF; font-size: 32px; font-weight: 800; margin-bottom: 10px;">Mengapa Memilih CampGear?</h2>
    <p style="color: rgba(255,255,255,0.6); font-size: 15px; margin-bottom: 60px;">Kualitas logistik petualangan Anda adalah prioritas utama sistem manajemen kami.</p>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto;">
            <div class="catalog-item" style="padding: 40px 30px;">
                <h3 style="color: #4cac7c; margin-top: 0; margin-bottom: 12px; font-size: 19px; font-weight: 700;">Steril & Bersih</h3>
                <p style="color: #4F5E55; font-size: 14px; line-height: 1.6; margin: 0;">Semua tenda dan sleeping bag dicuci bersih serta didisinfeksi pasca-sewa secara berkala.</p>
            </div>
            <div class="catalog-item" style="padding: 40px 30px;">
                <h3 style="color: #4cac7c; margin-top: 0; margin-bottom: 12px; font-size: 19px; font-weight: 700;">Kondisi Alat Prima</h3>
                <p style="color: #4F5E55; font-size: 14px; line-height: 1.6; margin: 0;">Log maintenance yang ketat memastikan tidak ada pasak bengkok atau frame tenda patah yang lolos ke tangan penyewa.</p>
            </div>
            <div class="catalog-item" style="padding: 40px 30px;">
                <h3 style="color: #4cac7c; margin-top: 0; margin-bottom: 12px; font-size: 19px; font-weight: 700;">Sewa & Balik Cepat</h3>
                <p style="color: #4F5E55; font-size: 14px; line-height: 1.6; margin: 0;">Sistem pencatatan terpusat memudahkan kasir mendata pengembalian barang dan kalkulasi denda otomatis.</p>
            </div>
        </div>
</section>

<!-- SECTION KATALOG (GRID CARD KEMBAR IDENTIK 100% DENGAN ALAT.PHP) -->
<section id="katalog" style="padding: 100px 50px; text-align: center; box-sizing: border-box;">
    <h2 style="color: #FFFFFF; font-size: 32px; font-weight: 800; margin-bottom: 10px;">Koleksi Perlengkapan Rental Kami</h2>
    <p style="color: rgba(255,255,255,0.6); font-size: 15px; margin-bottom: 60px;">Berikut unit inventaris camping terdaftar asli yang disinkronkan langsung dari sistem.</p>
    
    <div class="catalog-grid">
        <?php if ($katalog_full && $katalog_full->num_rows > 0): ?>
            <?php while($row = $katalog_full->fetch_assoc()): 
                
                // 🛠️ FIX KUNCI UTAMA: Arahkan pembacaan ke folder 'uploads/' sesuai struktur phpMyAdmin Anda
                $file_gambar = !empty($row['gambar']) ? trim($row['gambar']) : '';
                
                if (!empty($file_gambar) && file_exists("uploads/" . $file_gambar)) {
                    $img_url = "uploads/" . $file_gambar;
                } else {
                    // Jika file fisik tidak ditemukan di folder uploads/, gunakan gambar placeholder default
                    $img_url = 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?q=80&w=400';
                }
                
                $stok_unit = isset($row['stok']) ? (int)$row['stok'] : 0;
            ?>
            <!-- CARD COMPONENT SAMA PERSIS DENGAN HALAMAN DATA ALAT INTERNAL -->
            <div class="catalog-item">
                <div class="catalog-image-wrapper">
                    <!-- Badge Stok Lembut (Green jika > 0, Red jika habis) mengikuti alat.php -->
                    <?php if ($stok_unit > 0): ?>
                        <span class="catalog-badge badge-success">Tersedia: <?= $stok_unit; ?> Unit</span>
                    <?php else: ?>
                        <span class="catalog-badge badge-danger">Habis disewa</span>
                    <?php endif; ?>
                    
                    <img src="<?= $img_url; ?>" alt="<?= htmlspecialchars($row['nama_alat']); ?>" class="catalog-image">
                </div>
                
                <div class="catalog-body">
                    <span class="catalog-category"><?= htmlspecialchars($row['kategori']) ?></span>
                    <h4 class="catalog-title"><?= htmlspecialchars($row['nama_alat']) ?></h4>
                    
                    <p class="catalog-price">
                        <span style="font-size: 11px; color: #7F8C82; display: block; font-weight: 500; margin-bottom: 2px;">Tarif Sewa:</span>
                        Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?> <span style="font-size: 12px; color: #7F8C82; font-weight: 500;">/ hari</span>
                    </p>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="catalog-item" style="grid-column: 1 / -1; text-align: center; color: #7F8C82; padding: 40px; background: white;">
                Belum ada data unit alat camping yang terdaftar di database toko.
            </div>
        <?php endif; ?>
    </div>
</section>

<footer style="background: rgba(15, 23, 30, 0.9); color: rgba(255,255,255,0.4); text-align: center; padding: 35px 20px; font-size: 13px; border-top: 1px solid rgba(255,255,255,0.05); width: 100%; box-sizing: border-box;">
    <p style="margin: 0;">&copy; 2026 CampGear Rental Management System. All Rights Reserved.</p>
</footer>