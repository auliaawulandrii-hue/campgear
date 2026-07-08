<?php
check_login();

$error_msg = ""; // Variabel penampung pesan error

if (isset($_POST['save'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $nama = filter_input(INPUT_POST, 'nama', FILTER_SANITIZE_SPECIAL_CHARS);
    $telepon = filter_input(INPUT_POST, 'telepon', FILTER_SANITIZE_SPECIAL_CHARS);
    $alamat = filter_input(INPUT_POST, 'alamat', FILTER_SANITIZE_SPECIAL_CHARS);

    if ($nama && $telepon && $alamat) {
        // Hilangkan spasi atau karakter strip (-) yang tidak sengaja terinput pembaca agar lebih fleksibel
        $telepon_bersih = str_replace([' ', '-', '+'], '', $telepon);

        // KUNCI ERROR HANDLING: Validasi apakah nomor telepon hanya berisi angka
        if (!ctype_digit($telepon_bersih)) {
            $error_msg = "⚠️ Gagal Menyimpan! Nomor telepon harus berupa angka murni tanpa huruf atau simbol.";
        } else {
            if ($id) {
                $stmt = $conn->prepare("UPDATE pelanggan SET nama=?, telepon=?, alamat=? WHERE id=?");
                $stmt->bind_param("sssi", $nama, $telepon, $alamat, $id);
            } else {
                $stmt = $conn->prepare("INSERT INTO pelanggan (nama, telepon, alamat) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $nama, $telepon, $alamat);
            }
            $stmt->execute();
            header("Location: index.php?page=pelanggan"); 
            exit;
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) { $conn->query("DELETE FROM pelanggan WHERE id=$id"); }
    header("Location: index.php?page=pelanggan"); exit;
}

$edit_data = ['id'=>'', 'nama'=>'', 'telepon'=>'', 'alamat'=>''];
if (isset($_GET['action']) && $_GET['action'] == 'edit') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) { $edit_data = $conn->query("SELECT * FROM pelanggan WHERE id=$id")->fetch_assoc(); }
}

$result = $conn->query("SELECT * FROM pelanggan ORDER BY id DESC");
?>

<div class="card" style="background: rgba(240, 242, 240, 0.92) !important; backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.5); border-radius: 14px; padding: 25px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);">
    <h3 style="color: #1B3B2B !important; margin-bottom: 15px; font-weight: 700;">Input data pelanggan</h3>
    
    <?php if (!empty($error_msg)): ?>
        <div style="background-color: #F8D7DA; color: #721C24; padding: 12px 15px; border-radius: 8px; border: 1px solid #F5C6CB; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            <?= $error_msg; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
        
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <input type="text" name="nama" placeholder="Nama Lengkap" value="<?= htmlspecialchars($edit_data['nama']) ?>" required style="padding: 10px; border-radius: 6px; border: 1px solid #CCC;">
            
            <input type="tel" name="telepon" placeholder="Nomor Telepon (Contoh: 0812345678)" 
                   pattern="[0-9]+" 
                   oninvalid="this.setCustomValidity('Nomor telepon hanya boleh diisi oleh angka!')" 
                   oninput="this.setCustomValidity('')"
                   value="<?= htmlspecialchars($edit_data['telepon']) ?>" required 
                   style="padding: 10px; border-radius: 6px; border: 1px solid #CCC;">
            
            <input type="text" name="alamat" placeholder="Alamat Domisili" value="<?= htmlspecialchars($edit_data['alamat']) ?>" required style="padding: 10px; border-radius: 6px; border: 1px solid #CCC;">
            
            <button type="submit" name="save" class="btn-sm btn-success" style="padding: 10px; font-weight: bold; cursor: pointer;">Simpan Data Pelanggan</button>
        </div>
    </form>
</div>

<div class="card" style="margin-top: 25px; background: rgba(72, 77, 91, 0.15) !important; backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);">
    <h3 style="color: #e9ecea !important; margin-bottom: 15px; font-weight: 700;">Daftar Pelanggan</h3>
    <div class="table-responsive" style="margin-top: 15px; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
        <table style="width: 100%; border-collapse: collapse; background: #ffffff41 !important; color: #333333 !important;">
            <tr><th>ID</th><th>Nama</th><th>Telepon</th><th>Alamat</th><th>Aksi</th></tr>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#PLG-0<?= $row['id'] ?></td>
                    <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                    <td><?= htmlspecialchars($row['telepon']) ?></td>
                    <td><?= htmlspecialchars($row['alamat']) ?></td>
                    <td>
                        <a href="index.php?page=pelanggan&action=edit&id=<?= $row['id'] ?>" class="btn-sm btn-primary" style="text-decoration: none; padding: 4px 8px; border-radius: 4px;">Edit</a>
                        <a href="index.php?page=pelanggan&action=delete&id=<?= $row['id'] ?>" class="btn-sm btn-danger" style="text-decoration: none; padding: 4px 8px; border-radius: 4px;" onclick="return confirm('Hapus data pelanggan?')">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align: center; color: #7F8C82; padding: 15px;">Belum ada data pelanggan terdaftar.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>