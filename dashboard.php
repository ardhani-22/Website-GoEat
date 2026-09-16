<?php
include 'koneksi.php';
session_start();

//Pastikan user sudah login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

//Definisikan variabel jika error "Undefined variable"
$role_logged = $_SESSION['role'];

//Inisialisasi Variabel User
$nama_user = $_SESSION['nama_lengkap'] ?? 'User';
$role_user = $_SESSION['role'] ?? 'GUEST';

//Ambil Total Income (Hari Ini)//
$hari_ini = date('Y-m-d');
$q_income = mysqli_query($conn, "SELECT SUM(total_harga) as total FROM tb_transaksi WHERE DATE(tanggal_transaksi) = '$hari_ini'");
$res_income = mysqli_fetch_assoc($q_income);
$total_income = $res_income['total'] ?? 0;

//Ambil Total Item Terjual (Hari Ini)//
$q_terjual = mysqli_query($conn, "SELECT SUM(td.jumlah) as qty FROM tb_transaksi_detail td 
                                  JOIN tb_transaksi t ON td.id_transaksi = t.id_transaksi 
                                  WHERE DATE(t.tanggal_transaksi) = '$hari_ini'");
$res_terjual = mysqli_fetch_assoc($q_terjual);
$total_terjual = $res_terjual['qty'] ?? 0;

//Ambil Menu Terlaris//
$q_laris = mysqli_query($conn, "SELECT m.nama_menu, SUM(td.jumlah) as total 
                                FROM tb_transaksi_detail td 
                                JOIN tb_menu m ON td.id_menu = m.id_menu 
                                GROUP BY td.id_menu ORDER BY total DESC LIMIT 1");
$res_laris = mysqli_fetch_assoc($q_laris);
$menu_populer = $res_laris['nama_menu'] ?? '-';

//Filter dan Pencarian//
$tgl_awal  = $_GET['tgl_awal'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';
$search    = $_GET['search'] ?? '';

// Query Dasar
$query_str = "SELECT * FROM tb_transaksi WHERE 1=1";

// Tambahkan Filter Tanggal jika diisi
if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $query_str .= " AND DATE(tanggal_transaksi) BETWEEN '$tgl_awal' AND '$tgl_akhir'";
}

// Tambahkan Filter Pencarian (Invoice atau Metode Bayar)
if (!empty($search)) {
    $query_str .= " AND (kode_invoice LIKE '%$search%' OR metode_bayar LIKE '%$search%')";
}

$query_str .= " ORDER BY tanggal_transaksi DESC";

// Eksekusi Query
$q_trans = mysqli_query($conn, $query_str);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GoEat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --goeat-blue: #0000FF; 
            --goeat-dark: #315e88; 
        }

        body { 
            background-color: #f8f9fa; 
            font-family: 'Segoe UI', sans-serif; 
            /* font-size 20px mungkin terlalu besar untuk dashboard, disarankan 16px atau hapus baris ini agar default */
            font-size: 16px; 
        }

        /* Statistik Card & Icon */
        .stat-card { border: none; border-radius: 15px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .icon-box { 
            width: 50px; 
            height: 50px; 
            background: rgba(255,255,255,0.2); 
            border-radius: 12px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 1.5rem; 
        }

        /* Welcome Section */
        .welcome-section { 
            background: white; 
            border-radius: 15px; 
            padding: 20px; 
            margin-bottom: 10px; 
            border-left: 5px solid var(--goeat-blue); 
        }

        /* Button & Text Utility */
        .text-orange { color: var(--goeat-blue) !important; }
        .btn-warning { background-color: var(--goeat-blue); border: none; color: white; }
        .btn-warning:hover { background-color: var(--goeat-dark); color: white; }

        /* Tabel responsif scroll bar */
        .table-responsive::-webkit-scrollbar {
        width: 6px;
        }
        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .table-responsive::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        .table-responsive thead th {
            position: sticky;
            top: 0;
            z-index: 10;
            background-color: #343a40; /* Sesuaikan dengan warna header Anda */
        }

        /* --- TAMBAHAN UNTUK TABEL TRANSAKSI (RESPONSIF) --- */
        /* Pengaturan kolom detail agar bisa panjang di desktop */
        .kolom-detail-pesanan {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 120px; /* Lebar untuk HP agar tidak scroll jauh ke kanan */
        }

        /* Lebar menengah untuk Table */
        @media (min-width: 768px) {
            .kolom-detail-pesanan { max-width: 280px; }
        }

        /* Lebar maksimal untuk Desktop (Sesuai permintaan agar lebih terbaca) */
        @media (min-width: 1200px) {
            .kolom-detail-pesanan { max-width: 600px; }
        }

        /* Utility agar tabel tetap rapi */
        .table-responsive { border: none; }
        .text-nowrap { white-space: nowrap; } /* Gunakan class ini di <th> atau <td> kecil */
        
        .table td {
            vertical-align: middle;
            padding: 5px 2px;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
    <div class="container-fluid mt-2">
        <div class="welcome-section shadow-sm d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-2">Halo, <span class="text-orange"><?php echo $nama_user; ?></span>!</h4>
                <p class="text-muted mb-0">Rekapitulasi Operasional GoEat Hari Ini.</p>
            </div>
            <div class="text-end">
                <h6 class="mb-0 fw-bold"><?php echo date('l, d M Y'); ?></h6>
                <span class="badge bg-dark"><?php echo strtoupper($role_user); ?></span>
            </div>
        </div>

        <div class="row g-2">
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card stat-card bg-primary text-white shadow h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="icon-box me-3"><i class="bi bi-wallet2"></i></div>
                        <div class="overflow-hidden">
                            <p class="mb-0 opacity-75">Income Hari Ini</p>
                            <h4 class="fw-bold mb-0 text-break fs-10 fs-md-4">Rp <?php echo number_format($total_income, 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card stat-card bg-success text-white shadow h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="icon-box me-3"><i class="bi bi-cart-check"></i></div>
                        <div class="overflow-hidden">
                            <p class="mb-0 opacity-75">Total Terjual</p>
                            <h4 class="fw-bold mb-0 text-break fs-10 fs-md-5"><?php echo $total_terjual; ?> Porsi</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card stat-card bg-warning text-dark shadow h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="icon-box me-3 border border-dark flex-shrink-0"><i class="bi bi-fire fs-2"></i></div>
                        <div class="w-100 overflow-hidden">
                            <p class="mb-0 opacity-75">Menu Terlaris</p>
                            <h4 class="fw-bold mb-0 text-break fs-10 fs-md-5"><?php echo $menu_populer; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-2">
            <div class="col-lg-12">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold me-3">TRANSAKSI TERAKHIR</h5>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div>
                                <button type="button" onclick="cetakLaporanPDF()" class="btn btn-danger rounded-pill px-3 shadow-sm">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Simpan PDF
                                </button>
                            </div>
                            <div class="input-group rounded-pill overflow-hidden border" style="width: auto;">
                                <span class="input-group-text bg-white">Dari</span>
                                <input type="date" class="form-control" id="jualTglAwal">
                                <span class="input-group-text bg-white">S/D</span>
                                <input type="date" class="form-control" id="jualTglAkhir">
                            </div>
                            <div class="input-group rounded-pill overflow-hidden border" style="width: 400px;">
                                <span class="input-group-text bg-white border-0 pe-1">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="searchJual" placeholder="Cari invoice/metode...">
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 60vh; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-dark" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th class="ps-3" onclick="sortTable(0)" style="cursor:pointer;">Invoice <i class="bi bi-arrow-down-up small"></i></th>
                                        <th onclick="sortTable(1)" style="cursor:pointer;">Waktu <i class="bi bi-arrow-down-up small"></i></th>
                                        <th onclick="sortTable(2)" style="cursor:pointer;">Detail Pesanan <i class="bi bi-arrow-down-up small"></i></th>
                                        <th onclick="sortTable(3)" style="cursor:pointer;">Total <i class="bi bi-arrow-down-up small"></i></th>
                                        <th onclick="sortTable(4)" style="cursor:pointer;">Metode <i class="bi bi-arrow-down-up small"></i></th>
                                        <th></th> 
                                    </tr>
                                </thead>
                                <tbody id="tabelTransaksiBody">
                                <?php
                                $q_trans = mysqli_query($conn, "SELECT * FROM tb_transaksi ORDER BY id_transaksi DESC");
                                if(mysqli_num_rows($q_trans) > 0) {
                                    while($row = mysqli_fetch_assoc($q_trans)) {
                                        $id_transaksi = $row['id_transaksi'];
                                        $q_detail = mysqli_query($conn, "SELECT m.nama_menu, d.jumlah 
                                                                        FROM tb_transaksi_detail d 
                                                                        JOIN tb_menu m ON d.id_menu = m.id_menu 
                                                                        WHERE d.id_transaksi = '$id_transaksi'");
                                        
                                        $menu_items = [];
                                        while($detail = mysqli_fetch_assoc($q_detail)) {
                                            $menu_items[] = $detail['nama_menu'] . " (" . $detail['jumlah'] . ")";
                                        }
                                        
                                        $display_menu = implode(", ", $menu_items);
                                        $metode = !empty($row['metode_bayar']) ? $row['metode_bayar'] : 'Cash';
                                        $bg_badge = ($metode == 'Cash') ? 'bg-success' : 'bg-primary';
                                        ?>
                                        <tr>
                                            <td class="ps-3 text-nowrap fw-bold" data-order="<?= preg_replace('/[^0-9]/', '', $row['kode_invoice']); ?>">
                                                <?php 
                                                    $kode_db = $row['kode_invoice']; 

                                                    //Prefix (INV + BulanTahun = 7 karakter)
                                                    //Contoh: INV0426
                                                    $prefix_view = substr($kode_db, 0, 7); 

                                                    //Nomor Urut (Mulai dari karakter ke-8 / index 7)
                                                    //Gunakan (int) untuk memastikan tidak ada konflik tipe data
                                                    $nomer_urut_angka = (int)substr($kode_db, 7); 

                                                    //Tampilkan dengan format 3 digit (001)
                                                    echo "#" . $prefix_view . str_pad($nomer_urut_angka, 3, "0", STR_PAD_LEFT); 
                                                ?>
                                            </td>
                                            <td data-order="<?= date('YmdHis', strtotime($row['tanggal_transaksi'])); ?>">
                                                <div class="small text-muted">
                                                    <?= date('d/m/Y', strtotime($row['tanggal_transaksi'])); ?>
                                                </div>
                                                <div class="fw-bold text-secondary">
                                                    <?= date('H:i:s', strtotime($row['tanggal_transaksi'])); ?>
                                                </div>
                                            </td>
                                            <td data-full="<?= $display_menu; ?>">
                                                <div class="text-truncate small kolom-detail-pesanan" title="<?= $display_menu; ?>">
                                                    <?= $display_menu; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fw-bold">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge <?= $bg_badge; ?> bg-opacity-10 text-<?= str_replace('bg-', '', $bg_badge); ?> border border-<?= str_replace('bg-', '', $bg_badge); ?> rounded-pill px-3">
                                                    <i class="bi bi-credit-card-2-front me-1"></i> <?= $metode; ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary shadow-sm btn-detail" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalDetailTransaksi" 
                                                    data-id="<?= $row['id_transaksi']; ?>"
                                                    data-invoice="<?= $row['kode_invoice']; ?>">
                                                    <i class="bi bi-eye"></i> Detail
                                                </button>
                                            </td>
                                        </tr>
                                        <?php 
                                    }
                                } else {
                                    echo "<tr><td colspan='6' class='text-center py-5 text-muted'>Belum ada transaksi hari ini</td></tr>";
                                }
                                ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailTransaksi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Detail Transaksi <span id="noInvoice" class="text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" id="isiDetailTransaksi">
                    <div class="text-center p-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 mb-0 text-muted">Memuat data...</p>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function cetakLaporanPDF() {
        let rows = [];
        $("#tabelTransaksiBody tr:visible").each(function() {
            let row = $(this);
            
            // KUNCI: Ambil data-full agar teks tidak terpotong (...)
            let detailLengkap = row.find("td:eq(2)").attr("data-full") || row.find("td:eq(2)").text();
            // Ubah koma menjadi baris baru agar rapi ke bawah
            let detailRapi = detailLengkap.split(',').join('<br>');

            rows.push({
                invoice: row.find("td:eq(0)").text().trim(),
                waktu: row.find("td:eq(1)").text().trim().replace(/\s+/g, ' '),
                pesanan: detailRapi, 
                total: row.find("td:eq(3)").text().trim(),
                metode: row.find("td:eq(4)").text().trim()
            });
        });

        if (rows.length === 0) {
            alert('Tidak ada data untuk dicetak!');
            return;
        }

        // Simpan ke sessionStorage agar bisa dibaca halaman cetak_transaksi.php
        sessionStorage.setItem('dataCetak', JSON.stringify(rows));
        // Buka halaman cetak di tab baru
        window.open('cetak_transaksi.php', '_blank');
    }

    // Tambahan fungsi reset untuk membersihkan tampilan tabel
    function resetFilter() {
        $("#jualTglAwal, #jualTglAkhir, #searchJual").val('');
        $("#tabelTransaksiBody tr").show();
        $("#no-data-msg").remove();
    }

    //Fungsi filter melalui tanggal dan pencarian
    $(document).ready(function() {
        function filterTabelTransaksi() {
            let cari = $("#searchJual").val().toLowerCase();
            let mulai = $("#jualTglAwal").val();
            let selesai = $("#jualTglAkhir").val();

            $("#tabelTransaksiBody tr").each(function() {
                let baris = $(this);
                let teksBaris = baris.text().toLowerCase();
                
                // 1. Ambil teks tanggal dd/mm/yyyy dari kolom ke-2 (index 1)
                let teksTanggal = baris.find("td:eq(1) .small").text().trim(); 
                
                // 2. Konversi dd/mm/yyyy ke Objek Date JS (Sama seperti logika pembelian Anda)
                let bagian = teksTanggal.split('/'); 
                // format Date: new Date(year, monthIndex, day)
                let tglData = new Date(bagian[2], bagian[1] - 1, bagian[0]);
                
                let d1 = mulai ? new Date(mulai) : null;
                let d2 = selesai ? new Date(selesai) : null;
                
                if (d1) d1.setHours(0,0,0,0);
                if (d2) d2.setHours(23,59,59,999);

                // 3. Cek Kecocokan Teks & Tanggal
                let cocokTeks = teksBaris.indexOf(cari) > -1;
                let cocokTanggal = true;
                if (tglData.toString() !== "Invalid Date") {
                    if (d1 && tglData < d1) cocokTanggal = false;
                    if (d2 && tglData > d2) cocokTanggal = false;
                }

                // Tampilkan atau Sembunyikan Baris
                baris.toggle(cocokTeks && cocokTanggal);
            });
            
            // Handling jika data kosong
            if($("#tabelTransaksiBody tr:visible").length === 0) {
                if($("#no-data-msg").length === 0) {
                    $("#tabelTransaksiBody").append('<tr id="no-data-msg"><td colspan="6" class="text-center py-4 text-muted">Data tidak ditemukan</td></tr>');
                }
            } else {
                $("#no-data-msg").remove();
            }
        }
        // Trigger filter
        $("#searchJual, #jualTglAwal, #jualTglAkhir").on("keyup change input", filterTabelTransaksi);
    });

    //Sort Table//
    function sortTable(n) {
        var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
        table = document.getElementById("tabelTransaksiBody").parentNode;
        switching = true;
        dir = "asc"; 

        while (switching) {
            switching = false;
            rows = table.rows;
            
            for (i = 1; i < (rows.length - 1); i++) {
                shouldSwitch = false;
                x = rows[i].getElementsByTagName("TD")[n];
                y = rows[i + 1].getElementsByTagName("TD")[n];
                
                //Ambil data dari atribut 'data-order' (angka murni)
                let xValue = x.getAttribute("data-order") || x.innerText.trim();
                let yValue = y.getAttribute("data-order") || y.innerText.trim();

                //Tambahkan n === 0 untuk kolom Invoice
                if (n === 0 || n === 1 || n === 3) { 
                    //Membersihkan karakter non-angka dan mengubah ke Integer
                    let xNum = parseInt(xValue.replace(/[^0-9]/g, '')) || 0;
                    let yNum = parseInt(yValue.replace(/[^0-9]/g, '')) || 0;
                    
                    if (dir == "asc" ? xNum > yNum : xNum < yNum) {
                        shouldSwitch = true;
                        break;
                    }
                } else {
                    let compare = xValue.localeCompare(yValue, undefined, {numeric: true, sensitivity: 'base'});
                    if (dir == "asc" ? compare > 0 : compare < 0) {
                        shouldSwitch = true;
                        break;
                    }
                }
            }
            
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchcount++;      
            } else {
                if (switchcount == 0 && dir == "asc") {
                    dir = "desc";
                    switching = true;
                }
            }
        }
    }

    //Fungsi tampilkan detail transaksi//
    $(document).ready(function() {
        // Letakkan kode Anda di sini agar berjalan setelah halaman siap
        $(document).on('click', '.btn-detail', function() {
            var idTrans = $(this).data('id'); // Mengambil ID dari atribut data-id tombol
            var invoice = $(this).data('invoice'); // Mengambil Invoice dari atribut data-invoice
            
            $('#noInvoice').text('#' + invoice);
            $('#isiDetailTransaksi').html('<div class="text-center p-5"><div class="spinner-border text-primary"></div><p class="mt-2">Memuat data...</p></div>');
            
            $.ajax({
                url: 'get_detail_transaksi.php', // Mengambil rincian dari file PHP ini
                type: 'GET',
                data: { id: idTrans },
                success: function(response) {
                    // Memasukkan hasil tabel rincian menu ke dalam modal
                    $('#isiDetailTransaksi').html(response);
                },
                error: function() {
                    $('#isiDetailTransaksi').html('<div class="p-4 text-center text-danger">Gagal menghubungi server.</div>');
                }
            });
        });
    });
</script>
</body>
</html>
</body>
</html>