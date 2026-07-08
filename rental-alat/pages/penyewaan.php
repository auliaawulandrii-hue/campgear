<?php
check_login();

// Inisialisasi keranjang belanja (cart) berbasis session jika belum ada
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// 1. TAMBAH BARANG KE KERANJANG
if (isset($_POST['add_to_cart'])) {
    $id_alat = filter_input(INPUT_POST, 'id_alat', FILTER_VALIDATE_INT);
    $nama_alat = $_POST['nama_alat_hidden'];
    $harga = filter_input(INPUT_POST, 'harga_hidden', FILTER_VALIDATE_INT);

    if ($id_alat) {
        // Jika barang sudah ada di keranjang, tambah qty-nya
        if (isset($_SESSION['cart'][$id_alat])) {
            $_SESSION['cart'][$id_alat]['qty'] += 1;
        } else {
            // Jika belum ada, masukkan data baru
            $_SESSION['cart'][$id_alat] = [
                'nama_alat' => $nama_alat,
                'harga' => $harga,
                'qty' => 1
            ];
        }
    }
    header("Location: index.php?page=penyewaan"); exit;
}

// 2. HAPUS SATU BARANG DARI KERANJANG
if (isset($_GET['action']) && $_GET['action'] == 'remove_cart') {
    $id_hapus = filter_input(INPUT_GET, 'id_item', FILTER_VALIDATE_INT);
    unset($_SESSION['cart'][$id_hapus]);
    header("Location: index.php?page=penyewaan"); exit;
}

// 3. CHECKOUT / SIMPAN SELURUH NOTA KE DATABASE
if (isset($_POST['checkout'])) {
    $id_pelanggan = filter_input(INPUT_POST, 'id_pelanggan', FILTER_VALIDATE_INT);
    $tgl_sewa = $_POST['tgl_sewa'];
    $durasi = filter_input(INPUT_POST, 'durasi', FILTER_VALIDATE_INT);

    if ($id_pelanggan && $durasi > 0 && !empty($_SESSION['cart'])) {
        // Hitung total harga global dari keranjang x durasi hari
        $total_harga_global = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total_harga_global += ($item['harga'] * $item['qty']) * $durasi;
        }

        // Simpan ke tabel master (penyewaan)
        $stmt = $conn->prepare("INSERT INTO penyewaan (id_pelanggan, tgl_sewa, durasi, total_harga) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isii", $id_pelanggan, $tgl_sewa, $durasi, $total_harga_global);
        
        if ($stmt->execute()) {
            $id_penyewaan_baru = $conn->insert_id; // Ambil ID nota yang baru saja terbit

            // Simpan setiap item di keranjang ke tabel detail_penyewaan & potong stok
            foreach ($_SESSION['cart'] as $id_alat => $item) {
                $qty = $item['qty'];
                $stmt_detail = $conn->prepare("INSERT INTO detail_penyewaan (id_penyewaan, id_alat, qty) VALUES (?, ?, ?)");
                $stmt_detail->bind_param("iii", $id_penyewaan_baru, $id_alat, $qty);
                $stmt_detail->execute();

                // Potong stok alat camping di gudang
                $conn->query("UPDATE alat SET stok = stok - $qty WHERE id = $id_alat");
            }

            // Kosongkan keranjang belanja setelah sukses simpan
            $_SESSION['cart'] = [];
        }
    }
    header("Location: index.php?page=penyewaan"); exit;
}

// 4. BATALKAN SEWA GLOBAL (Hapus Nota)
if (isset($_GET['action']) && $_GET['action'] == 'delete_nota') {
    $id_nota = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id_nota) {
        // Kembalikan semua stok alat sebelum datanya dihapus
        $res_detail = $conn->query("SELECT id_alat, qty FROM detail_penyewaan WHERE id_penyewaan = $id_nota");
        while($d = $res_detail->fetch_assoc()) {
            $conn->query("UPDATE alat SET stok = stok + " . $d['qty'] . " WHERE id = " . $d['id_alat']);
        }
        // Hapus nota master (tabel detail otomatis terhapus karena CASCADE)
        $conn->query("DELETE FROM penyewaan WHERE id = $id_nota");
    }
    header("Location: index.php?page=penyewaan"); exit;
}

// Ambil opsi data untuk Modal
$pelanggan_query = $conn->query("SELECT id, nama, telepon FROM pelanggan ORDER BY nama ASC");
$alat_query = $conn->query("SELECT id, nama_alat, kategori, harga_sewa, stok FROM alat WHERE stok > 0 ORDER BY nama_alat ASC");

// Ambil data histori transaksi untuk tabel bawah
$result = $conn->query("SELECT p.*, pl.nama FROM penyewaan p JOIN pelanggan pl ON p.id_pelanggan = pl.id ORDER BY p.id DESC");
?>

<div style="display: grid; grid-template-columns: 1.1fr 1fr; gap: 25px; align-items: start;">
    
    <div>
        <div class="card" style="margin-bottom: 20px;">
            <h3>1. Masukkan Alat ke Keranjang</h3>
            <br>
            <form method="POST" action="" style="display: flex; gap: 10px;">
                <div style="position: relative; flex: 1;">
                    <input type="hidden" id="id_alat" name="id_alat">
                    <input type="hidden" id="nama_alat_hidden" name="nama_alat_hidden">
                    <input type="hidden" id="harga_hidden" name="harga_hidden">
                    <input type="text" id="nama_alat" placeholder="Klik ikon cari untuk memilih alat..." readonly required 
                           style="width: 100%; height: 45px; padding: 0 45px 0 15px; border-radius: 12px; border: 1px solid #E2ECE9; background: #FFF; cursor: pointer;" onclick="openSearchModal('alatModal')">
                    <button type="button" style="position: absolute; right: 5px; top: 5px; height: 35px; width: 35px; border: none; background: #E2ECE9; border-radius: 8px; cursor: pointer;" onclick="openSearchModal('alatModal')">🔍</button>
                </div>
                <button type="submit" name="add_to_cart" class="btn-sm btn-success" style="height: 45px; margin:0; border-radius:12px;">+ Masukkan</button>
            </form>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h3>Isi Keranjang</h3>
            <div class="table-responsive" style="border: none;">
                <table style="width: 100%;">
                    <tr style="background: #F4F4F4;">
                        <th>Nama Alat</th>
                        <th>Harga/Hari</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                    <?php if (!empty($_SESSION['cart'])): ?>
                        <?php foreach ($_SESSION['cart'] as $id_item => $item): ?>
                        <tr style="border-bottom: 1px solid #EEE;">
                            <td><strong><?= htmlspecialchars($item['nama_alat']) ?></strong></td>
                            <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                            <td style="text-align: center;"><span style="background: #E2ECE9; padding: 2px 8px; border-radius: 5px; font-weight: bold;"><?= $item['qty'] ?>x</span></td>
                            <td style="text-align: center;">
                                <a href="index.php?page=penyewaan&action=remove_cart&id_item=<?= $id_item ?>" style="color: #A63A50; text-decoration: none; font-weight: bold;">❌ Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align: center; color: #7F8C82; padding: 20px;">Keranjang belanja masih kosong.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <h3>2. Detail Sewa & Konfirmasi Nota</h3>
        <br>
        <form method="POST" action="" class="form-vertical" style="display: flex; flex-direction: column; gap: 15px;">
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Nama Pelanggan:</label>
                <div style="position: relative; display: flex; align-items: center;">
                    <input type="hidden" id="id_pelanggan" name="id_pelanggan" required>
                    <input type="text" id="nama_pelanggan" placeholder="Klik ikon cari untuk pilih member..." readonly required 
                           style="width: 100%; height: 45px; padding: 0 45px 0 15px; border-radius: 12px; border: 1px solid #E2ECE9; background: #FFF; cursor: pointer;" onclick="openSearchModal('pelangganModal')">
                    <button type="button" style="position: absolute; right: 5px; height: 35px; width: 35px; border: none; background: #E2ECE9; border-radius: 8px; cursor: pointer;" onclick="openSearchModal('pelangganModal')">🔍</button>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Tanggal Pinjam:</label>
                    <input type="date" name="tgl_sewa" required value="<?= date('Y-m-d') ?>" style="height: 45px; border-radius: 12px; border: 1px solid #E2ECE9; padding: 0 10px;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Durasi Sewa (Hari):</label>
                    <input type="number" name="durasi" placeholder="Misal: 3" min="1" required style="height: 45px; border-radius: 12px; border: 1px solid #E2ECE9; padding: 0 10px;">
                </div>
            </div>

            <button type="submit" name="checkout" class="btn-sm btn-success" style="width: 100%; height: 48px; font-size: 15px; font-weight: 700; border-radius: 12px; margin-top: 10px;" <?= empty($_SESSION['cart']) ? 'disabled style="background:#CCC; cursor:not-allowed;"' : '' ?>>
                Terbitkan Nota
            </button>
        </form>
    </div>
</div>

<div class="card" style="margin-top: 30px;">
    <h3>Daftar Histori Sewa</h3>
    <div class="table-responsive">
        <table>
            <tr>
                <th>Nota</th>
                <th>Nama Pelanggan</th>
                <th>Daftar Rincian Alat Camping</th>
                <th>Tgl Pinjam</th>
                <th>Durasi</th>
                <th>Total Harga Global</th>
                <th>Aksi</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#TR-0<?= $row['id'] ?></td>
                    <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                    <td>
                        <ul style="padding-left: 15px; font-size: 13px; margin: 0;">
                        <?php
                            // Sub-query cerdas untuk mengambil daftar rincian banyak barang di nota ini
                            $id_nota = $row['id'];
                            $detail_res = $conn->query("SELECT dp.qty, a.nama_alat FROM detail_penyewaan dp JOIN alat a ON dp.id_alat = a.id WHERE dp.id_penyewaan = $id_nota");
                            while($det = $detail_res->fetch_assoc()) {
                                echo "<li>" . htmlspecialchars($det['nama_alat']) . " <span style='color:#E07A5F; font-weight:bold;'>(" . $det['qty'] . "x)</span></li>";
                            }
                        ?>
                        </ul>
                    </td>
                    <td><?= $row['tgl_sewa'] ?></td>
                    <td><?= $row['durasi'] ?> Hari</td>
                    <td><strong style="color: #1B3B2B;">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></strong></td>
                    <td>
                        <a href="index.php?page=penyewaan&action=delete_nota&id=<?= $row['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Batalkan sewa dan pulangkan seluruh stok barang?')">Batal</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align: center; color: #7F8C82; padding: 20px;">Belum ada riwayat transaksi sewa terdaftar.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<div id="pelangganModal" class="custom-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(20, 32, 25, 0.4); z-index:9999; justify-content:center; align-items:center; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">
    
    <div style="background: rgba(255, 255, 255, 0.96); padding:25px; border-radius:16px; width:90%; max-width:600px; max-height:85vh; overflow-y:auto; position: relative; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25); border: 1px solid rgba(255, 255, 255, 0.8);">
        
        <div style="display:flex; justify-content:space-between; margin-bottom:15px; align-items: center;">
            <h4 style="margin: 0; color: #1B3B2B; font-weight: 700;">🔍 Pilih Data Pelanggan</h4>
            <span style="font-size:28px; cursor:pointer; color: #8E9B90; font-weight: bold; line-height: 1;" onclick="closeSearchModal('pelangganModal')">&times;</span>
        </div>
        
        <input type="text" id="searchPelanggan" placeholder="Ketik nama untuk menyaring..." style="width:100%; padding:11px; margin-bottom:15px; border-radius:8px; border:1px solid #CCC; box-sizing: border-box; font-size: 14px;" onkeyup="filterModalTable('searchPelanggan', 'tablePelanggan')">
        
        <table id="tablePelanggan" style="width:100%; border-collapse: collapse;">
            <tr style="background:#F4F6F4; text-align: left; border-bottom: 2px solid #E5E0D8;">
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700;">Nama</th>
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700;">Telepon</th>
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700; text-align: center;">Aksi</th>
            </tr>
            <?php while($p = $pelanggan_query->fetch_assoc()): ?>
            <tr style="border-bottom:1px solid #E5E0D8;">
                <td style="padding:11px 10px; color: #2F3E36;"><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                <td style="padding:11px 10px; color: #666666;"><?= htmlspecialchars($p['telepon']) ?></td>
                <td style="padding:11px 10px; text-align: center;"><button type="button" class="btn-sm btn-success" style="background: #1B3B2B; color: #FFFFFF; border: none; padding: 6px 12px; border-radius: 4px; font-weight: 600; cursor: pointer;" onclick="selectPelanggan(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nama']) ?>')">Pilih</button></td>
            </tr>
            <?php endwhile; ?>
        </table>

        <div style="margin-top: 20px; text-align: right; border-top: 1px solid #E5E0D8; padding-top: 15px;">
            <button type="button" onclick="closeSearchModal('pelangganModal')" style="background: #723434; color: #FFFFFF; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 13px;">Batal Pilih</button>
        </div>

    </div>
</div>

<div id="alatModal" class="custom-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(20, 32, 25, 0.4); z-index:9999; justify-content:center; align-items:center; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">
    
    <div style="background: rgba(255, 255, 255, 0.96); padding:25px; border-radius:16px; width:90%; max-width:650px; max-height:85vh; overflow-y:auto; position: relative; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25); border: 1px solid rgba(255, 255, 255, 0.8);">
        
        <div style="display:flex; justify-content:space-between; margin-bottom:15px; align-items: center;">
            <h4 style="margin: 0; color: #1B3B2B; font-weight: 700;">🎒 Pilih Data Alat Camping</h4>
            <span style="font-size:28px; cursor:pointer; color: #8E9B90; font-weight: bold; line-height: 1;" onclick="closeSearchModal('alatModal')">&times;</span>
        </div>
        
        <input type="text" id="searchAlat" placeholder="Ketik nama perlengkapan untuk menyaring..." style="width:100%; padding:11px; margin-bottom:15px; border-radius:8px; border:1px solid #CCC; box-sizing: border-box; font-size: 14px;" onkeyup="filterModalTable('searchAlat', 'tableAlat')">
        
        <table id="tableAlat" style="width:100%; border-collapse: collapse;">
            <tr style="background:#F4F6F4; text-align: left; border-bottom: 2px solid #E5E0D8;">
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700;">Nama Alat</th>
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700;">Harga Sewa</th>
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700;">Stok</th>
                <th style="padding:12px 10px; color: #1B3B2B; font-weight: 700; text-align: center;">Aksi</th>
            </tr>
            <?php while($a = $alat_query->fetch_assoc()): ?>
            <tr style="border-bottom:1px solid #E5E0D8;">
                <td style="padding:11px 10px; color: #2F3E36;"><strong><?= htmlspecialchars($a['nama_alat']) ?></strong></td>
                <td style="padding:11px 10px; color: #E07A5F; font-weight: 600;">Rp <?= number_format($a['harga_sewa'], 0, ',', '.') ?></td>
                <td style="padding:11px 10px;"><span style="color:green; font-weight:bold;"><?= $a['stok'] ?> unit</span></td>
                <td style="padding:11px 10px; text-align: center;">
                    <?php if($a['stok'] > 0): ?>
                        <button type="button" class="btn-sm" style="background: #4CAC7C; color: #FFFFFF; border: none; padding: 6px 12px; border-radius: 4px; font-weight: 600; cursor: pointer;" onclick="selectAlat(<?= $a['id'] ?>, '<?= htmlspecialchars($a['nama_alat']) ?>', <?= $a['harga_sewa'] ?>)">Pilih</button>
                    <?php else: ?>
                        <button type="button" class="btn-sm" style="background: #CCCCCC; color: #666666; border: none; padding: 6px 12px; border-radius: 4px; font-weight: 600; cursor: not-allowed;" disabled>Habis</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <div style="margin-top: 20px; text-align: right; border-top: 1px solid #E5E0D8; padding-top: 15px;">
            <button type="button" onclick="closeSearchModal('alatModal')" style="background: #723434; color: #FFFFFF; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 13px;">Batal Pilih</button>
        </div>

    </div>
</div>

<script>
function openSearchModal(id) { document.getElementById(id).style.display = "flex"; }
function closeSearchModal(id) { document.getElementById(id).style.display = "none"; }

function selectPelanggan(id, nama) {
    document.getElementById('id_pelanggan').value = id;
    document.getElementById('nama_pelanggan').value = nama;
    closeSearchModal('pelangganModal');
}
function selectAlat(id, nama, harga) {
    document.getElementById('id_alat').value = id;
    document.getElementById('nama_alat').value = nama;
    document.getElementById('nama_alat_hidden').value = nama;
    document.getElementById('harga_hidden').value = harga;
    closeSearchModal('alatModal');
}

function filterModalTable(inputId, tableId) {
    let filter = document.getElementById(inputId).value.toUpperCase();
    let tr = document.getElementById(tableId).getElementsByTagName("tr");
    for (let i = 1; i < tr.length; i++) {
        tr[i].style.display = (tr[i].textContent || tr[i].innerText).toUpperCase().indexOf(filter) > -1 ? "" : "none";
    }
}
</script>