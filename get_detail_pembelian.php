<?php
include "koneksi.php"; // Sesuaikan nama file koneksi Anda

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Ambil data utama
    $pembelian = mysqli_query($conn, "SELECT * FROM tb_pembelian WHERE id_pembelian = '$id'");
    $data = mysqli_fetch_assoc($pembelian);
    
    // Ambil data detail
    $details = mysqli_query($conn, "SELECT * FROM tb_pembelian_detail WHERE id_pembelian = '$id'");
    
    if($data) {
        echo '<div class="mb-3">
                <p class="mb-1"><strong>Tanggal:</strong> '.date('d F Y', strtotime($data['tanggal_beli'])).'</p>
                <p class="mb-0"><strong>ID Transaksi:</strong> #'.$id.'</p>
              </div>';
        echo '<table class="table table-sm table-bordered">
                <thead class="table-dark small">
                    <tr>
                        <th>Bahan</th>
                        <th class="text-center">Qty</th>
                        <th>Satuan</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="small">';
        
        while($row = mysqli_fetch_assoc($details)) {
            echo '<tr>
                    <td>'.$row['nama_bahan'].'</td>
                    <td class="text-center">'.number_format($row['jumlah_beli'], 2).'</td>
                    <td>'.$row['satuan'].'</td>
                    <td class="text-end">Rp '.number_format($row['subtotal'], 0, ',', '.').'</td>
                  </tr>';
        }
        
        echo '</tbody>
                <tfoot>
                    <tr class="fw-bold bg-light">
                        <td colspan="3" class="text-end">GRAND TOTAL</td>
                        <td class="text-end text-primary">Rp '.number_format($data['total_bayar'], 0, ',', '.').'</td>
                    </tr>
                </tfoot>
              </table>';
    }
}
?>