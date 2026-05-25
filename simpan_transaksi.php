<?php
header('Content-Type: application/json');
include 'koneksi.php';
session_start();

//Cek Sesi Keamanan
if (!isset($_SESSION['id_user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi habis. Silakan login kembali.']);
    exit;
}

//Ambil data JSON dari Frontend
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items'])) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal memproses: Keranjang belanja kosong.']);
    exit;
}

//---LOGIKA INVOICE (Sinkron dengan Form) ---
$tanggal_sekarang = date('my'); 
$prefix = "INV" . $tanggal_sekarang; // Hasil: INV0426 (7 karakter)

$query_invoice = mysqli_query($conn, "SELECT kode_invoice FROM tb_transaksi 
                                      WHERE kode_invoice LIKE '$prefix%' 
                                      ORDER BY kode_invoice DESC LIMIT 1");

$data_invoice = mysqli_fetch_assoc($query_invoice);

if ($data_invoice) {
    $last_invoice = $data_invoice['kode_invoice'];
    //Ambil angka setelah karakter ke-7 (Index 7)
    $last_number = (int)substr($last_invoice, 7); 
    $new_number = $last_number + 1;
} else {
    $new_number = 1;
}

//Gunakan str_pad 3 digit agar menjadi INV0426001
$kode_invoice = $prefix . str_pad($new_number, 3, "0", STR_PAD_LEFT);
//---------------------------------------------------------------------

//Inisialisasi Variabel
$total_harga  = (float) $data['total_harga'];
$bayar        = (float) $data['bayar'];
$kembali      = (float) $data['kembali'];
$id_user      = $_SESSION['id_user'];
$metode_bayar = $data['metode_pembayaran'] ?? 'Cash'; 

//Mulai Transaksi Database
$conn->begin_transaction();

try {
    //Simpan ke Header Transaksi (tb_transaksi)
    $query_transaksi = "INSERT INTO tb_transaksi (kode_invoice, total_harga, bayar, kembali, id_user, metode_bayar, tanggal_transaksi) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query_transaksi);
    $stmt->bind_param("sdddis", $kode_invoice, $total_harga, $bayar, $kembali, $id_user, $metode_bayar);
    
    if (!$stmt->execute()) {
        throw new Exception("Sistem gagal menyimpan data transaksi utama.");
    }

    $id_transaksi = $conn->insert_id;

    //Siapkan Statement untuk Detail dan Pengurangan Stok
    $query_detail = "INSERT INTO tb_transaksi_detail (id_transaksi, id_menu, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)";
    $stmt_detail = $conn->prepare($query_detail);

    $query_update_stok = "UPDATE tb_menu SET stok_menu = stok_menu - ? WHERE id_menu = ?"; 
    $stmt_stok = $conn->prepare($query_update_stok);

    foreach ($data['items'] as $item) {
        $id_menu      = (int) $item['id'];
        $jumlah       = (float) $item['qty'];
        $harga_satuan = (float) $item['price'];
        $subtotal     = $jumlah * $harga_satuan;

        //Validasi Stok (Lock Row untuk menghindari race condition)
        $cek_stok = $conn->prepare("SELECT nama_menu, stok_menu FROM tb_menu WHERE id_menu = ? FOR UPDATE");
        $cek_stok->bind_param("i", $id_menu);
        $cek_stok->execute();
        $res_stok = $cek_stok->get_result()->fetch_assoc();

        if ($res_stok['stok_menu'] < $jumlah) {
            throw new Exception("Stok untuk '" . $res_stok['nama_menu'] . "' tidak cukup.");
        }

        //Simpan Detail
        $stmt_detail->bind_param("iiidd", $id_transaksi, $id_menu, $jumlah, $harga_satuan, $subtotal);
        $stmt_detail->execute();

        //Kurangi Stok
        $stmt_stok->bind_param("di", $jumlah, $id_menu);
        $stmt_stok->execute();
    }

    $conn->commit();
    
    echo json_encode([
        'status' => 'success', 
        'message' => 'Transaksi ' . $kode_invoice . ' Berhasil!',
        'invoice' => $kode_invoice 
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($stmt_detail)) $stmt_detail->close();
    if (isset($stmt_stok)) $stmt_stok->close();
    $conn->close();
}