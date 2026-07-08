<?php
check_login();

// 1. Hitung total variasi alat camping yang dimiliki
$total_alat = $conn->query("SELECT COUNT(*) as total FROM alat")->fetch_assoc()['total'] ?? 0;

// 2. Hitung total unit stok alat yang siap disewakan (stok > 0)
$stok_tersedia = $conn->query("SELECT SUM(stok) as total FROM alat WHERE stok > 0")->fetch_assoc()['total'] ?? 0;

// 3. Hitung berapa banyak transaksi penyewaan yang sedang berjalan (belum dikembalikan)
$sewa_aktif = $conn->query("SELECT COUNT(*) as total FROM penyewaan WHERE id NOT IN (SELECT id_penyewaan FROM pengembalian)")->fetch_assoc()['total'] ?? 0;
if (!$sewa_aktif) {
    $sewa_aktif = $conn->query("SELECT COUNT(*) as total FROM penyewaan WHERE id_sewa NOT IN (SELECT id_penyewaan FROM pengembalian)")->fetch_assoc()['total'] ?? 0;
}

// 4. Hitung total pelanggan terdaftar
$total_pelanggan = $conn->query("SELECT COUNT(*) as total FROM pelanggan")->fetch_assoc()['total'] ?? 0;

// 5. Ambil transaksi penyewaan terbaru (dibatasi LIMIT 3 agar pas sebagai ringkasan aktivitas log)
$rent_log = $conn->query("SELECT * FROM penyewaan ORDER BY id_sewa DESC LIMIT 3");
if (!$rent_log) {
    $rent_log = $conn->query("SELECT * FROM penyewaan ORDER BY id DESC LIMIT 3");
}

?>

<div class="card" style="background: linear-gradient(120deg, #b6bab8 0%, #4d83a4 50%); border: none; color: #FFFFFF; padding: 35px; border-radius: 16px; margin-bottom: 25px;">
    <h2 style="color: #FFFFFF; font-size: 24px; font-weight: 800; margin: 0;">Selamat Datang di CampGear Console </h2>
    <p style="color: #ebecea; margin-top: 8px; font-size: 14px; max-width: 600px; margin-bottom: 0;">
        Sistem pemantauan logistik outdoor real-time. Gunakan menu di sebelah kiri untuk memproses pendaftaran log alat, cek kuota unit tenda, dan melacak keterlambatan durasi sewa pelanggan.
    </p>
</div>

<style>
    .stat-card {
        margin-bottom: 0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }
    /* Ketika di-hover, kartu terangkat, bayangan menebal, tapi warna dasar tetap pastel */
    .stat-card:hover {
        transform: translateY(-6px); 
        box-shadow: 0 12px 28px rgba(20, 35, 50, 0.15) !important;
        filter: brightness(0.97); /* Memberikan efek kedipan interaktif halus saat disentuh */
    }
</style>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 35px;">
    
    <div class="card stat-card" style="border-left: 5px solid #1B3B2B; background: rgba(232, 245, 233, 0.9); border-radius: 14px; padding: 24px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <p style="font-size: 11px; color: #4F5E55; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Katalog Alat</p>
        <h2 style="font-size: 34px; color: #1B3B2B; margin-top: 8px; font-weight: 800; margin-bottom: 0; line-height: 1;"><?= $total_alat; ?> <span style="font-size: 14px; font-weight: 600; color: #7F8C82;">Model</span></h2>
    </div>

    <div class="card stat-card" style="border-left: 5px solid #4CAC7C; background: rgba(226, 236, 233, 0.9); border-radius: 14px; padding: 24px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <p style="font-size: 11px; color: #4F5E55; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Total Stok Ready</p>
        <h2 style="font-size: 34px; color: #1B3B2B; margin-top: 8px; font-weight: 800; margin-bottom: 0; line-height: 1;"><?= $stok_tersedia; ?> <span style="font-size: 14px; font-weight: 600; color: #7F8C82;">Unit</span></h2>
    </div>

    <div class="card stat-card" style="border-left: 5px solid #E07A5F; background: rgba(253, 246, 244, 0.9); border-radius: 14px; padding: 24px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <p style="font-size: 11px; color: #7F8C82; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Rental Berjalan</p>
        <h2 style="font-size: 34px; color: #E07A5F; margin-top: 8px; font-weight: 800; margin-bottom: 0; line-height: 1;"><?= $sewa_aktif; ?> <span style="font-size: 14px; font-weight: 600; color: #7F8C82;">Nota</span></h2>
    </div>

    <div class="card stat-card" style="border-left: 5px solid #2F3E36; background: rgba(229, 231, 233, 0.9); border-radius: 14px; padding: 24px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <p style="font-size: 11px; color: #4F5E55; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Member Aktif</p>
        <h2 style="font-size: 34px; color: #2F3E36; margin-top: 8px; font-weight: 800; margin-bottom: 0; line-height: 1;"><?= $total_pelanggan; ?> <span style="font-size: 14px; font-weight: 600; color: #7F8C82;">Orang</span></h2>
    </div>

</div>

<div class="responsive-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
    
    <div class="card" style="margin-bottom: 0; background: rgba(226, 236, 233, 0.9); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.4); border-radius: 14px; padding: 28px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h3 style="margin-bottom: 20px; color: #1B3B2B; font-weight: 700; font-size: 18px;">Transaksi Keluar Terbaru</h3>
        <div class="table-responsive" style="margin-top: 0;">
            <table style="width: 100%; border-collapse: collapse; background: transparent !important;">
                <tr style="text-align: left; border-bottom: 2px solid rgba(27, 59, 43, 0.15);">
                    <th style="padding: 12px 8px; color: #1B3B2B; font-weight: 700;">Nota</th>
                    <th style="padding: 12px 8px; color: #1B3B2B; font-weight: 700;">Nama Pelanggan</th>
                    <th style="padding: 12px 8px; color: #1B3B2B; font-weight: 700;">Alat Camping</th>
                    <th style="padding: 12px 8px; color: #1B3B2B; font-weight: 700;">Tanggal Ambil</th>
                </tr>
                <?php if ($rent_log && is_object($rent_log) && $rent_log->num_rows > 0): ?>
                    <?php while($log = $rent_log->fetch_assoc()): 
                        // Ambil Primary Key transaksi secara fleksibel
                        $id_nota = isset($log['id_sewa']) ? $log['id_sewa'] : (isset($log['id']) ? $log['id'] : 0);
                        
                        // Deteksi Kunci ID Relasi Asing (Foreign Key)
                        $id_pelanggan_terkait = isset($log['id_pelanggan']) ? $log['id_pelanggan'] : 0;
                        $id_alat_terkait = isset($log['id_alat']) ? $log['id_alat'] : 0;
                        $tgl_sewa_cetak = isset($log['tgl_sewa']) ? $log['tgl_sewa'] : '-';

                        // Buat teks default cadangan
                        $txt_pelanggan = "Member (#ID: " . $id_pelanggan_terkait . ")";
                        $txt_alat = "Perlengkapan (#ID: " . $id_alat_terkait . ")";

                        // Tarik nama pelanggan secara terpisah (Anti-Crash)
                        if ($id_pelanggan_terkait > 0) {
                            $query_p = $conn->query("SELECT nama FROM pelanggan WHERE id_pelanggan = $id_pelanggan_terkait");
                            if (!$query_p) {
                                $query_p = $conn->query("SELECT nama FROM pelanggan WHERE id = $id_pelanggan_terkait");
                            }
                            if ($query_p && $query_p->num_rows > 0) {
                                $txt_pelanggan = $query_p->fetch_assoc()['nama'];
                            }
                        }

                        // Tarik nama alat camping secara terpisah (Anti-Crash)
                        if ($id_alat_terkait > 0) {
                            $query_a = $conn->query("SELECT nama_alat FROM alat WHERE id_alat = $id_alat_terkait");
                            if (!$query_a) {
                                $query_a = $conn->query("SELECT nama_alat FROM alat WHERE id = $id_alat_terkait");
                            }
                            if ($query_a && $query_a->num_rows > 0) {
                                $txt_alat = $query_a->fetch_assoc()['nama_alat'];
                            }
                        }
                    ?>
                    <tr style="border-bottom: 1px solid #E5E0D8;">
                        <td style="padding: 10px 5px;">#TR-0<?= $id_nota; ?></td>
                        <td style="padding: 10px 5px;"><?= htmlspecialchars($txt_pelanggan); ?></td>
                        <td style="padding: 10px 5px;"><strong><?= htmlspecialchars($txt_alat); ?></strong></td>
                        <td style="padding: 10px 5px;"><?= $tgl_sewa_cetak; ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #7F8C82; padding: 20px;">Belum ada log transaksi penyewaan baru.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<style>
    /* Mengatasi layout responsive grid pada bagian bawah dashboard */
    @media (max-width: 992px) {
        .responsive-grid {
            grid-template-columns: 1fr !important;
        }
    }
</style>