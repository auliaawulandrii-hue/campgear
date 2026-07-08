<?php
check_login();

// 1. Ambil data sewa dan denda secara aman (jika kosong otomatis 0)
$sewa_raw  = $conn->query("SELECT SUM(total_harga) as total FROM penyewaan")->fetch_assoc()['total'];
$denda_raw = $conn->query("SELECT SUM(denda) as total FROM pengembalian")->fetch_assoc()['total'];

$total_sewa  = $sewa_raw ? (int)$sewa_raw : 0;
$total_denda = $denda_raw ? (int)$denda_raw : 0;

// 2. KUNCI UTAMA: Bypass hitungan biaya kerusakan berdasarkan urutan posisi kolom (Anti-Eror Nama Kolom)
$total_rugi = 0;
$ambil_kerusakan = $conn->query("SELECT * FROM kerusakan");

if ($ambil_kerusakan && $ambil_kerusakan->num_rows > 0) {
    while ($row = $ambil_kerusakan->fetch_assoc()) {
        $val = array_values($row); // Ubah baris database menjadi urutan angka 0, 1, 2, 3
        // Kolom ke-4 (indeks 3) adalah nominal uang/biaya kerusakan
        $biaya_baris = isset($val[3]) ? (int)$val[3] : 0;
        $total_rugi += $biaya_baris; // Jumlahkan terus ke total pengeluaran
    }
}

// 3. Hitung Pendapatan Bersih (Angka Murni vs Angka Murni)
$bersih = ($total_sewa + $total_denda) - $total_rugi;
?>

<style>
    .finance-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }
    .finance-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 28px rgba(20, 35, 50, 0.15) !important;
        filter: brightness(0.97);
    }
</style>

<div class="card" style="background: rgba(240, 242, 240, 0.9); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.4); border-left: 5px solid #1B3B2B; padding: 30px; border-radius: 14px; margin-bottom: 25px;">
    <h2 style="color: #1B3B2B; font-weight: 700; font-size: 22px; margin: 0;">Ringkasan Finansial Laporan Sistem Rental Alat</h2>
    <p style="color: #4F5E55; margin-top: 6px; font-size: 14px; margin-bottom: 0;">Di bawah ini adalah data akumulasi real-time seluruh transaksi operasional aplikasi.</p>
</div>

<div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 25px;">
    
    <div class="card finance-card" style="flex: 1; min-width: 220px; border-left: 4px solid #1B3B2B; background: rgba(232, 245, 233, 0.9); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-radius: 14px; padding: 24px 20px; margin-bottom:0; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h4 style="color: #4F5E55; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Pendapatan Sewa</h4>
        <h2 style="color: #1B3B2B; margin-top: 10px; font-size: 28px; font-weight: 800; margin-bottom: 0;">Rp <?= number_format($total_sewa, 0, ',', '.') ?></h2>
    </div>
    
    <div class="card finance-card" style="flex: 1; min-width: 220px; border-left: 4px solid #E07A5F; background: rgba(253, 246, 244, 0.9); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-radius: 14px; padding: 24px 20px; margin-bottom:0; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h4 style="color: #7F8C82; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Pendapatan Denda</h4>
        <h2 style="color: #E07A5F; margin-top: 10px; font-size: 28px; font-weight: 800; margin-bottom: 0;">Rp <?= number_format($total_denda, 0, ',', '.') ?></h2>
    </div>
    
    <div class="card finance-card" style="flex: 1; min-width: 220px; border-left: 4px solid #723434; background: rgba(253, 242, 242, 0.9); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-radius: 14px; padding: 24px 20px; margin-bottom:0; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h4 style="color: #7A686C; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">Biaya Operasional Servis</h4>
        <h2 style="color: #723434; margin-top: 10px; font-size: 28px; font-weight: 800; margin-bottom: 0;">Rp <?= number_format($total_rugi, 0, ',', '.') ?></h2>
    </div>
    
</div>

<div class="card finance-card" style="background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); text-align: center; border: 1px solid rgba(255, 255, 255, 0.6); border-radius: 16px; padding: 35px; box-shadow: 0 8px 24px rgba(0,0,0,0.08);">
    <h3 style="color: #4F5E55; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin: 0;">ESTIMASI SALDO / PENDAPATAN BERSIH TOTAL</h3>
    <h1 style="font-size: 40px; color: #1B3B2B; margin-top: 12px; font-weight: 800; margin-bottom: 0; line-height: 1;">Rp <?= number_format($bersih, 0, ',', '.') ?></h1>
</div>