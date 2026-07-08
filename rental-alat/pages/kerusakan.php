<?php
check_login();

// Handle Simpan Laporan Kerusakan Baru via POST (Anti-Gagal & Fleksibel)
if (isset($_POST['simpan_kerusakan'])) {
    $id_alat = filter_input(INPUT_POST, 'id_alat', FILTER_VALIDATE_INT);
    $isi_teks = isset($_POST['keterangan']) ? htmlspecialchars($_POST['keterangan'], ENT_QUOTES, 'UTF-8') : null;
    $biaya = filter_input(INPUT_POST, 'biaya', FILTER_VALIDATE_INT);

    if ($id_alat && $isi_teks && $biaya !== false) {
        
        // Cek Opsi A: menggunakan kolom 'deskripsi'
        $stmt = $conn->prepare("INSERT INTO kerusakan (id_alat, deskripsi, biaya) VALUES (?, ?, ?)");
        
        if ($stmt === false) {
            // Cek Opsi B: menggunakan nama 'keterangan'
            $stmt = $conn->prepare("INSERT INTO kerusakan (id_alat, keterangan, biaya) VALUES (?, ?, ?)");
        }
        
        if ($stmt === false) {
            // Opsi C: Tanpa menuliskan nama kolom (mengikuti urutan default tabel)
            $stmt = $conn->prepare("INSERT INTO kerusakan VALUES (NULL, ?, ?, ?)");
        }

        if ($stmt !== false) {
            $stmt->bind_param("isi", $id_alat, $isi_teks, $biaya);
            $stmt->execute();
        } else {
            die("Gagal menyimpan data kerusakan. Eror Database: " . $conn->error);
        }
    }
    header("Location: index.php?page=kerusakan");
    exit;
}

// Handle Hapus Log Kerusakan (Mendukung id_kerusakan atau id biasa)
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $conn->prepare("DELETE FROM kerusakan WHERE id_kerusakan = ?");
        if ($stmt === false) {
            $stmt = $conn->prepare("DELETE FROM kerusakan WHERE id = ?");
        }
        
        if ($stmt !== false) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }
    header("Location: index.php?page=kerusakan");
    exit;
}

// Ambil data semua alat untuk list pelaporan di tabel atas
// Kita deteksi apakah primary key tabel alat bernama 'id' atau 'id_alat'
$cek_alat_pk = $conn->query("SHOW COLUMNS FROM alat LIKE 'id'");
$pk_alat = ($cek_alat_pk && $cek_alat_pk->num_rows > 0) ? 'id' : 'id_alat';

$alat_list = $conn->query("SELECT $pk_alat AS id_utama, nama_alat, kategori FROM alat ORDER BY nama_alat ASC");
?>

<div class="card">
    <h3 style="color: #1B3B2B;">Laporkan Kerusakan Perlengkapan</h3>
    <p style="font-size: 13px; color: #7F8C82; margin-bottom: 20px;">
        Pilih alat camping di bawah ini yang mengalami kerusakan pasca-sewa, lalu klik tombol <strong>Laporkan Rusak</strong>.
    </p>
    
    <div class="table-responsive">
        <table>
            <tr>
                <th>ID Alat</th>
                <th>Nama Perlengkapan</th>
                <th>Kategori</th>
                <th style="text-align: center;">Tindakan Kasir</th>
            </tr>
            <?php if ($alat_list && $alat_list->num_rows > 0): ?>
                <?php while($al = $alat_list->fetch_assoc()): ?>
                <tr>
                    <td>#ALT-0<?= $al['id_utama'] ?></td>
                    <td><strong><?= htmlspecialchars($al['nama_alat']) ?></strong></td>
                    <td><span style="background: #E2ECE9; padding: 4px 10px; border-radius: 20px; font-size: 12px; color: #1B3B2B; font-weight: 600;"><?= htmlspecialchars($al['kategori']) ?></span></td>
                    <td style="text-align: center;">
                        <button type="button" class="btn-sm btn-danger" style="background-color: #E07A5F; border-color: #E07A5F; font-size: 12px; cursor: pointer;" 
                                onclick="bukaModalKerusakan(<?= $al['id_utama'] ?>, '<?= htmlspecialchars($al['nama_alat']) ?>')">
                            ⚠️ Laporkan Rusak
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align: center; color: #7F8C82; padding: 20px;">Belum ada data inventaris alat.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<div class="card" style="margin-top: 35px;">
    <h3>Daftar Kerusakan Alat</h3>
    <div class="table-responsive">
        <table>
            <tr>
                <th>ID Log</th>
                <th>Nama Alat</th>
                <th>Kategori</th>
                <th>Deskripsi Kerusakan</th>
                <th>Biaya Restorasi</th>
                <th>Aksi</th>
            </tr>
            <?php 
            // BYPASS QUERY SELECT: Kita tarik murni menggunakan SELECT * tanpa menyebut nama kolom tertentu agar tidak crash
            $kerusakan_list = $conn->query("SELECT * FROM kerusakan ORDER BY 1 DESC");
            
            if ($kerusakan_list && $kerusakan_list->num_rows > 0): 
                while($row = $kerusakan_list->fetch_assoc()): 
                    // Kita ambil datanya menggunakan fungsi array_values agar PHP membacanya berdasarkan POSISI urutan kolom di phpMyAdmin
                    // Kolom 1 (Indeks 0): id_kerusakan
                    // Kolom 2 (Indeks 1): id_alat
                    // Kolom 3 (Indeks 2): keterangan / deskripsi teks
                    // Kolom 4 (Indeks 3): biaya / nominal denda
                    $val = array_values($row);
                    
                    $id_log = isset($val[0]) ? $val[0] : 0;
                    $id_alat_terkait = isset($val[1]) ? $val[1] : 0;
                    $teks_rusak = isset($val[2]) ? $val[2] : '-';
                    $nominal_biaya = isset($val[3]) ? $val[3] : 0;
                    
                    // Tarik info nama alat camping secara mandiri di level PHP
                    $nama_alat = "Alat (#ID: " . $id_alat_terkait . ")";
                    $kategori_alat = "-";
                    
                    if ($id_alat_terkait > 0) {
                        // Kita panggil query yang persis seperti kode awal kamu yang bisa membaca kategori
                        $cari_alat = $conn->query("SELECT nama_alat, kategori FROM alat WHERE id_alat = $id_alat_terkait");
                        
                        // Cadangan jika di database kamu kolom primary key milik tabel alat ternyata bernama 'id'
                        if (!$cari_alat) {
                            $cari_alat = $conn->query("SELECT nama_alat, kategori FROM alat WHERE id = $id_alat_terkait");
                        }
                        
                        if ($cari_alat && $cari_alat->num_rows > 0) {
                            $data_alat = $cari_alat->fetch_assoc();
                            $nama_alat = $data_alat['nama_alat'];
                            $kategori_alat = $data_alat['kategori']; // Langsung mengambil kolom kategori asli yang bisa dibaca sebelumnya
                        }
                    }
            ?>
                <tr>
                    <td>#DMG-0<?= $id_log ?></td>
                    <td><strong><?= htmlspecialchars($nama_alat) ?></strong></td>
                    <td><span style="background: #E2ECE9; padding: 2px 8px; border-radius: 10px; font-size: 13px; color: #1B3B2B; font-weight: 600;"><?= htmlspecialchars($kategori_alat) ?></span></td>
                    <td style="color: #A63A50; font-weight: 500;"><?= htmlspecialchars($teks_rusak) ?></td>
                    <td><strong style="color: #1B3B2B;">Rp <?= number_format($nominal_biaya, 0, ',', '.') ?></strong></td>
                    <td>
                        <a href="index.php?page=kerusakan&action=delete&id=<?= $id_log ?>" class="btn-sm btn-primary" style="background-color: #EAE6DF; color: #2F3E36; font-size: 12px; text-decoration: none; padding: 5px 10px; border-radius: 6px;" onclick="return confirm('Hapus log kerusakan ini?')">Selesai Servis</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align: center; color: #7F8C82; padding: 30px;">Belum ada laporan kerusakan alat masuk.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<div id="modalKerusakan" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: #FFF; padding: 30px; border-radius: 16px; width: 90%; max-width: 450px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h4 style="margin: 0; color: #1B3B2B; font-size: 18px;">🛠️ Detail Kerusakan Barang</h4>
            <span style="font-size: 24px; cursor: pointer; color: #7F8C82;" onclick="tutupModalKerusakan()">&times;</span>
        </div>
        
        <form method="POST" action="" style="display: flex; flex-direction: column; gap: 15px;">
            <input type="hidden" id="modal_id_alat" name="id_alat">
            
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Nama Alat:</label>
                <input type="text" id="modal_nama_alat" readonly style="width: 100%; height: 42px; padding: 0 12px; border-radius: 8px; border: 1px solid #E2ECE9; background: #F4F4F4; box-sizing: border-box; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Detail Deskripsi Kerusakan:</label>
                <input type="text" name="keterangan" placeholder="Contoh: Pasak patah 2 buah / kain sobek" required style="width: 100%; height: 42px; padding: 0 12px; border-radius: 8px; border: 1px solid #E2ECE9; box-sizing: border-box;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Estimasi Biaya Servis / Klaim Denda (Rp):</label>
                <input type="number" name="biaya" placeholder="Contoh: 50000" required style="width: 100%; height: 42px; padding: 0 12px; border-radius: 8px; border: 1px solid #E2ECE9; box-sizing: border-box;">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 10px;">
                <button type="button" onclick="tutupModalKerusakan()" style="flex: 1; height: 42px; border: 1px solid #CCC; background: #FFF; border-radius: 8px; cursor: pointer; font-weight: 600;">Batal</button>
                <button type="submit" name="simpan_kerusakan" class="btn-sm btn-success" style="flex: 1; height: 42px; margin: 0; border-radius: 8px; font-weight: 700; font-size: 14px;">Simpan Laporan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalKerusakan(idAlat, namaAlat) {
    document.getElementById('modal_id_alat').value = idAlat;
    document.getElementById('modal_nama_alat').value = namaAlat;
    document.getElementById('modalKerusakan').style.display = "flex";
}

function tutupModalKerusakan() {
    document.getElementById('modalKerusakan').style.display = "none";
}

window.onclick = function(event) {
    let modal = document.getElementById('modalKerusakan');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>