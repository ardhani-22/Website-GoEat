<?php
include 'koneksi.php'; 
$id = $_GET['id'];

// Ambil data induk
$q_trans = mysqli_query($conn, "SELECT * FROM tb_transaksi WHERE id_transaksi = '$id'");
$data = mysqli_fetch_assoc($q_trans);

if($data) {
?>
    <div class="p-3 border-bottom bg-light">
        <div class="row">
            <div class="col-6">
                <small class="text-muted d-block">Metode Pembayaran</small>
                <span class="badge bg-success"><?= $data['metode_bayar'] ?? 'Cash'; ?></span>
            </div>
            <div class="col-6 text-end">
                <small class="text-muted d-block">Waktu</small>
                <span class="fw-bold"><?= date('H:i', strtotime($data['tanggal_transaksi'])); ?></span>
            </div>
        </div>
    </div>

    <table class="table table-sm table-hover mb-0">
        <thead class="table-light">
            <tr>
                <th class="ps-3 py-2">Menu</th>
                <th class="text-center py-2">Qty</th>
                <th class="text-end pe-3 py-2">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Join ke tb_menu untuk ambil nama
            $q_detail = mysqli_query($conn, "SELECT d.*, m.nama_menu 
                                            FROM tb_transaksi_detail d 
                                            JOIN tb_menu m ON d.id_menu = m.id_menu 
                                            WHERE d.id_transaksi = '$id'");
            while($item = mysqli_fetch_assoc($q_detail)) {
                echo "<tr>
                        <td class='ps-3 py-2'>{$item['nama_menu']}</td>
                        <td class='text-center py-2'>{$item['jumlah']}</td>
                        <td class='text-end pe-3 py-2'>Rp ".number_format($item['subtotal'], 0, ',', '.')."</td>
                      </tr>";
            }
            ?>
        </tbody>
        <tfoot class="table-light">
            <tr class="fw-bold">
                <td colspan="2" class="text-end ps-3 py-2">TOTAL</td>
                <td class="text-end pe-3 py-2 text-primary">Rp <?= number_format($data['total_harga'], 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>
<?php
} else {
    echo "<div class='p-5 text-center'>Data tidak ditemukan.</div>";
}
?>