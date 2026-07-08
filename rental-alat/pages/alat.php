<?php
check_login();

// Handle Create / Update dengan Upload Gambar Asli
if (isset($_POST['save'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $nama_alat = filter_input(INPUT_POST, 'nama_alat', FILTER_SANITIZE_SPECIAL_CHARS);
    $kategori = filter_input(INPUT_POST, 'kategori', FILTER_SANITIZE_SPECIAL_CHARS);
    $harga_sewa = filter_input(INPUT_POST, 'harga_sewa', FILTER_VALIDATE_INT);
    $stok = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);
    
    // Ambil nama file gambar lama untuk cadangan jika edit tanpa ganti foto
    $gambar_nama = $_POST['gambar_lama'] ?? null;

    // Logika Validasi & Pemindahan File Unggahan
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
        $file_name = $_FILES['gambar']['name'];
        $file_tmp = $_FILES['gambar']['tmp_name'];
        
        $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];
        $ekstensi_file = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($ekstensi_file, $ekstensi_valid)) {
            // Enkripsi nama file menggunakan timestamp agar tidak bentrok di folder uploads
            $gambar_nama = time() . '_' . uniqid() . '.' . $ekstensi_file;
            $target_dir = 'uploads/' . $gambar_nama;
            
            if (move_uploaded_file($file_tmp, $target_dir)) {
                // Jika sedang update data dan ada foto lama, hapus berkas lama dari server
                if ($id && !empty($_POST['gambar_lama']) && file_exists('uploads/' . $_POST['gambar_lama'])) {
                    unlink('uploads/' . $_POST['gambar_lama']);
                }
            }
        }
    }

    if ($nama_alat && $kategori && $harga_sewa !== false && $stok !== false) {
        if ($id) {
            $stmt = $conn->prepare("UPDATE alat SET nama_alat=?, kategori=?, harga_sewa=?, stok=?, gambar=? WHERE id=?");
            $stmt->bind_param("ssiisi", $nama_alat, $kategori, $harga_sewa, $stok, $gambar_nama, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO alat (nama_alat, kategori, harga_sewa, stok, gambar) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiis", $nama_alat, $kategori, $harga_sewa, $stok, $gambar_nama);
        }
        $stmt->execute();
    }
    header("Location: index.php?page=alat");
    exit;
}

// Handle Delete beserta Pembersihan Berkas Gambar di Folder
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $res_img = $conn->query("SELECT gambar FROM alat WHERE id=$id");
        if ($img_data = $res_img->fetch_assoc()) {
            if (!empty($img_data['gambar']) && file_exists('uploads/' . $img_data['gambar'])) {
                unlink('uploads/' . $img_data['gambar']);
            }
        }
        
        $stmt = $conn->prepare("DELETE FROM alat WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: index.php?page=alat");
    exit;
}

// Ambil data untuk mode edit
$edit_data = ['id'=>'', 'nama_alat'=>'', 'kategori'=>'', 'harga_sewa'=>'', 'stok'=>'', 'gambar'=>''];
if (isset($_GET['action']) && $_GET['action'] == 'edit') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $res = $conn->query("SELECT * FROM alat WHERE id=$id");
    if ($res->num_rows > 0) $edit_data = $res->fetch_assoc();
}

$result = $conn->query("SELECT * FROM alat ORDER BY id DESC");
?>

<!-- FORM KELOLA INVENTARIS ALAT -->
<div class="card" style="background: rgba(240, 242, 240, 0.92) !important; backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.5); border-radius: 14px; padding: 25px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);">
    <h3>Kelola Alat</h3>
    <!-- ATRIBUT enctype="multipart/form-data" WAJIB ADA AGAR FILE GAMBAR BISA DIUPLOAD -->
    <form method="POST" action="" class="form-inline" enctype="multipart/form-data" style="gap: 15px;">
        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
        <input type="hidden" name="gambar_lama" value="<?= $edit_data['gambar'] ?>">
        
        <input type="text" name="nama_alat" placeholder="Nama Alat (Contoh: Tenda Eiger 4P)" value="<?= htmlspecialchars($edit_data['nama_alat']) ?>" required>
        <input type="text" name="kategori" placeholder="Kategori (Contoh: Tenda / Carrier)" value="<?= htmlspecialchars($edit_data['kategori']) ?>" required>
        <input type="number" name="harga_sewa" placeholder="Harga Sewa / Hari" value="<?= $edit_data['harga_sewa'] ?>" required>
        <input type="number" name="stok" placeholder="Jumlah Stok" value="<?= $edit_data['stok'] ?>" required>
        
        <div style="position: relative; display: inline-block;">
            <label for="file-upload" class="btn-sm btn-primary" style="display: inline-flex; align-items: center; gap: 8px; margin: 0; height: 45px; padding: 0 20px; border: 2px dashed #1B3B2B; background: #FFF; color: #1B3B2B; cursor: pointer; border-radius: 12px; font-weight: 600; font-size: 14px; box-sizing: border-box;">
                <span id="file-chosen">Pilih Foto Alat</span>
            </label>
            <input type="file" id="file-upload" name="gambar" accept="image/*" <?= empty($edit_data['id']) ? 'required' : '' ?> style="display: none;" onchange="document.getElementById('file-chosen').textContent = this.files[0].name">
        </div>
        
        <button type="submit" name="save" class="btn-sm btn-success">Simpan Item</button>
    </form>
</div>

<!-- TAMPILAN GRID KATALOG ETALASE -->
<div class="card" style="background: rgba(255, 255, 255, 0.15) !important; backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);">
    <h3 style="color: #FFFFFF !important; margin-bottom: 20px; font-weight: 700;">Katalog Inventaris Alat</h3>
    
    <div class="catalog-grid">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <div class="catalog-item">
                <div class="catalog-img-container">
                    <!-- Jika file gambar fisik ada di folder uploads, tampilkan. Jika tidak, pasang kotak abu-abu -->
                    <?php if(!empty($row['gambar']) && file_exists('uploads/' . $row['gambar'])): ?>
                        <img src="uploads/<?= $row['gambar'] ?>" alt="Alat">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; background: #EAE6DF; display: flex; align-items: center; justify-content: center; font-size: 13px; color: #7F8C82; font-weight: bold;">Foto Belum Diupload</div>
                    <?php endif; ?>
                    
                    <!-- Badge Info Kuota Stok -->
                    <?php if($row['stok'] > 0): ?>
                        <span class="stock-badge stock-ready">Tersedia: <?= $row['stok'] ?> Unit</span>
                    <?php else: ?>
                        <span class="stock-badge stock-empty">Habis Disewa</span>
                    <?php endif; ?>
                </div>
                
                <div class="catalog-body">
                    <span class="catalog-category"><?= htmlspecialchars($row['kategori']) ?></span>
                    <h4 class="catalog-title"><?= htmlspecialchars($row['nama_alat']) ?></h4>
                    
                    <p class="catalog-price">
                        <span style="font-size: 11px; color: #7F8C82; display: block; font-weight: 500;">Tarif Sewa:</span>
                        Rp <?= number_format($row['harga_sewa'], 0, ',', '.') ?> <span style="font-size: 12px; color: #7F8C82; font-weight: 500;">/ hari</span>
                    </p>
                    
                    <div class="catalog-actions">
                        <a href="index.php?page=alat&action=edit&id=<?= $row['id'] ?>" class="btn-sm btn-primary">Edit</a>
                        <a href="index.php?page=alat&action=delete&id=<?= $row['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Hapus alat ini dari katalog?')">Hapus</a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card" style="grid-column: 1 / -1; text-align: center; color: #e2e2e2; padding: 40px;">
                Katalog kosong. Silakan isi form di atas dan upload foto perlengkapan camping milikmu!
            </div>
        <?php endif; ?>
    </div>
</div>