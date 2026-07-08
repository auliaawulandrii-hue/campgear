<?php
check_login();

// Handle Proses Pengembalian / Input Denda via URL Action (GET) - ANTI EROR & AMAN
if (isset($_GET['action']) && $_GET['action'] == 'proses_kembali') {
    $id_penyewaan = filter_input(INPUT_GET, 'id_sewa', FILTER_VALIDATE_INT);
    $tgl_kembali = date('Y-m-d'); // Otomatis menggunakan tanggal hari ini real-time

    if ($id_penyewaan) {
        // 1. Ambil data tanggal sewa dan durasi untuk menghitung keterlambatan
        $res_sewa = $conn->query("SELECT tgl_sewa, durasi FROM penyewaan WHERE id = $id_penyewaan");
        if ($sewa = $res_sewa->fetch_assoc()) {
            $tgl_sewa = new DateTime($sewa['tgl_sewa']);
            $durasi = $sewa['durasi'];
            
            // Tambahkan durasi ke tanggal sewa untuk mencari batas harus kembali
            $tgl_harus_kembali = clone $tgl_sewa;
            $tgl_harus_kembali->modify('+' . $durasi . ' days');
            $tgl_real_kembali = new DateTime($tgl_kembali);

            $terlambat = 0;
            $denda = 0;

            // Jika tanggal kembali melewati batas waktu sewa
            if ($tgl_real_kembali > $tgl_harus_kembali) {
                $selisih = $tgl_real_kembali->diff($tgl_harus_kembali);
                $terlambat = $selisih->days;
                $denda = $terlambat * 20000; // Tarif denda flat Rp 20.000 / hari
            }

            // 2. Simpan ke tabel pengembalian
            $stmt = $conn->prepare("INSERT INTO pengembalian (id_penyewaan, tgl_kembali, terlambat, denda) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isii", $id_penyewaan, $tgl_kembali, $terlambat, $denda);
            
            if ($stmt->execute()) {
                // 3. Kembalikan semua stok alat yang ada pada nota tersebut ke gudang (+qty)
                $res_detail = $conn->query("SELECT id_alat, qty FROM detail_penyewaan WHERE id_penyewaan = $id_penyewaan");
                while ($d = $res_detail->fetch_assoc()) {
                    $conn->query("UPDATE alat SET stok = stok + " . $d['qty'] . " WHERE id = " . $d['id_alat']);
                }
            }
        }
    }
    header("Location: index.php?page=pengembalian"); exit;
}

// Ambil daftar nota penyewaan yang BELUM pernah dikembalikan untuk keperluan Jendela Modal
$nota_query = $conn->query("SELECT p.id, pl.nama, p.tgl_sewa FROM penyewaan p 
                            JOIN pelanggan pl ON p.id_pelanggan = pl.id 
                            WHERE p.id NOT IN (SELECT id_penyewaan FROM pengembalian)
                            ORDER BY p.id DESC");

// Ambil histori log pengembalian untuk tabel bawah
$result = $conn->query("SELECT pg.*, pl.nama, p.tgl_sewa, p.durasi FROM pengembalian pg
                        JOIN penyewaan p ON pg.id_penyewaan = p.id
                        JOIN pelanggan pl ON p.id_pelanggan = pl.id 
                        ORDER BY pg.id DESC");
?>

<div class="card">
    <h3>Form Pengembalian Alat Camping</h3>
    <br>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; align-items: end;">
        
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Pilih Nomor Nota Masuk:</label>
            <div style="position: relative; display: flex; align-items: center; width: 100%;">
                <input type="text" id="label_nota" placeholder="Pilih Nota Belum Kembali..." readonly required 
                       style="width: 100%; height: 45px; padding: 0 45px 0 15px; border-radius: 12px; border: 1px solid #E2ECE9; background: #FFF; cursor: pointer; box-sizing: border-box; font-size: 14px;" 
                       onclick="openSearchModal('notaModal')">
                <button type="button" 
                        style="position: absolute; right: 5px; height: 35px; width: 35px; border: none; background: #E2ECE9; color: #1B3B2B; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center;" 
                        onclick="openSearchModal('notaModal')">🔍</button>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label style="font-size: 13px; font-weight: 700; color: #1B3B2B;">Tanggal Pengembalian Fisik:</label>
            <input type="text" readonly value="<?= date('d M Y') ?> (Hari Ini)" 
                   style="width: 100%; height: 45px; padding: 0 15px; border-radius: 12px; border: 1px solid #E2ECE9; background: #F4F4F4; box-sizing: border-box; font-size: 14px; color: #555; font-weight: 600;">
        </div>

        <div>
            <button type="button" onclick="eksekusiPengembalian()" class="btn-sm btn-success" 
                    style="width: 100%; height: 45px; font-size: 14px; font-weight: 700; border-radius: 12px; margin: 0; display: flex; align-items: center; justify-content: center; box-sizing: border-box;">
                Proses Pengembalian
            </button>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 25px;">
    <h3>Log Riwayat Alat Selesai Disewa</h3>
    <div class="table-responsive">
        <table>
            <tr>
                <th>Nota</th>
                <th>Nama Pelanggan</th>
                <th>Rincian Alat Kembalian</th>
                <th>Tgl Pinjam</th>
                <th>Tgl Kembali</th>
                <th>Keterlambatan</th>
                <th>Total Denda</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#TR-0<?= $row['id_penyewaan'] ?></td>
                    <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                    <td>
                        <ul style="padding-left: 15px; font-size: 13px; margin: 0; color: #555;">
                        <?php
                            $id_nota = $row['id_penyewaan'];
                            $detail_res = $conn->query("SELECT dp.qty, a.nama_alat FROM detail_penyewaan dp JOIN alat a ON dp.id_alat = a.id WHERE dp.id_penyewaan = $id_nota");
                            while($det = $detail_res->fetch_assoc()) {
                                echo "<li>" . htmlspecialchars($det['nama_alat']) . " (" . $det['qty'] . "x)</li>";
                            }
                        ?>
                        </ul>
                    </td>
                    <td><?= $row['tgl_sewa'] ?></td>
                    <td><?= $row['tgl_kembali'] ?></td>
                    <td>
                        <?php if($row['terlambat'] > 0): ?>
                            <span style="color: #A63A50; font-weight: bold;"><?= $row['terlambat'] ?> Hari</span>
                        <?php else: ?>
                            <span style="color: green; font-weight: 500;">Tepat Waktu</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($row['denda'] > 0): ?>
                            <strong style="color: #A63A50;">Rp <?= number_format($row['denda'], 0, ',', '.') ?></strong>
                        <?php else: ?>
                            <span style="color: green;">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align: center; color: #7F8C82; padding: 20px;">Belum ada log pengembalian barang.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<div id="notaModal" class="custom-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div style="background:#FFF; padding:25px; border-radius:16px; width:90%; max-width:650px; max-height:80vh; overflow-y:auto; box-shadow:0 10px 30px rgba(0,0,0,0.3);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h4 style="margin:0; color:#1B3B2B;">Nota Belum Kembali</h4>
            <span style="font-size:24px; cursor:pointer; color:#7F8C82;" onclick="closeSearchModal('notaModal')">&times;</span>
        </div>
        <input type="text" id="searchNota" placeholder="Ketik nomor nota atau nama member untuk menyaring..." style="width:100%; padding:12px; margin-bottom:15px; border-radius:8px; border:1px solid #CCC; box-sizing: border-box;" onkeyup="filterModalTable()">
        <table id="tableNota" style="width:100%; border-collapse:collapse;">
            <tr style="background:#E2ECE9; text-align:left;">
                <th style="padding:10px;">No. Nota</th>
                <th style="padding:10px;">Nama Pelanggan</th>
                <th style="padding:10px;">Tgl Pinjam</th>
                <th style="padding:10px; text-align:center;">Aksi</th>
            </tr>
            <?php while($n = $nota_query->fetch_assoc()): ?>
            <tr style="border-bottom:1px solid #EEE;">
                <td style="padding:10px;">#TR-0<?= $n['id'] ?></td>
                <td style="padding:10px;"><strong><?= htmlspecialchars($n['nama']) ?></strong></td>
                <td style="padding:10px; color:#666;"><?= $n['tgl_sewa'] ?></td>
                <td style="padding:10px; text-align:center;">
                    <button type="button" class="btn-sm btn-success" style="padding:5px 12px; margin:0;" onclick="selectNota(<?= $n['id'] ?>, '#TR-0<?= $n['id'] ?> - <?= htmlspecialchars($n['nama']) ?>')">Pilih</button>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<script>
let globalIdSewa = null;

function openSearchModal(id) { document.getElementById(id).style.display = "flex"; }
function closeSearchModal(id) { document.getElementById(id).style.display = "none"; }

function selectNota(id, label) {
    globalIdSewa = id; // Amankan ID nota ke variabel global JavaScript
    document.getElementById('label_nota').value = label;
    closeSearchModal('notaModal');
}

function filterModalTable() {
    let filter = document.getElementById("searchNota").value.toUpperCase();
    let tr = document.getElementById("tableNota").getElementsByTagName("tr");
    for (let i = 1; i < tr.length; i++) {
        tr[i].style.display = (tr[i].textContent || tr[i].innerText).toUpperCase().indexOf(filter) > -1 ? "" : "none";
    }
}

function eksekusiPengembalian() {
    if(!globalIdSewa) {
        alert("Pilih nomor nota terlebih dahulu lewat tombol cari (🔍)!");
        return;
    }
    // Langsung tembak URL aman tanpa bentrok form POST
    window.location.href = "index.php?page=pengembalian&action=proses_kembali&id_sewa=" + globalIdSewa;
}
</script>