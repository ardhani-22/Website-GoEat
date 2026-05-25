<?php
// Pastikan session sudah dimulai sebelum mengakses $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//Ambil role dari session, jika tidak ada set default kosong agar tidak error
$role_logged = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #2f577f;">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold text-light fs-3" href="dashboard.php"><i class="bi bi-stars">GoEat</i></a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'dashboard.php' ? 'active fw-bold' : 'text-white' ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'transaksi.php' ? 'active fw-bold' : 'text-white' ?>" href="transaksi.php">
                        <i class="bi bi-cart"></i> Kasir
                    </a>
                </li>

                <?php if ($role_logged === 'ADMIN') : ?>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'produk.php' ? 'active fw-bold' : 'text-white' ?>" href="produk.php">
                        <i class="bi bi-egg-fried"></i> Produk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'inventori.php' ? 'active fw-bold' : 'text-white' ?>" href="inventori.php">
                        <i class="bi bi-box-seam"></i> Inventori
                    </a>
                </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'akun.php' ? 'active fw-bold' : 'text-white' ?>" href="akun.php">
                        <i class="bi bi-people"></i> Akun
                    </a>
                </li>

                <li class="nav-item ms-lg-3">
                    <a class="btn btn-danger px-3 rounded-pill" href="logout.php" onclick="return confirm('Apakah anda yakin ingin keluar?')">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>