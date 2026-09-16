<?php
include 'koneksi.php';
session_start();

//Validasi Keamanan: Pastikan user sudah login
//Menggunakan 'id_user' sesuai kebutuhan file simpan
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

//Definisi Variabel Login
$role_logged = $_SESSION['role']; 
$username_logged = $_SESSION['username'];
$id_user_logged = $_SESSION['id_user'];

//Ambil data menu dari database
//$query_menu = mysqli_query($conn, "SELECT * FROM tb_menu ORDER BY nama_menu ASC");
$query_menu = mysqli_query($conn, "SELECT * FROM tb_menu WHERE status_menu = 'Aktif' AND stok_menu > 0");


//Logika Kode Invoice Otomatis (INV + my + urutan)
//Format Prefix: INV + Bulan(2 digit) + Tahun(2 digit)
$bulan_tahun = date('my'); //Hasil: 0426
$prefix = "INV" . $bulan_tahun; //Hasil: INV0426

//Cari nomor urut terakhir di bulan & tahun yang sama
$query_invoice = mysqli_query($conn, "SELECT kode_invoice FROM tb_transaksi 
                                      WHERE kode_invoice LIKE '$prefix%' 
                                      ORDER BY kode_invoice DESC LIMIT 1");

$data_invoice = mysqli_fetch_assoc($query_invoice);

if ($data_invoice) {
    $last_invoice = $data_invoice['kode_invoice'];
    
    //Prefix 'INVMMYY' panjang  7 karakter. 
    //Ambil angka setelah karakter ke-7 (index 7)
    $last_number = (int)substr($last_invoice, 7); 
    $new_number = $last_number + 1;
} else {
    $new_number = 1;
}

//Gabungkan menjadi INV0426 + 001 (total 10 karakter)
$kode_invoice = $prefix . str_pad($new_number, 3, "0", STR_PAD_LEFT);
//Gunakan $kode_invoice ini untuk INSERT ke database

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Penjualan - GoEat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --goeat-blue: #0000FF; --goeat-dark: #2c3e50; }
        body { background-color: #f1f3f5; font-family: 'Segoe UI', sans-serif; font-size: 20px;}
        /* .navbar { background-color: var(--goeat-dark) !important; box-shadow: 0 2px 10px rgba(0,0,0,0.1); } */
        .product-card { cursor: pointer; transition: 0.3s; border: none; border-radius: 15px; overflow: hidden; height: 100%; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .img-container {height: 300px; background-color: #f8f9fa; overflow: hidden; display: flex; align-items: center; justify-content: center;}
        .img-container img {width: 100%; height: 100%; object-fit: cover;}
        /* .img-container { height: 140px; overflow: hidden; background: #eee; }
        .img-container img { width: 100%; height: 100%; object-fit: cover; } */
        .cart-container { position: sticky; top: 90px; height: calc(100vh - 120px); display: flex; flex-direction: column; border-radius: 20px; border: none; }
        #cart-items { overflow-y: auto; flex-grow: 1; margin-bottom: 15px; }
        .btn-pay { background-color: var(--goeat-blue); color: white; border: none; transition: 0.3s; }
        .btn-pay:hover { background-color: #2f577f;; color: white; }
        .qty-control { background: #fff; border: 1px solid #dee2e6; border-radius: 8px; display: flex; align-items: center; }
        .text-blue { color: var(--goeat-blue); }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container-fluid mt-2">
    <div class="row g-3">
        <!-- KOLOM KIRI: DAFTAR MENU -->
        <div class="col-12 col-lg-8 col-xl-9">
            <!-- Header & Search Box Responsif -->
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                <h4 class="fw-bold mb-0"><i class="bi bi-card-list me-2"></i>Menu GoEat</h4>
                <div class="search-wrapper" style="max-width: 300px; width: 100%;">
                    <input type="text" id="searchMenu" class="form-control shadow-sm" placeholder="Pencarian menu...">
                </div>
            </div>

            <!-- Grid Produk Responsif -->
            <div class="row g-2 g-md-3" id="menu-container">
                <?php 
                if (mysqli_num_rows($query_menu) > 0): 
                    while($menu = mysqli_fetch_assoc($query_menu)): 
                ?>
                    <!-- 
                        col-6       : 2 kartu per baris di layar HP
                        col-sm-4    : 3 kartu per baris di HP besar / Tablet kecil
                        col-md-3    : 4 kartu per baris di Tablet / Laptop sedang
                        col-xl-2    : 6 kartu per baris di Monitor Layar Lebar
                    -->
                    <div class="col-6 col-sm-4 col-md-3 col-xl-2 menu-item mb-2" data-nama="<?= strtolower($menu['nama_menu']); ?>">
                        <div class="card product-card shadow-sm text-center border-0 h-100" 
                            style="cursor: pointer; border-radius: 12px; overflow: hidden;"
                            onclick="addToCart(<?= $menu['id_menu']; ?>, '<?= addslashes($menu['nama_menu']); ?>', <?= $menu['harga_jual']; ?>)">
                            
                            <div class="img-wrapper position-relative bg-light overflow-hidden" style="height: 150px;">
                                <?php 
                                $path_foto = $menu['foto_menu'];
                                if(!empty($path_foto) && file_exists($path_foto)): 
                                ?>
                                    <img src="<?= $path_foto; ?>" class="w-100 h-100 object-fit-cover" alt="<?= $menu['nama_menu']; ?>">
                                <?php else: ?>
                                    <div class="w-100 h-100 bg-light d-flex flex-column align-items-center justify-content-center text-muted">
                                        <i class="bi bi-image-fill fs-2"></i>
                                        <small style="font-size: 0.65rem;">Tidak ada foto</small>
                                    </div>
                                <?php endif; ?>
                                
                                <span class="badge bg-dark position-absolute top-0 end-0 m-1" style="font-size: 0.65rem; opacity: 0.85;">
                                    <?= $menu['kategori']; ?>
                                </span>
                            </div>

                            <div class="card-body p-2 d-flex flex-column justify-content-between">
                                <h6 class="fw-bold text-dark mb-1" style="font-size: 1rem;" title="<?= $menu['nama_menu']; ?>">
                                    <?= $menu['nama_menu']; ?>
                                </h6>
                                <p class="text-success fw-bold mb-0" style="font-size: 0.85rem;">
                                    Rp <?= number_format($menu['harga_jual'], 0, ',', '.'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php 
                    endwhile; 
                else: 
                ?>
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="bi bi-box-sealer" style="font-size: 3rem;"></i>
                        <p class="mt-3 fw-bold">Opps! Tidak ada menu aktif.</p>
                        <p class="small">Pastikan status menu 'Aktif' dan stok tersedia di pengaturan produk.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- KOLOM KANAN: PESANAN AKTIF (KERANJANG) -->
        <div class="col-12 col-lg-4 col-xl-3">
            <div class="card cart-container shadow-sm text-center border-0 p-3 p-md-4 sticky-top" style="top: 80px;">
                <h5 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-receipt me-2"></i>Pesanan Aktif</h5>
                
                <div id="cart-items" style="max-height: 50vh; overflow-y: auto;"></div>

                <div class="border-top pt-3 mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-3 fw-bold fs-5">
                        <span>Total</span>
                        <span class="text-primary text-break" id="total-price">Rp 0</span>
                    </div>
                    <button class="btn btn-primary w-100 fw-bold py-3 mb-2 shadow-sm" onclick="openPaymentModal()">
                        PROSES BAYAR (F10)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

    <div class="modal fade" id="modalBayar" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">Konfirmasi Pembayaran</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nomor Invoice</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-receipt"></i></span>
                            <input type="text" class="form-control fw-bold text-primary bg-light" 
                                id="modal-invoice" value="<?php echo $kode_invoice; ?>" readonly>
                        </div>
                    </div>
                    <div class="text-center mb-4 p-3 bg-light rounded-3">
                        <span class="text-muted small text-uppercase fw-bold">Total Tagihan</span>
                        <h1 class="fw-bold text-primary mb-0" id="modal-total-display">Rp 0</h1>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Metode Pembayaran</label>
                        <div class="row g-2">
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_cash" value="Cash" checked onchange="togglePaymentFields()">
                                <label class="btn btn-outline-primary w-100 py-2" for="pay_cash">
                                    <i class="bi bi-cash-stack d-block mb-1"></i> Cash
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_transfer" value="Transfer" onchange="togglePaymentFields()">
                                <label class="btn btn-outline-primary w-100 py-2" for="pay_transfer">
                                    <i class="bi bi-bank d-block mb-1"></i> Transfer
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_qris" value="QRIS" onchange="togglePaymentFields()">
                                <label class="btn btn-outline-primary w-100 py-2" for="pay_qris">
                                    <i class="bi bi-qr-code-scan d-block mb-1"></i> QRIS
                                </label>
                            </div>
                        </div>
                    </div>

                    <div id="cash-section">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Jumlah Uang Tunai</label>
                            <input type="text" class="form-control form-control-lg fw-bold" 
                                id="cash-amount" 
                                placeholder="Rp 0" 
                                oninput="formatAndCalculate()">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Kembalian</label>
                            <input type="text" class="form-control form-control-lg border-0 bg-light text-success fw-bold" id="change-amount" value="Rp 0" readonly>
                        </div>
                    </div>

                    <div id="non-cash-info" class="d-none mb-4">
                        <div class="card border-primary bg-light">
                            <div class="card-body p-3 text-center">
                                <div id="transfer-detail">
                                    <span class="text-muted small d-block mb-1">Silakan transfer ke:</span>
                                    <h5 class="fw-bold text-primary mb-1">BCA - GoEat</h5>
                                    <div class="bg-white py-2 rounded border border-primary-subtle mb-2">
                                        <h4 class="fw-bold mb-0" style="letter-spacing: 2px;">6871897406</h4>
                                    </div>
                                </div>

                                <div id="qris-detail" class="d-none">
                                    <span class="text-muted small d-block mb-2">Silakan Scan QRIS Berikut:</span>
                                    <div class="bg-white p-2 d-inline-block rounded border mb-2">
                                        <img src="uploads/QR/QR-Dana.png" alt="QRIS GoEat" style="width: 200px; height: 200px; object-fit: contain;">
                                    </div>
                                    <h6 class="fw-bold text-primary mt-1">Ahmad Ramadhani</h6>
                                </div>

                                <small class="text-danger fw-bold d-block mt-2">* Pastikan status pembayaran BERHASIL</small>
                                
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-success w-100 py-3 fw-bold shadow" onclick="finishTransaction()">
                        SIMPAN TRANSAKSI
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        let cart = [];
        let currentTotal = 0;

        function addToCart(id, name, price) {
            const index = cart.findIndex(item => item.id === id);
            if (index > -1) {
                cart[index].qty++;
            } else {
                cart.push({ id, name, price, qty: 1 });
            }
            renderCart();
        }

        function renderCart() {
            const container = document.getElementById('cart-items');
            if (cart.length === 0) {
                container.innerHTML = `<div class="text-center py-5 text-muted">Belum ada pesanan</div>`;
                updateTotal(0);
                return;
            }

            container.innerHTML = '';
            let total = 0;
            cart.forEach((item, i) => {
                const subtotal = item.price * item.qty;
                total += subtotal;
                container.innerHTML += `
                    <div class="card border-0 bg-light mb-2 p-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div style="width: 50%">
                                <h6 class="mb-0 fw-bold small">${item.name}</h6>
                                <small class="text-muted">Rp ${item.price.toLocaleString()}</small>
                            </div>
                            <div class="qty-control">
                                <button class="btn btn-sm" onclick="updateQty(${i}, -1)">-</button>
                                <span class="px-2 small">${item.qty}</span>
                                <button class="btn btn-sm" onclick="updateQty(${i}, 1)">+</button>
                            </div>
                            <div class="text-end" style="width: 25%">
                                <span class="small fw-bold">Rp ${subtotal.toLocaleString()}</span>
                            </div>
                        </div>
                    </div>`;
            });
            updateTotal(total);
        }

        function updateQty(index, change) {
            cart[index].qty += change;
            if (cart[index].qty < 1) cart.splice(index, 1);
            renderCart();
        }

        function updateTotal(total) {
            currentTotal = total;
            document.getElementById('total-price').innerText = 'Rp ' + total.toLocaleString();
            document.getElementById('modal-total-display').innerText = 'Rp ' + total.toLocaleString();
        }

        function openPaymentModal() {
    if(cart.length === 0) return Swal.fire('Oops!', 'Pilih menu dulu!', 'warning');
    
    // --- LOGIKA BARU: GENERATE INVOICE OTOMATIS ---
    const now = new Date();
    const day = String(now.getDate()).padStart(2, '0');
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const year = String(now.getFullYear()).slice(-2); // Ambil 2 digit tahun (26)
    const dateStr = day + month + year; // Hasil: 110326

    // Ambil ID terakhir dari database via PHP yang ditaruh di variabel global atau 
    // hitung berdasarkan jumlah baris di tabel transaksi jika memungkinkan.
    // Untuk solusi paling akurat, kita bisa biarkan PHP yang menentukan di simpan_transaksi.php.
    // Sebagai tampilan sementara di modal agar tidak stuck di 10:
    let lastId = parseInt(document.getElementById('modal-invoice').value.slice(-2)) || 0;
    if (lastId <= 10) lastId = 11; // Contoh paksa naik jika stuck
    
    //document.getElementById('modal-invoice').value = "INV" + dateStr + (lastId + 1);
    const invoiceTerbaru = "<?php echo $kode_invoice; ?>";
    document.getElementById('modal-invoice').value = invoiceTerbaru;
    // ----------------------------------------------

    // Reset modal ke Cash setiap kali dibuka
    document.getElementById('pay_cash').checked = true;
    document.getElementById('cash-amount').value = '';
    document.getElementById('change-amount').value = 'Rp 0';
    togglePaymentFields();
    
    new bootstrap.Modal(document.getElementById('modalBayar')).show();
}

        //Pemformatan uang secara real-time//
        function formatAndCalculate() {
    let input = document.getElementById('cash-amount');
    // 1. Ambil angka saja dari input (menghapus Rp dan titik)
    let value = input.value.replace(/\D/g, ''); 
    
    if (value !== "") {
        let numberValue = parseInt(value);
        
        // 2. Format ulang input agar tampil cantik: Rp 50.000
        input.value = 'Rp ' + numberValue.toLocaleString('id-ID');
        
        // 3. Jalankan kalkulasi kembalian secara otomatis
        calculateChange(numberValue);
    } else {
        input.value = '';
        calculateChange(0);
    }
}

function calculateChange(cashValue) {
    const changeDisplay = document.getElementById('change-amount');
    
    // Hitung selisih antara uang tunai dan total tagihan global
    const change = cashValue - currentTotal;
    
    if (cashValue === 0) {
        changeDisplay.value = 'Rp 0';
        changeDisplay.classList.remove('text-danger', 'text-success');
    } else if (change < 0) {
        // Tampilan jika uang kurang (seperti di gambar Anda)
        changeDisplay.value = 'Uang Kurang';
        changeDisplay.classList.add('text-danger');
        changeDisplay.classList.remove('text-success');
    } else {
        // Tampilan jika uang cukup/lebih
        changeDisplay.value = 'Rp ' + change.toLocaleString('id-ID');
        changeDisplay.classList.add('text-success');
        changeDisplay.classList.remove('text-danger');
    }
}

        // Fungsi Toggle Metode Pembayaran
        function togglePaymentFields() {
    const method = document.querySelector('input[name="payment_method"]:checked').value;
    const cashSection = document.getElementById('cash-section');
    const nonCashInfo = document.getElementById('non-cash-info');
    const transferDetail = document.getElementById('transfer-detail');
    const qrisDetail = document.getElementById('qris-detail');
    const cashInput = document.getElementById('cash-amount');

    // Reset Tampilan
    cashSection.classList.add('d-none');
    nonCashInfo.classList.add('d-none');
    transferDetail.classList.add('d-none');
    qrisDetail.classList.add('d-none');

    if (method === 'Cash') {
        cashSection.classList.remove('d-none');
        cashInput.value = ''; 
        calculateChange();
        setTimeout(() => cashInput.focus(), 500);
    } else {
        // Otomatis set uang pas untuk non-tunai
        cashInput.value = currentTotal;
        calculateChange();
        nonCashInfo.classList.remove('d-none');

        if (method === 'Transfer') {
            transferDetail.classList.remove('d-none');
        } else if (method === 'QRIS') {
            qrisDetail.classList.remove('d-none');
        }
    }
}

       function finishTransaction() {
    const methodElement = document.querySelector('input[name="payment_method"]:checked');
    const method = methodElement ? methodElement.value : 'Cash';
    
    const cashInput = document.getElementById('cash-amount').value;
    const rawValue = cashInput.replace(/\D/g, ''); 
    const cash = parseFloat(rawValue) || 0;
    
    // Ambil nomor invoice terbaru dari input modal
    const invoice = document.getElementById('modal-invoice').value;

    if (method === 'Cash' && cash < currentTotal) {
        return Swal.fire('Gagal!', 'Pembayaran kurang atau belum diisi.', 'error');
    }

    Swal.fire({
        title: 'Konfirmasi Transaksi',
        html: `No. Invoice: <b>${invoice}</b><br>Metode: <b>${method}</b><br>Total: <b>Rp ${currentTotal.toLocaleString()}</b>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Ya, Simpan!'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.showLoading();

            const payload = {
                kode_invoice: invoice,
                metode_pembayaran: method,
                total_harga: currentTotal,
                bayar: method === 'Cash' ? cash : currentTotal, // Jika non-cash, anggap bayar pas
                kembali: method === 'Cash' ? (cash - currentTotal) : 0,
                items: cart 
            };

            fetch('simpan_transaksi.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(res => {
                if(res.status === 'success') {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: `Transaksi ${invoice} Berhasil Disimpan!`,
                        icon: 'success'
                    }).then(() => {
                        location.reload(); // Refresh untuk memperbarui ID terakhir di PHP
                    });
                } else {
                    Swal.fire('Gagal!', res.message, 'error');
                }
            })
            .catch(err => {
                Swal.fire('Error!', 'Terjadi kesalahan sistem.', 'error');
            });
        }
    });
}   

        //Shortcut F10
        document.addEventListener('keydown', function(e) {
            if (e.key === "F10") {
                e.preventDefault();
                openPaymentModal();
            }
        });

        //Fitur Cari Menu
        document.getElementById('searchMenu').addEventListener('input', function(e) {
            const keyword = e.target.value.toLowerCase();
            document.querySelectorAll('.menu-item').forEach(item => {
                const nama = item.getAttribute('data-nama').toLowerCase();
                item.style.display = nama.includes(keyword) ? 'block' : 'none';
            });
        });
    </script>
</body>
</html>