<?php
include 'koneksi.php';
session_start();

//Pastikan user sudah login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

//Definisikan variabel ini jika error "Undefined variable"
$role_logged = $_SESSION['role'];

$status = isset($_GET['status']) ? $_GET['status'] : "";

//PROSES TAMBAH BAHAN BAKU BARU (Tetap Sama)//
if (isset($_POST['tambah_bahan_baru'])) {
    $nama_bahan   = mysqli_real_escape_string($conn, $_POST['nama_bahan']);
    $stok_awal    = (float)$_POST['stok_awal'];
    $satuan_bahan = mysqli_real_escape_string($conn, $_POST['satuan_bahan']);

    $cek = mysqli_query($conn, "SELECT * FROM tb_bahan WHERE nama_bahan = '$nama_bahan'");
    if (mysqli_num_rows($cek) > 0) {
        header("Location: inventori.php?status=error_duplikat");
    } else {
        $sql = "INSERT INTO tb_bahan (nama_bahan, bahan_masuk, bahan_pakai, stok_bahan, satuan_bahan) 
                VALUES ('$nama_bahan', '$stok_awal', 0, '$stok_awal', '$satuan_bahan')";
        if (mysqli_query($conn, $sql)) { 
            header("Location: inventori.php?status=success_bahan");
        } else {
            header("Location: inventori.php?status=error_db");
        }
    }
    exit();
}

//PROSES HAPUS BAHAN BAKU//
if (isset($_GET['hapus_bahan'])) {
    // Mengamankan ID dari serangan SQL Injection
    $id = mysqli_real_escape_string($conn, $_GET['hapus_bahan']);

    // Opsional: Cek apakah bahan ini sedang digunakan di tabel lain (misal: tb_pembelian_detail)
    // Jika ada relasi database (Foreign Key), penghapusan akan gagal secara otomatis jika data masih terikat.
    
    $query_hapus = "DELETE FROM tb_bahan WHERE id_bahan = '$id'";

    if (mysqli_query($conn, $query_hapus)) {
        // Redirect kembali dengan status sukses
        header("Location: inventori.php?status=success_hapus");
    } else {
        // Redirect kembali dengan status error jika gagal (misal karena relasi database)
        header("Location: inventori.php?status=error_relasi");
    }
    exit();
}

//PROSES SIMPAN PEMBELIAN (TANPA HARGA SATUAN)//
if (isset($_POST['simpan_pembelian'])) {
    $tgl          = $_POST['tanggal_beli'];
    $bahan_array  = $_POST['nama_bahan_beli'];
    $qty_array    = $_POST['jumlah_beli'];
    $sub_array    = $_POST['subtotal_beli'];
    $sat_array    = $_POST['satuan'];
    $grand_total  = str_replace(['Rp', '.', ' '], '', $_POST['total_bayar_hidden']); 

    $foto_name = $_FILES['bukti_foto']['name'];
    $tmp_name  = $_FILES['bukti_foto']['tmp_name'];
    $nama_baru = time() . "_" . uniqid() . "." . pathinfo($foto_name, PATHINFO_EXTENSION);
    
    if (move_uploaded_file($tmp_name, "uploads/nota/" . $nama_baru)) {
        $sql_h = "INSERT INTO tb_pembelian (tanggal_beli, total_bayar, bukti_foto) VALUES ('$tgl', '$grand_total', '$nama_baru')";
        
        if (mysqli_query($conn, $sql_h)) {
            $id_header = mysqli_insert_id($conn);

            for ($i = 0; $i < count($bahan_array); $i++) {
                $nama = mysqli_real_escape_string($conn, $bahan_array[$i]);
                $qty  = (float)$qty_array[$i];
                $sub  = (float)$sub_array[$i];
                $sat  = mysqli_real_escape_string($conn, $sat_array[$i]);

                mysqli_query($conn, "INSERT INTO tb_pembelian_detail (id_pembelian, nama_bahan, jumlah_beli, subtotal, satuan) 
                                     VALUES ('$id_header', '$nama', '$qty', '$sub', '$sat')");

                mysqli_query($conn, "UPDATE tb_bahan SET bahan_masuk = bahan_masuk + $qty, stok_bahan = stok_bahan + $qty WHERE nama_bahan = '$nama'");
            }
            header("Location: inventori.php?status=success_beli");
        }
    }
    exit();
}

//PROSES HAPUS (SOFT DELETE) PEMBELIAN//
if (isset($_GET['hapus_beli'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus_beli']);
    
    // 1. Ambil detail untuk mengembalikan stok (sama seperti kode lama Anda)
    $q_detail = mysqli_query($conn, "SELECT * FROM tb_pembelian_detail WHERE id_pembelian = '$id'");
    while ($d = mysqli_fetch_assoc($q_detail)) {
        $n = $d['nama_bahan']; 
        $j = $d['jumlah_beli'];
        // Mengurangi stok karena pembelian dibatalkan
        mysqli_query($conn, "UPDATE tb_bahan SET bahan_masuk = bahan_masuk - $j, stok_bahan = stok_bahan - $j WHERE nama_bahan = '$n'");
    }

    // 2. JANGAN DELETE, tapi UPDATE status menjadi 'Dibatalkan'
    mysqli_query($conn, "UPDATE tb_pembelian SET status_pembelian = 'Dibatalkan' WHERE id_pembelian = '$id'");
    
    header("Location: inventori.php?status=success_hapus");
    exit();
}

// if (isset($_GET['hapus_beli'])) {
//     $id = mysqli_real_escape_string($conn, $_GET['hapus_beli']);
//     $q_detail = mysqli_query($conn, "SELECT * FROM tb_pembelian_detail WHERE id_pembelian = '$id'");
//     while ($d = mysqli_fetch_assoc($q_detail)) {
//         $n = $d['nama_bahan']; $j = $d['jumlah_beli'];
//         mysqli_query($conn, "UPDATE tb_bahan SET bahan_masuk = bahan_masuk - $j, stok_bahan = stok_bahan - $j WHERE nama_bahan = '$n'");
//     }
//     $q_foto = mysqli_query($conn, "SELECT bukti_foto FROM tb_pembelian WHERE id_pembelian = '$id'");
//     $f = mysqli_fetch_assoc($q_foto);
//     if ($f['bukti_foto'] && file_exists("uploads/nota/" . $f['bukti_foto'])) unlink("uploads/nota/" . $f['bukti_foto']);
    
//     mysqli_query($conn, "DELETE FROM tb_pembelian WHERE id_pembelian = '$id'");
//     header("Location: inventori.php?status=success_hapus");
//     exit();
// }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventori - GoEat System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --goeat-blue: #0000FF; --goeat-dark: #2c3e50; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; font-size: 20px; color: var(--goeat-dark); }
        /* .navbar { background-color: var(--goeat-dark) !important; box-shadow: 0 2px 10px rgba(0,0,0,0.1); } */
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .nav-tabs { border-bottom: 2px solid #dee2e6; }
        .nav-tabs .nav-link { color: #95a5a6; border: none; padding: 15px 25px; font-weight: 600; transition: 0.3s; }
        .nav-tabs .nav-link.active { color: var(--goeat-blue); border-bottom: 3px solid var(--goeat-blue); background: none; }
        /* .btn-success { background-color: #27ae60; border: none; }
        .btn-success:hover { background-color: #219150; } */
        /* .badge-reorder { background-color: #ff7675; color: white; } */
        .bg-danger {background-color: #ff0000;}
        .table thead th { background-color: #f1f3f5; font-family: 'Segoe UI', sans-serif; font-size: 18px;}
        .table tbody tr { font-family: 'Segoe UI', sans-serif; font-size: 18px;}
        #container-bahan .row-bahan:first-child .btn-remove {display: none !important;} /* CSS untuk menyisakan 1 baris (tombol hapus baris pertama hilang) */
        @media (max-width: 768px) {.row-bahan {border-bottom: 1px solid #ddd;padding-bottom: 15px;}} /* Penyesuaian tampilan mobile agar input tidak terlalu rapat */
    </style>
</head>
<body>
<!-- Pemanggilan Navbar sesuai dengan Hak Akses -->
<?php include 'navbar.php'; ?>

    <div class="container-fluid mt-2">
            <h2 class="fw-bold mb-2"><i class="bi bi-box-seam me-2 text-primary"></i>INVENTORI</h2>  
            
        <ul class="nav nav-tabs mb-2" id="invTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="stok-tab-btn" data-bs-toggle="tab" data-bs-target="#stok-tab" type="button">
                    <i class="bi bi-stack me-2"></i>BAHAN BAKU
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="beli-tab-btn" data-bs-toggle="tab" data-bs-target="#beli-tab" type="button">
                    <i class="bi bi-clock-history me-2"></i>RIWAYAT PEMBELIAN
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="stok-tab">
                <div class="card p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                        <div class="d-flex align-items-center">
                            <h5 class="fw-bold m-0 text-uppercase">BAHAN BAKU</h5>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="input-group rounded-pill overflow-hidden border" style="width: 250px;">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control border-start-0" id="searchGlobal" placeholder="Pencarian nama bahan...">
                            </div>

                            <button class="btn btn-primary px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalBahan">
                                <i class="bi bi-plus-circle me-1"></i>Bahan Baku
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead>
                                <tr>
                                    <th>NAMA BAHAN</th>
                                    <th>TOTAL MASUK</th>
                                    <th>PEMAKAIAN</th>
                                    <th>STOK</th>
                                    <th>SATUAN</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="tabelBahanBody">
                                <?php
                                //Query ke tb_bahan sesuai database 
                                $q_stok = mysqli_query($conn, "SELECT * FROM tb_bahan ORDER BY nama_bahan ASC");
                                
                                if(mysqli_num_rows($q_stok) == 0) {
                                    echo "<tr><td colspan='7' class='text-center py-5 text-muted'>Belum ada data bahan baku.</td></tr>";
                                }

                                while($row = mysqli_fetch_assoc($q_stok)): 
                                    // Penyesuaian variabel dengan nama kolom di image_51a95e.png
                                    $id_bahan   = $row['id_bahan'];
                                    $nama_bahan = $row['nama_bahan'];
                                    $masuk      = $row['bahan_masuk'];
                                    $pakai      = $row['bahan_pakai'];
                                    $stok       = $row['stok_bahan'];
                                    $satuan     = $row['satuan_bahan'];

                                    // Logika Status berdasarkan stok
                                    if ($stok <= 0) {
                                        $status_badge = '<span class="badge bg-danger">Habis</span>';
                                    } elseif ($stok <= 5) {
                                        $status_badge = '<span class="badge bg-warning text-dark">Hampir Habis</span>';
                                    } else {
                                        $status_badge = '<span class="badge bg-success">Tersedia</span>';
                                    }
                                ?>
                                <tr>
                                    <td class="fw-bold small text-uppercase"><?= htmlspecialchars($nama_bahan); ?></td>
                                    <td><?= number_format($masuk, 2); ?></td>
                                    <td><?= number_format($pakai, 2); ?></td>
                                    <td class="fw-bold text-primary"><?= number_format($stok, 2); ?></td>
                                    <td class="small text-uppercase"><?= $satuan; ?></td>
                                    <td class="text-center"><?= $status_badge; ?></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <button onclick="confirmDelete('bahan', <?= $id_bahan; ?>)" class="btn btn-sm text-danger border-0 bg-transparent">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="beli-tab">
                <div class="card p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                        <h5 class="fw-bold m-0 text-uppercase">Riwayat Pembelian</h5>
                        
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="input-group rounded-pill overflow-hidden border" style="width: auto;">
                                <span class="input-group-text bg-white">Dari</span>
                                <input type="date" class="form-control" id="beliTglAwal">
                                <span class="input-group-text bg-white">Sampai</span>
                                <input type="date" class="form-control" id="beliTglAkhir">
                            </div>

                            <div class="input-group rounded-pill overflow-hidden border" style="width: 250px;">
                                <span class="input-group-text bg-white border-0 pe-1">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="searchBeli" placeholder="Pencarian nota/bahan...">
                            </div>

                            <button class="btn btn-primary px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalBeli">
                                <i class="bi bi-cart-plus me-1"></i> Input Nota
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th>TANGGAL</th>
                                    <th>ID NOTA</th> 
                                    <th>DETAIL BAHAN BAKU (ITEM)</th>
                                    <th>TOTAL BIAYA</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody id="tabelBeliBody">
                                <?php
                                $sql = "SELECT p.*, 
                                        GROUP_CONCAT(CONCAT(d.nama_bahan, ' (', d.jumlah_beli, ' ', d.satuan, ')') SEPARATOR '<br>') as list_bahan
                                        FROM tb_pembelian p
                                        LEFT JOIN tb_pembelian_detail d ON p.id_pembelian = d.id_pembelian
                                        GROUP BY p.id_pembelian
                                        ORDER BY p.id_pembelian DESC";
                                
                                $qbeli = mysqli_query($conn, $sql);

                                if(mysqli_num_rows($qbeli) == 0) {
                                    echo "<tr><td colspan='5' class='text-center py-5'>Belum ada transaksi.</td></tr>";
                                }

                                while($b = mysqli_fetch_assoc($qbeli)): 
                                    $is_batal = ($b['status_pembelian'] == 'Dibatalkan');
                                ?>
                                <tr class="<?= $is_batal ? 'table-danger text-muted' : ''; ?>">
                                    <td><?= date('d/m/Y H:i', strtotime($b['tanggal_beli'])); ?></td>
                                    <td class="fw-bold text-muted">#<?= $b['id_pembelian']; ?></td>
                                    <td class="fw-bold small text-uppercase">
                                        <div>
                                            <?= $b['list_bahan'] ?? '<span class="text-muted">Tidak ada item</span>'; ?>
                                            <?php if($is_batal): ?>
                                                <br><span class="badge bg-danger">DIBATALKAN</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-primary">
                                        Rp <?= number_format($b['total_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="text-center"> <div class="btn-group">
                                            <?php if(!empty($b['bukti_foto'])): ?>
                                                <a href="uploads/nota/<?= $b['bukti_foto']; ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Lihat Nota" style="opacity: 1 !important;">
                                                    <i class="bi bi-image"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-outline-secondary btn-sm disabled" style="opacity: 0.5;">
                                                    <i class="bi bi-image"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if(!$is_batal): ?>
                                                <button onclick="confirmDelete('beli', <?= $b['id_pembelian']; ?>)" class="btn btn-outline-danger btn-sm" title="Batalkan Transaksi">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalBahan" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white border-0">
                    <h6 class="modal-title fw-bold">REGISTRASI BAHAN BAKU</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nama Bahan</label>
                            <input type="text" name="nama_bahan" class="form-control" required placeholder="Contoh: Ayam Broiler">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label small fw-bold">Stok Awal</label>
                                <input type="number" step="0.01" name="stok_awal" class="form-control" value="0">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label small fw-bold">Satuan Standar</label>
                                <input type="text" name="satuan_bahan" class="form-control" placeholder="Contoh: Kg" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer p-3 bg-light text-end rounded-bottom">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_bahan_baru" class="btn btn-primary">Simpan Bahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalBeli" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold"><i class="bi bi-receipt-cutoff me-2"></i>INPUT NOTA PEMBELIAN</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-3">
                        
                        <div id="container-bahan">
                            <div class="row row-bahan mb-2 g-2 align-items-end">
                                <div class="col-md-4 col-12">
                                    <label class="form-label mb-1 small fw-bold text-muted">Bahan Baku</label>
                                    <select name="nama_bahan_beli[]" class="form-select" required>
                                        <option value="">-- Pilih Bahan --</option>
                                        <?php
                                        $opt = mysqli_query($conn, "SELECT nama_bahan FROM tb_bahan ORDER BY nama_bahan ASC");
                                        while($o = mysqli_fetch_assoc($opt)) echo "<option value='".$o['nama_bahan']."'>".$o['nama_bahan']."</option>";
                                        ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-2 col-4">
                                    <label class="form-label mb-1 small fw-bold text-muted">Jumlah (Qty)</label>
                                    <input type="number" step="0.01" name="jumlah_beli[]" class="form-control" placeholder="0.00" required>
                                </div>

                                <div class="col-md-2 col-4">
                                    <label class="form-label mb-1 small fw-bold text-muted">Satuan</label>
                                    <input type="text" name="satuan[]" class="form-control" placeholder="Kg/Pcs/dll" required>
                                </div>
                                
                                <div class="col-md-3 col-4">
                                    <label class="form-label mb-1 small fw-bold text-muted">Biaya (Subtotal)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" class="form-control input-subtotal-mask" placeholder="0" required>
                                        <input type="hidden" name="total_harga[]" class="real-subtotal">
                                    </div>
                                </div>
                                
                                <div class="col-md-1 col-12 text-end">
                                    <button type="button" class="btn btn-danger w-100 btn-remove">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill mt-2" id="add-item">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Bahan Baku
                        </button>

                        <div class="mt-4 p-3 bg-light rounded-3 border">
                            <div class="row align-items-center">
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">Upload Bukti Nota (Foto/Gambar)</label>
                                    <input type="file" name="bukti_foto" class="form-control" accept="image/*" required>
                                    <input type="hidden" name="tanggal_beli" value="<?= date('Y-m-d H:i'); ?>">
                                </div>
                                <div class="col-md-7 text-end">
                                    <h6 class="m-0 text-muted text-uppercase small fw-bold">Grand Total</h6>
                                    <h2 class="fw-bold text-primary m-0" id="display-grand-total">Rp 0</h2>
                                    <input type="hidden" name="total_bayar_hidden" id="total_bayar_hidden">
                                </div>
                            </div>
                        </div>
                    </div>

                <div class="modal-footer p-2 bg-light text-end rounded-bottom">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_pembelian" class="btn btn-primary">
                        SIMPAN TRANSAKSI
                    </button>
                </div>
            </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailBeli" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-info text-white">
                    <h6 class="modal-title fw-bold text-uppercase small"><i class="bi bi-info-circle me-2"></i>Detail Transaksi Pembelian</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" id="isiDetailBeli">
                    <div class="p-5 text-center">
                        <div class="spinner-border text-info" role="status"></div>
                        <p class="mt-2 text-muted small">Memuat data...</p>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    //Fungsi reset all form Bahan Baku saat ditutup//
    $(document).ready(function() {
    // Fungsi kursor autofocus Nama Bahan
    $('#modalBahan').on('shown.bs.modal', function () {
        $(this).find('input[name="nama_bahan"]').focus();
    });
    //Reset form Registrasi Bahan Baku
    $('#modalBahan').on('hidden.bs.modal', function () {
        // 1. Reset seluruh isi form ke kondisi awal (kosong)
        $(this).find('form')[0].reset();
        
        // 2. Jika Anda ingin memastikan Stok Awal kembali ke angka 0 secara spesifik
        $(this).find('input[name="stok_awal"]').val('0');
        
        // 3. Menghilangkan fokus dari tombol agar tidak ada highlight biru saat dibuka kembali
        $(this).find('.btn-primary').blur();
    });
});

    $(document).ready(function() {
    // === 1. Fungsi Inti Format Rupiah ===
    function formatRupiah(angka) {
        if (!angka) return "";
        let number_string = angka.replace(/[^,\d]/g, '').toString(),
            split = number_string.split(','),
            sisa = split[0].length % 3,
            rupiah = split[0].substr(0, sisa),
            ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        return split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    }

    // === 2. Fungsi Hitung Grand Total ===
    function calculateGrandTotal() {
        let grandTotal = 0;
        $('.real-subtotal').each(function() {
            let val = parseFloat($(this).val()) || 0;
            grandTotal += val;
        });
        
        // Update tampilan teks
        $('#display-grand-total').text('Rp ' + formatRupiah(grandTotal.toString()));
        // Update input hidden untuk dikirim ke PHP
        $('#total_bayar_hidden').val(grandTotal);
    }

    // === 3. Event Saat User Mengetik Biaya ===
    $(document).on('keyup', '.input-subtotal-mask', function() {
        let nilaiMurni = $(this).val().replace(/\./g, '');
        $(this).val(formatRupiah(nilaiMurni));
        
        // Cari input hidden .real-subtotal di dalam baris yang sama
        $(this).closest('.row-bahan').find('.real-subtotal').val(nilaiMurni);
        
        calculateGrandTotal();
    });

    // === 4. Tambah Baris Baru ===
    $("#add-item").click(function() {
        let clone = $(".row-bahan:first").clone();
        
        // Reset semua field di baris baru
        clone.find("input").val("");
        clone.find("select").val("");
        
        // Pastikan nilai awal subtotal adalah 0 agar tidak merusak hitungan
        clone.find(".real-subtotal").val("0");
        
        $("#container-bahan").append(clone);
    });

    // === 5. Hapus Baris ===
    $(document).on("click", ".btn-remove", function() {
        if ($(".row-bahan").length > 1) {
            $(this).closest(".row-bahan").remove();
            calculateGrandTotal();
        } else {
            alert("Minimal harus ada satu baris bahan baku!");
        }
    });

    // Fungsi untuk mereset form ke kondisi awal saat modal ditutup
    $('#modalBeli').on('hidden.bs.modal', function () {
        // 1. Reset semua input teks, number, file, dan select
        $(this).find('form')[0].reset();
        
        // 2. Kembalikan teks Grand Total ke Rp 0
        $('#display-grand-total').text('Rp 0');
        $('#total_bayar_hidden').val(0);

        // 3. Hapus baris tambahan (jika ada) dan sisakan hanya satu baris pertama
        const container = $('#container-bahan');
        const rows = container.find('.row-bahan');
        if (rows.length > 1) {
            rows.not(':first').remove(); // Menghapus semua baris kecuali baris pertama
        }

        // 4. Pastikan nilai hidden pada baris pertama juga nol
        container.find('.real-subtotal').val(0);
    });
});

    //FILTER PENCARIAN GLOBAL (TAB BAHAN BAKU)//
    $("#searchGlobal").on("keyup", function() {
        let v = $(this).val().toLowerCase();
        $("#tabelBahanBody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(v) > -1);
        });
    });

    // --- FILTER RIWAYAT PEMBELIAN (PENCARIAN + RENTANG TANGGAL) ---
function filterTabelPembelian() {
    // 1. Ambil nilai input
    let cari = $("#searchBeli").val().toLowerCase();
    let mulai = $("#beliTglAwal").val(); // Format: yyyy-mm-dd
    let selesai = $("#beliTglAkhir").val(); // Format: yyyy-mm-dd

    // 2. Siapkan objek Date untuk pembanding
    let d1 = mulai ? new Date(mulai) : null;
    let d2 = selesai ? new Date(selesai) : null;
    
    // Set jam ke 00:00 untuk mulai dan 23:59 untuk selesai agar presisi
    if (d1) d1.setHours(0, 0, 0, 0);
    if (d2) d2.setHours(23, 59, 59, 999);

    $("#tabelBeliBody tr").each(function() {
        let baris = $(this);
        let teksBaris = baris.text().toLowerCase();
        
        // 3. Ambil kolom tanggal (index 0)
        let teksTanggalRaw = baris.find("td:eq(0)").text().trim(); 
        
        // Validasi jika baris kosong
        if (teksTanggalRaw === "" || teksTanggalRaw.includes("Belum ada")) return;

        // 4. Proses konversi tanggal tabel (dd/mm/yyyy HH:mm)
        // Kita pecah dulu antara tanggal dan jam menggunakan spasi
        let bagianTglJam = teksTanggalRaw.split(' '); 
        let bagianTgl = bagianTglJam[0].split('/'); // Hasil: [dd, mm, yyyy]
        
        // Buat objek Date (Tahun, Bulan-1, Hari)
        let tglData = new Date(bagianTgl[2], bagianTgl[1] - 1, bagianTgl[0]);
        tglData.setHours(0, 0, 0, 0);

        // 5. Cek Kecocokan Teks & Tanggal
        let cocokTeks = teksBaris.indexOf(cari) > -1;
        let cocokTanggal = true;

        if (d1 && tglData < d1) cocokTanggal = false;
        if (d2 && tglData > d2) cocokTanggal = false;

        // Tampilkan jika keduanya benar
        baris.toggle(cocokTeks && cocokTanggal);
    });
}

// Gunakan event 'input' agar lebih responsif (menangkap klik tanda 'x' pada search)
$("#searchBeli, #beliTglAwal, #beliTglAkhir").on("input change", filterTabelPembelian);


    //NOTIFIKASI SWEETALERT & CLEAN UP URL//
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('status')) {
        let s = urlParams.get('status');
        if(s.includes('success')) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Data telah diperbarui.', timer: 2000, showConfirmButton: false });
        } else if(s.includes('error')) {
            Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan sistem.' });
        }
        // Bersihkan parameter URL tanpa reload halaman
        window.history.replaceState({}, document.title, window.location.pathname);
    }

//FUNGSI DELETE CONFIRMATION//
function confirmDelete(type, id) {
    Swal.fire({
        title: 'Apakah anda yakin ingin menghapus data ini?',
        // text: "Data yang dihapus tidak bisa dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e67e22',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `inventori.php?hapus_${type}=${id}`;
        }
    });

    function showDetail(id) {
    //Tampilkan modal
    $('#modalDetailBeli').modal('show');
    
    //Ambil data via AJAX
    $.ajax({
        url: 'get_detail_pembelian.php', //Kita akan buat file ini di bawah
        type: 'GET',
        data: { id: id },
        success: function(response) {
            $('#isiDetailBeli').html(response);
        },
        error: function() {
            $('#isiDetailBeli').html('<div class="p-4 text-center text-danger">Gagal mengambil data.</div>');
        }
    });
}

    //==Submenu Bahan Baku==//
    //FITUR PENCARIAN REAL-TIME (BAHAN BAKU)//
    $(document).ready(function() {
    $("#searchGlobal").on("keyup", function() {
        //Ambil nilai input dan ubah ke huruf kecil
        let value = $(this).val().toLowerCase();

        //Lakukan penyaringan pada baris tabel
        $("#tabelBahanBody tr").filter(function() {
            //toggle(true) akan menampilkan, toggle(false) akan menyembunyikan
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    //URL CLEANER (SWEETALERT INTEGRATION)//
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('status')) {
        //Membersihkan URL setelah notasi status muncul (mencegah duplikasi aksi saat refresh)
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
    }
</script>
</body>
</html>