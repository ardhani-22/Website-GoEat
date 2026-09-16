<?php
include 'koneksi.php';
session_start();

// Pastikan user sudah login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

// Definisikan variabel ini agar tidak muncul error "Undefined variable"
$role_logged = $_SESSION['role'];

//==PROSES TAMBAH MENU BARU (KATALOG)==//
if (isset($_POST['tambah_menu'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $stok     = (float)$_POST['stok_menu'];
    $satuan   = mysqli_real_escape_string($conn, $_POST['satuan_menu']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga    = str_replace('.', '', $_POST['harga_jual']); 
    
    $foto_nama = $_FILES['foto_menu']['name'];
    $foto_tmp  = $_FILES['foto_menu']['tmp_name'];
    $folder    = "uploads/menu";
    if (!is_dir($folder)) mkdir($folder, 0777, true);

    $ekstensi  = pathinfo($foto_nama, PATHINFO_EXTENSION);
    $nama_baru = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $nama) . "." . $ekstensi;
    $target_path = $folder . $nama_baru;

    if (move_uploaded_file($foto_tmp, $target_path)) {
        $query = "INSERT INTO tb_menu (nama_menu, harga_jual, stok_menu, satuan_menu, kategori, foto_menu) 
                  VALUES ('$nama', '$harga', '$stok', '$satuan', '$kategori', '$target_path')";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success_msg'] = "Menu '$nama' berhasil ditambahkan!";
        } else {
            $_SESSION['error_msg'] = "Error: " . mysqli_error($conn);
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

//== PROSES AKTIF / NON-AKTIFKAN MENU ==//
if (isset($_GET['hapus_menu'])) {
    $id_update = mysqli_real_escape_string($conn, $_GET['hapus_menu']);
    
    // Cek stok terlebih dahulu sebelum mengizinkan Non-Aktif
    $cek = mysqli_query($conn, "SELECT stok_menu, status_menu FROM tb_menu WHERE id_menu = '$id_update'");
    $data = mysqli_fetch_assoc($cek);
    
    if ($data['stok_menu'] > 0 && $data['status_menu'] == 'Aktif') {
        $_SESSION['error_msg'] = "Gagal! Menu masih memiliki stok (" . $data['stok_menu'] . "). Habiskan stok terlebih dahulu!";
    } else {
        // Balikkan status (Toggle)
        $status_baru = ($data['status_menu'] == 'Aktif') ? 'Non-Aktif' : 'Aktif';
        $query = "UPDATE tb_menu SET status_menu = '$status_baru' WHERE id_menu = '$id_update'";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success_msg'] = "Status menu berhasil diubah menjadi $status_baru!";
        }
    }
    header("Location: produk.php");
    exit();
}

//==PROSES PRODUKSI MENU (POTONG STOK BAHAN & TAMBAH STOK MENU)==//
if (isset($_POST['simpan_produksi'])) {
    $nama_menu_hasil = mysqli_real_escape_string($conn, $_POST['nama_menu_hasil']);
    $jumlah_hasil     = (float)$_POST['jumlah_hasil_porsi'];
    $penanggung_jawab = mysqli_real_escape_string($conn, $_POST['penanggung_jawab']);
    
    $bahan_ids = $_POST['id_bahan']; 
    $jumlah_pakai = $_POST['jumlah_pakai'];
    $satuan_pakai = $_POST['satuan_pakai'];

    mysqli_begin_transaction($conn);
    try {
        // A. Simpan ke Master Produksi
        $sql_p = "INSERT INTO tb_produksi (nama_menu_hasil, jumlah_hasil_porsi, penanggung_jawab) 
                  VALUES ('$nama_menu_hasil', '$jumlah_hasil', '$penanggung_jawab')";
        mysqli_query($conn, $sql_p);
        $id_produksi = mysqli_insert_id($conn);

        // B. Update Stok Menu di Katalog (Menambah stok menu yang sudah jadi)
        $update_menu = "UPDATE tb_menu SET stok_menu = stok_menu + $jumlah_hasil WHERE nama_menu = '$nama_menu_hasil'";
        mysqli_query($conn, $update_menu);

        // C. Loop Detail Bahan (Mengurangi stok bahan baku)
        foreach ($bahan_ids as $key => $id_bahan) {
            $qty = (float)$jumlah_pakai[$key];
            $satuan = mysqli_real_escape_string($conn, $satuan_pakai[$key]);

            $res_b = mysqli_query($conn, "SELECT nama_bahan FROM tb_bahan WHERE id_bahan = '$id_bahan'");
            $data_b = mysqli_fetch_assoc($res_b);
            $nama_bahan = $data_b['nama_bahan'];

            $sql_d = "INSERT INTO tb_produksi_detail (id_produksi, nama_bahan_baku, jumlah_digunakan, satuan) 
                      VALUES ('$id_produksi', '$nama_bahan', '$qty', '$satuan')";
            mysqli_query($conn, $sql_d);

            $update_bahan = "UPDATE tb_bahan SET bahan_pakai = bahan_pakai + $qty, stok_bahan = stok_bahan - $qty WHERE id_bahan = '$id_bahan'";
            mysqli_query($conn, $update_bahan);
        }

        mysqli_commit($conn);
        $_SESSION['success_msg'] = "Produksi '$nama_menu_hasil' berhasil!";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_msg'] = "Terjadi kesalahan produksi.";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

//==PROSES BATAL/HAPUS PRODUKSI (RESTORE STOK)==//
if (isset($_GET['batal_produksi'])) {
    $id_p = mysqli_real_escape_string($conn, $_GET['batal_produksi']);

    // 1. Cek apakah data ada dan belum dibatalkan
    $cek = mysqli_query($conn, "SELECT * FROM tb_produksi WHERE id_produksi = '$id_p' AND status = 'Selesai'");
    if (mysqli_num_rows($cek) > 0) {
        $data_p = mysqli_fetch_assoc($cek);
        $nama_menu = $data_p['nama_menu_hasil'];
        $jml_hasil = $data_p['jumlah_hasil_porsi'];

        mysqli_begin_transaction($conn);
        try {
            // A. Kembalikan Stok Menu (Dikurangi karena produksi batal)
            mysqli_query($conn, "UPDATE tb_menu SET stok_menu = stok_menu - $jml_hasil WHERE nama_menu = '$nama_menu'");

            // B. Kembalikan Stok Bahan Baku (Ditambah kembali)
            $q_detail = mysqli_query($conn, "SELECT * FROM tb_produksi_detail WHERE id_produksi = '$id_p'");
            while ($det = mysqli_fetch_assoc($q_detail)) {
                $nama_bahan = $det['nama_bahan_baku'];
                $qty = $det['jumlah_digunakan'];
                
                // Update tabel bahan: tambahkan stok_bahan, kurangi bahan_pakai
                mysqli_query($conn, "UPDATE tb_bahan SET 
                    stok_bahan = stok_bahan + $qty, 
                    bahan_pakai = bahan_pakai - $qty 
                    WHERE nama_bahan = '$nama_bahan'");
            }

            // C. Update Status Produksi menjadi 'Dibatalkan' (Data tetap ada di database)
            mysqli_query($conn, "UPDATE tb_produksi SET status = 'Dibatalkan' WHERE id_produksi = '$id_p'");

            mysqli_commit($conn);
            $_SESSION['success_msg'] = "Produksi berhasil dibatalkan. Stok telah dikembalikan!";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error_msg'] = "Gagal membatalkan produksi.";
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

//==PROSES PENCARIAN MENU==//
$keyword = "";
if (isset($_GET['cari_menu'])) {
    $keyword = mysqli_real_escape_string($conn, $_GET['cari_menu']);
    $query = "SELECT * FROM tb_menu WHERE nama_menu LIKE '%$keyword%' ORDER BY id_menu DESC";
} else {
    $query = "SELECT * FROM tb_menu ORDER BY id_menu DESC";
}
$sql_menu = mysqli_query($conn, $query);

$success_msg = $_SESSION['success_msg'] ?? null;
$error_msg   = $_SESSION['error_msg'] ?? null;
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

//==FILTER TANGGAL & PENCARIAN PRODUKSI MENU==//
$tgl_mulai = $_GET['tgl_mulai'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';
$cari_produksi = $_GET['cari_produksi'] ?? '';

$query_prod = "SELECT * FROM tb_produksi WHERE 1=1";

if (!empty($tgl_mulai) && !empty($tgl_akhir)) {
    $query_prod .= " AND DATE(tanggal_produksi) BETWEEN '$tgl_mulai' AND '$tgl_akhir'";
}

if (!empty($cari_produksi)) {
    $cari_produksi = mysqli_real_escape_string($conn, $cari_produksi);
    $query_prod .= " AND (nama_menu_hasil LIKE '%$cari_produksi%' OR penanggung_jawab LIKE '%$cari_produksi%')";
}

$query_prod .= " ORDER BY id_produksi DESC";
$q_prod = mysqli_query($conn, $query_prod);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - GoEat System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --goeat-blue: #0000FF; --goeat-dark: #2c3e50; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; font-size: 20px; color: var(--goeat-dark); }
        /* .navbar { background-color: var(--goeat-dark) !important; box-shadow: 0 2px 10px rgba(0,0,0,0.1); } */
        .nav-tabs { border-bottom: 2px solid #dee2e6; }
        .nav-tabs .nav-link { color: #95a5a6; border: none; padding: 15px 25px; font-weight: 600; transition: 0.3s; }
        .nav-tabs .nav-link.active { color: var(--goeat-blue); border-bottom: 3px solid var(--goeat-blue); background: none; }
        .nav-tabs .nav-link { color: #7f8c8d; border: none; font-weight: 600; cursor: pointer; }
        .nav-tabs .nav-link.active { color: var(--goeat-blue); border-bottom: 3px solid var(--goeat-blue); background: none; }
        /* .btn-success { background-color: #27ae60; border: none; }
        .btn-success:hover { background-color: #219150; } */
        .bg-danger {background-color: #ff0000;}
        .product-card { border: none; border-radius: 12px; transition: 0.3s; height: 100%; background: white; overflow: hidden; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        #wrapper-bahan .bahan-row:first-child .btn-remove-row {display: none !important;}
        .table thead th { background-color: #f1f3f5; font-family: 'Segoe UI', sans-serif; font-size: 18px;}
        .table tbody tr { font-family: 'Segoe UI', sans-serif; font-size: 18px;}
        .img-wrapper { height: 180px; overflow: hidden; position: relative; background: #eee; }
        .img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
        .price-tag { color: var(--goeat-blue); font-weight: 800; font-size: 1.1rem; }
    </style>
</head>
<body>
<!-- Pemanggilan Navbar sesuai dengan Hak Akses -->
<?php include 'navbar.php'; ?>
    
    <div class="container-fluid mt-2">
        <h2 class="fw-bold mb-2"><i class="bi bi-box-seam me-2 text-primary"></i>DAFTAR PRODUK</h2>
        <ul class="nav nav-tabs mb-2" id="productTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="katalog-tab" data-bs-toggle="tab" data-bs-target="#daftar-produk" type="button">
                 <i class="bi bi-stack me-2"></i>DAFTAR MENU
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="produksi-tab" data-bs-toggle="tab" data-bs-target="#produksi-menu" type="button">
                    <i class="bi bi-journal-check me-2"></i>PRODUKSI MENU
                </button>
            </li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="daftar-produk">
    <!-- Header & Action Button -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <h5 class="fw-bold m-0">DAFTAR MENU</h5>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div>
                <button class="btn btn-primary px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalAddProduk">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Menu
                </button>
            </div>
            <div class="input-group rounded-pill overflow-hidden border" style="width: 400px;">
                <span class="input-group-text bg-white border-0 pe-1">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" class="form-control border-start-0" id="searchGlobal" placeholder="Pencarian menu..." autocomplete="off">
            </div>
        </div>
    </div>
    
    <!-- Grid Kartu Produk -->
    <div class="row g-3" id="container-menu">
        <?php
        $sql_menu = mysqli_query($conn, "SELECT * FROM tb_menu ORDER BY id_menu DESC");

        if (mysqli_num_rows($sql_menu) > 0):
            while($m = mysqli_fetch_assoc($sql_menu)):
                $is_aktif = (isset($m['status_menu']) && $m['status_menu'] == 'Aktif');
        ?>
        <!-- 
            Breakpoints Responsif:
            col-12     : 1 kartu penuh di HP kecil
            col-sm-6   : 2 kartu per baris di HP sedang/besar
            col-md-4   : 3 kartu per baris di Tablet/Laptop
            col-lg-3   : 4 kartu per baris di Monitor Standar
            col-xl-2   : 6 kartu per baris hanya di Monitor Sangat Lebar
        -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2 menu-item">
            <div class="card product-card shadow-sm border-0 h-100" style="border-radius: 12px; overflow: hidden;">
                
                <!-- Wrapper Gambar & Badges -->
                <div class="img-wrapper position-relative bg-light overflow-hidden" style="height: 300px;">
                    <img src="<?= (!empty($m['foto_menu']) && file_exists($m['foto_menu'])) ? $m['foto_menu'] : 'assets/img/no-image.png'; ?>" 
                        class="img-fluid" style="object-fit: cover; width: 100%; height: 100%;">" alt="Menu">

                    <!-- <div class="mb-3 mx-auto border rounded bg-light d-flex align-items-center justify-content-center" style="width: 150px; height: 150px; overflow: hidden;">
                                    <img id="img-preview-menu" src="assets/img/placeholder-image.png" class="img-fluid" style="object-fit: cover; width: 100%; height: 100%;">
                                </div>     -->
                    
                    <span class="badge bg-dark position-absolute top-0 start-0 m-2 opacity-75" style="font-size: 0.65rem;">
                        <?= $m['kategori']; ?>
                    </span>

                    <span class="badge position-absolute top-0 end-0 m-2 <?= $is_aktif ? 'bg-primary' : 'bg-secondary'; ?>" style="font-size: 0.65rem;">
                        <i class="bi <?= $is_aktif ? 'bi-eye-fill' : 'bi-eye-slash-fill'; ?> me-1"></i>
                        <?= $is_aktif ? 'Aktif' : 'Non-Aktif'; ?>
                    </span>
                </div>

                <!-- Isi Konten Kartu -->
                <div class="card-body p-2 d-flex flex-column text-center">
                    <h6 class="fw-bold text-truncate mb-1" style="font-size: 0.9rem;" title="<?= $m['nama_menu']; ?>">
                        <?= $m['nama_menu']; ?>
                    </h6>
                    <h6 class="text-success fw-bold mb-2" style="font-size: 0.95rem;">
                        Rp <?= number_format($m['harga_jual'], 0, ',', '.'); ?>
                    </h6>

                    <div class="bg-light rounded border py-1 mb-2">
                        <small class="text-muted d-block" style="font-size: 0.65rem;">Stok Tersedia:</small>
                        <span class="fw-bold fs-7 <?= $m['stok_menu'] <= 0 ? 'text-danger' : 'text-dark'; ?>">
                            <?= (float)$m['stok_menu']; ?> <small class="fw-normal"><?= $m['satuan_menu']; ?></small>
                        </span>
                    </div>

                    <div class="mb-2">
                        <?php if($m['stok_menu'] <= 0): ?>
                            <span class="badge w-100 py-1 bg-danger-subtle text-danger border border-danger" style="font-size: 0.7rem;">
                                <i class="bi bi-x-circle-fill me-1"></i> Habis
                            </span>
                        <?php else: ?>
                            <span class="badge w-100 py-1 bg-success-subtle text-success border border-success" style="font-size: 0.7rem;">
                                <i class="bi bi-check-circle-fill me-1"></i> Tersedia
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Tombol Aksi di Bagian Bawah Kartu -->
                    <div class="mt-auto">
                        <?php if ($is_aktif): ?>
                            <a href="proses_status.php?id=<?= $m['id_menu']; ?>&set=Non-Aktif" 
                               class="btn btn-sm btn-warning w-100 shadow-sm py-1 fw-bold" style="font-size: 0.75rem;"
                               onclick="return confirm('Non-Aktifkan menu ini dari kasir?')">
                                <i class="bi bi-eye-slash me-1"></i> Non-Aktifkan
                            </a>
                        <?php else: ?>
                            <a href="proses_status.php?id=<?= $m['id_menu']; ?>&set=Aktif" 
                               class="btn btn-sm btn-primary w-100 shadow-sm py-1 fw-bold" style="font-size: 0.75rem;">
                                <i class="bi bi-eye me-1"></i> Aktifkan
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
        <?php 
            endwhile; 
        else: 
        ?>
            <div class="col-12 text-center py-5">
                <div class="text-muted">
                    <i class="bi bi-inbox fs-1"></i>
                    <p class="mt-2">Belum ada menu yang didaftarkan.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

            <div class="tab-pane fade" id="produksi-menu">
                <div class="card p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                        <div class="d-flex align-items-center">
                            <h5 class="fw-bold m-0">PRODUKSI MENU</h5>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="input-group rounded-pill overflow-hidden border" style="width: auto;">
                                <span class="input-group-text bg-white">Dari</span>
                                <input type="date" class="form-control" id="prodTglAwal">
                                <span class="input-group-text bg-white">Sampai</span>
                                <input type="date" class="form-control" id="prodTglAkhir">
                            </div>

                            <div class="input-group rounded-pill overflow-hidden border" style="width: 250px;">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control border-start-0" id="searchProduksi" placeholder="Cari menu atau PIC...">
                            </div>

                            <button class="btn btn-primary px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalProduksi">
                                <i class="bi bi-fire me-1"></i> Mulai Produksi
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle border" id="tabelProduksi">
                            <thead>
                                <tr>
                                    <th>TANGGAL</th>
                                    <th>MENU HASIL</th>
                                    <th>HASIL JADI</th>
                                    <th>PENANGGUNG JAWAB (PIC)</th>
                                    <th class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $q_prod = mysqli_query($conn, "SELECT * FROM tb_produksi ORDER BY id_produksi DESC");
                                if(mysqli_num_rows($q_prod) == 0) echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Belum ada produksi.</td></tr>";
                                while($rp = mysqli_fetch_assoc($q_prod)): 
                                    $isBatal = ($rp['status'] == 'Dibatalkan');
                                ?>
                                <tr class="<?= $isBatal ? 'table-danger text-muted' : ''; ?>">
                                    <td><?= date('d/m/Y H:i', strtotime($rp['tanggal_produksi'])); ?></td>
                                    <td class="fw-bold text-uppercase small">
                                        <?= htmlspecialchars($rp['nama_menu_hasil']); ?>
                                        <?php if($isBatal): ?>
                                            <br><span class="badge bg-danger">DIBATALKAN</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-uppercase small"><span class="badge <?= $isBatal ? 'bg-secondary' : 'bg-info'; ?> fs-6 text-dark"><?= number_format($rp['jumlah_hasil_porsi'], 0); ?> Porsi</span></td>
                                    <td><?= htmlspecialchars($rp['penanggung_jawab']); ?></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <button class="btn btn-outline-secondary btn-sm btn-detail" 
                                                    data-id="<?= $rp['id_produksi']; ?>" 
                                                    data-menu="<?= $rp['nama_menu_hasil']; ?>">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            
                                            <?php if(!$isBatal): ?>
                                            <button class="btn btn-outline-danger btn-sm" 
                                                onclick="konfirmasiBatalProduksi('<?= $rp['id_produksi']; ?>', '<?= $rp['nama_menu_hasil']; ?>')">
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

    <div class="modal fade" id="modalAddProduk" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">FORM MENU BARU</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <div class="row">
                            <div class="col-md-5 text-center border-end">
                                <label class="fw-bold mb-3 d-block">Unggah Foto</label>
                                
                                <div class="mb-3 mx-auto border rounded bg-light d-flex align-items-center justify-content-center" style="width: 150px; height: 150px; overflow: hidden;">
                                    <img id="img-preview-menu" src="assets/img/placeholder-image.png" class="img-fluid" style="object-fit: cover; width: 100%; height: 100%;">
                                </div>

                                <input type="file" name="foto_menu" id="input_foto" class="form-control mb-2" accept="image/*" required onchange="previewFile()">
                                <small class="text-muted" style="font-size: 11px;">Format: JPG/PNG. Gunakan foto asli produk.</small>
                            </div>
                            <div class="col-md-7">
                                <div class="mb-3">
                                    <label class="form-label fw-bold small">Nama Menu</label>
                                    <input type="text" name="nama_menu" class="form-control" placeholder="Contoh: Nasi Ayam Geprek" required>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6 mb-3">
                                        <label class="form-label fw-bold small">Harga Jual (Rp)</label>
                                        <input type="text" name="harga_jual" class="form-control input-rupiah" placeholder="0" required>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label fw-bold small">Kategori</label>
                                        <select name="kategori" class="form-select">
                                            <option value="Makanan Berat">Makanan Berat</option>
                                            <option value="Minuman">Minuman</option>
                                            <option value="Snack/Tambahan">Snack/Tambahan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label fw-bold small">Stok Awal</label>
                                        <input type="number" name="stok_menu" class="form-control" placeholder="0" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-bold small">Satuan</label>
                                        <input type="text" name="satuan_menu" class="form-control" placeholder="Porsi" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="submit" name="tambah_menu" class="btn btn-primary px-5">Simpan Katalog</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalProduksi" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST">
                    <div class="modal-header bg-primary text-white">
                        <h6 class="modal-title fw-bold"><i class="bi bi-receipt-cutoff me-2"></i>FORM INPUT PRODUKSI</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mb-4">
                            <div class="col-md-5 mb-3">
                                <label class="form-label small fw-bold">Pilih Menu dari Katalog</label>
                                <select name="nama_menu_hasil" id="select-menu-produksi" class="form-select" required>
                                    <option value="">-- Pilih Menu --</option>
                                    <?php 
                                    // Pastikan kolom satuan_menu diambil dalam query
                                    $mk = mysqli_query($conn, "SELECT nama_menu, satuan_menu FROM tb_menu");
                                    while($dmk = mysqli_fetch_assoc($mk)) {
                                        // Simpan data satuan ke atribut data-satuan
                                        echo "<option value='".$dmk['nama_menu']."' data-satuan='".$dmk['satuan_menu']."'>".$dmk['nama_menu']."</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label small fw-bold">Hasil Jadi</label>
                                <input type="number" name="jumlah_hasil_porsi" class="form-control" placeholder="0" required>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label small fw-bold">Satuan</label>
                                <input type="text" id="tampil-satuan-menu" class="form-control bg-light" readonly placeholder="-">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label small fw-bold">PIC</label>
                                <input type="text" name="penanggung_jawab" class="form-control" placeholder="Nama Chef" required>
                            </div>
                        </div>
                        <hr>
                        <h6 class="fw-bold small text-muted mb-3">KOMPOSISI BAHAN BAKU (AUTO-POTONG STOK)</h6>  
                        <div id="wrapper-bahan">
                            <div class="row g-2 mb-2 bahan-row align-items-end">
                                <div class="col-md-5 col-12">
                                    <label class="small text-muted mb-1">Nama Bahan Baku</label>
                                    <select name="id_bahan[]" class="form-select select-bahan form-select-sm" required>
                                        <option value="">-- Pilih Bahan --</option>
                                        <?php 
                                        $bhn = mysqli_query($conn, "SELECT * FROM tb_bahan WHERE stok_bahan > 0");
                                        while($b = mysqli_fetch_assoc($bhn)) {
                                            echo "<option value='".$b['id_bahan']."' data-satuan='".$b['satuan_bahan']."'>".$b['nama_bahan']." (Stok: ".$b['stok_bahan'].")</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="col-md-2 col-5">
                                    <label class="small text-muted mb-1">Jumlah</label>
                                    <input type="number" step="0.01" name="jumlah_pakai[]" class="form-control form-control-sm" placeholder="0.00" required>
                                </div>

                                <div class="col-md-3 col-5">
                                    <label class="small text-muted mb-1">Satuan</label>
                                    <input type="text" name="satuan_pakai[]" class="form-control form-control-sm bg-light input-satuan" readonly placeholder="-">
                                </div>

                                <div class="col-md-2 col-2">
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100 btn-remove-row" title="Hapus baris">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill mt-2" id="add-bahan">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Bahan Baku
                        </button>
                    </div>
                    <div class="modal-footer p-3 bg-light text-end rounded-bottom">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_produksi" class="btn btn-primary">
                            SIMPAN & UPDATE STOK 
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailBahan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header bg-light rounded-top-4">
                    <h5 class="modal-title fw-bold">Detail Bahan: <span id="namaMenuHeader" class="text-orange"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Nama Bahan</th>
                                <th class="text-end">Jumlah Digunakan</th>
                            </tr>
                        </thead>
                        <tbody id="isiDetailBahan">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    // 1. FUNGSI PENCARIAN GLOBAL & AUTO-FOCUS (Hanya ada di sini)
    const searchInput = document.getElementById('searchGlobal');
    if (searchInput) {
        // Auto-focus kursor ke akhir teks
        searchInput.focus();
        const val = searchInput.value;
        searchInput.value = '';
        searchInput.value = val;

        // Logika pencarian menu
        $(searchInput).on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#container-menu .menu-item").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });

            var visibleItems = $("#container-menu .menu-item:visible").length;
            if (visibleItems === 0) {
                if ($("#no-results").length === 0) {
                    $("#container-menu").append('<div id="no-results" class="col-12 text-center py-5 text-muted">Menu tidak ditemukan.</div>');
                }
            } else {
                $("#no-results").remove();
            }
        });
    }

    // 2. FORMAT RUPIAH
    document.querySelectorAll('.input-rupiah').forEach(inp => {
        inp.addEventListener('keyup', function() {
            let val = this.value.replace(/[^0-9]/g, '');
            this.value = new Intl.NumberFormat('id-ID').format(val);
        });
    });

    // 3. TAMBAH/HAPUS BARIS BAHAN BAKU
    $('#add-bahan').on('click', function() {
        const wrapper = document.getElementById('wrapper-bahan');
        const rows = document.querySelectorAll('.bahan-row');
        const newRow = rows[0].cloneNode(true);
        newRow.querySelectorAll('input').forEach(i => i.value = '');
        newRow.querySelector('select').value = '';
        wrapper.appendChild(newRow);
    });

    $(document).on('click', '.btn-remove-row', function() {
        if($('.bahan-row').length > 1) {
            $(this).closest('.bahan-row').remove();
        }
    });

    // 4. AUTO-FILL SATUAN
    $('#select-menu-produksi').on('change', function() {
        const satuanMenu = $(this).find(':selected').data('satuan');
        $('#tampil-satuan-menu').val(satuanMenu || '-');
    });

    $(document).on('change', '.select-bahan', function() {
        const satuanBahan = $(this).find(':selected').data('satuan');
        $(this).closest('.bahan-row').find('.input-satuan').val(satuanBahan || '');
    });

    // 5. BUTTON DETAIL PRODUKSI (AJAX)
    $('.btn-detail').on('click', function() {
        var idProduksi = $(this).data('id');
        var namaMenu = $(this).data('menu');
        $('#namaMenuHeader').text(namaMenu);
        $('#isiDetailBahan').html('<tr><td colspan="2" class="text-center">Memuat data...</td></tr>');
        $('#modalDetailBahan').modal('show');

        $.ajax({
            url: 'get_detail_produksi.php',
            method: 'POST',
            data: { id: idProduksi },
            success: function(data) {
                $('#isiDetailBahan').html(data);
            }
        });
    });

    // 6. FILTER TABEL PRODUKSI
    $("#searchProduksi, #prodTglAwal, #prodTglAkhir").on("keyup change", function() {
        var cari = $("#searchProduksi").val().toLowerCase();
        var mulai = $("#prodTglAwal").val();
        var selesai = $("#prodTglAkhir").val();

        $("#tabelProduksi tbody tr").each(function() {
            var baris = $(this);
            var teksBaris = baris.text().toLowerCase();
            var cocokTeks = teksBaris.indexOf(cari) > -1;
            var teksTanggal = baris.find("td:eq(0)").text().trim(); 
            var tampilkan = cocokTeks;

            if (mulai || selesai) {
                var bagian = teksTanggal.split(' ')[0].split('/'); 
                var tglData = new Date(bagian[2], bagian[1] - 1, bagian[0]);
                var d1 = mulai ? new Date(mulai) : null;
                var d2 = selesai ? new Date(selesai) : null;
                if (d1) d1.setHours(0,0,0,0);
                if (d2) d2.setHours(23,59,59,999);

                var cocokTanggal = true;
                if (d1 && tglData < d1) cocokTanggal = false;
                if (d2 && tglData > d2) cocokTanggal = false;
                tampilkan = cocokTeks && cocokTanggal;
            }
            baris.toggle(tampilkan);
        });
    });

    // 7. RESET MODAL SAAT DITUTUP
    $('#modalAddProduk, #modalProduksi').on('hidden.bs.modal', function () {
        $(this).find('form')[0].reset();
        if(this.id === 'modalProduksi') {
            const rows = document.querySelectorAll('.bahan-row');
            for (let i = 1; i < rows.length; i++) rows[i].remove();
            $(this).find('.input-satuan').val('');
        }
    });
});

// 8. FUNGSI DI LUAR READY (Global)
function konfirmasiHapus(id, nama) {
    Swal.fire({
        title: 'Hapus Menu?',
        text: "Menu '" + nama + "' akan dihapus permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = "?hapus_menu=" + id;
    });
}

function konfirmasiBatalProduksi(id, menu) {
    Swal.fire({
        title: 'Batalkan Produksi?',
        text: "Data '" + menu + "' akan dibatalkan & stok dikembalikan.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Batalkan!'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = "?batal_produksi=" + id;
    });
}

function previewFile() {
    const preview = document.querySelector('#img-preview-menu');
    const file = document.querySelector('#input_foto').files[0];
    const reader = new FileReader();

    reader.onloadend = function() {
        preview.src = reader.result;
    }

    if (file) {
        reader.readAsDataURL(file);
    } else {
        // GANTI INI dengan path gambar lokal Anda agar tidak loading terus
        preview.src = "assets/img/placeholder-image.png"; 
    }
}

// 9. NOTIFIKASI SWEETALERT (PHP)
<?php if($success_msg): ?>
    Swal.fire({ icon: 'success', title: 'Berhasil!', text: '<?= $success_msg ?>', timer: 2000, showConfirmButton: false });
<?php endif; ?>
<?php if($error_msg): ?>
    Swal.fire({ icon: 'error', title: 'Gagal!', text: '<?= $error_msg ?>' });
<?php endif; ?>
</script>
</body>
</html>