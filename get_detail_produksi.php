<?php
include 'koneksi.php'; // Pastikan path koneksi benar

if(isset($_POST['id'])) {
    $id = $_POST['id'];
    $query = mysqli_query($conn, "SELECT * FROM tb_produksi_detail WHERE id_produksi = '$id'");
    
    if(mysqli_num_rows($query) > 0) {
        while($row = mysqli_fetch_assoc($query)) {
            echo "<tr>
                    <td>{$row['nama_bahan_baku']}</td>
                    <td class='text-end fw-bold'>{$row['jumlah_digunakan']} {$row['satuan']}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='2' class='text-center text-muted'>Tidak ada detail bahan.</td></tr>";
    }
}
?>