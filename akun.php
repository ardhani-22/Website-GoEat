<?php
include 'koneksi.php';
session_start();

// Pastikan user sudah login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

// Definisikan variabel ini agar tidak muncul error "Undefined variable"
$role_logged = $_SESSION['role'];

// Ambil ID User Terakhir untuk Auto-Generate
$query_id = mysqli_query($conn, "SELECT id_user FROM tb_user ORDER BY id_user DESC LIMIT 1");
$data_id = mysqli_fetch_assoc($query_id);

if ($data_id) {
    $last_id = $data_id['id_user']; // Contoh: A002
    $number = (int)substr($last_id, 1); // Mengambil angka 002 -> 2
    $next_number = $number + 1;
    $new_id = "A" . str_pad($next_number, 3, "0", STR_PAD_LEFT); // Menjadi A003
} else {
    $new_id = "A001"; // Jika tabel masih kosong
}

$username_logged = $_SESSION['username'];
$role_logged = strtoupper($_SESSION['role']); 

// 2. Ambil data user yang sedang login untuk profil
$query_me = mysqli_query($conn, "SELECT * FROM tb_user WHERE username = '$username_logged'");
$user_me = mysqli_fetch_assoc($query_me);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya - GoEat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --goeat-orange: #e67e22; --goeat-dark: #2c3e50; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; font-size: 20px;}
        /* .navbar { background-color: var(--goeat-dark) !important; box-shadow: 0 2px 10px rgba(0,0,0,0.1); } */
        .card-custom { border-radius: 15px; border: none; }
        .card-profile { border-top: 5px solid var(--goeat-orange); }
        .avatar-circle { width: 80px; height: 80px; background: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container-fluid mt-2">
    <div class="row">
        <div class="col-md-5 mb-3">
            <div class="card border-0 shadow-lg overflow-hidden" style="border-radius: 15px;">
                <div class="bg-primary" style="height: 100px;"></div>
                
                <div class="card-body p-4 text-center" style="margin-top: -60px;">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white shadow-sm rounded-circle border border-4 border-white mb-3" 
                        style="width: 100px; height: 100px; font-size: 2.5rem; font-weight: bold; color: #0000FF;">
                        <?= strtoupper(substr($user_me['nama_lengkap'] ?: $user_me['username'], 0, 1)); ?>
                    </div>

                    <h4 class="fw-bold mb-1 text-dark">
                        <?= htmlspecialchars($user_me['nama_lengkap'] ?: $user_me['username']); ?>
                    </h4>
                    
                    <div class="mb-4">
                        <span class="badge rounded-pill <?= $role_logged == 'ADMIN' ? 'bg-dark text-light' : 'bg-light text-dark'; ?> px-3 py-2 shadow-sm">
                            <i class="bi bi-shield-check me-1"></i> <?= $role_logged; ?>
                        </span>
                    </div>
                    
                    <hr class="opacity-10">
                    
                    <form action="proses_user.php" method="POST" class="text-start mt-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary-subtle p-2 rounded-3 me-3">
                                <i class="bi bi-lock-fill text-primary"></i>
                            </div>
                            <h6 class="fw-bold m-0">Keamanan Akun</h6>
                        </div>
                        
                        <input type="hidden" name="aksi" value="update_pass">
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" class="form-control bg-light border-start-0" value="<?= $user_me['username']; ?>" readonly style="cursor: not-allowed;">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-key text-muted"></i></span>
                                <input type="password" name="new_pass" class="form-control border-start-0" placeholder="••••••••" required>
                            </div>
                            <div class="form-text mt-2" style="font-size: 0.75rem; line-height: 1.2;">
                                <i class="bi bi-info-circle me-1"></i> Gunakan minimal 6 karakter kombinasi angka dan huruf.
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm mt-2 rounded-3">
                            <i class="bi bi-check2-circle me-2"></i>UPDATE PASSWORD
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <?php if ($role_logged == 'ADMIN') : ?>
                <div class="card card-custom shadow-sm p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-people-fill me-2 text-primary"></i>Manajemen Tim</h4>
                    </div>
                    <p class="text-muted small">Daftarkan pengguna baru atau hapus akses pengguna dari sini.</p>
                    <hr>
                    
                    <form action="proses_user.php" method="POST" class="mb-4 p-3 bg-light rounded border">
                        <input type="hidden" name="aksi" value="tambah_user">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small fw-bold text-primary">ID User (Otomatis)</label>
                                <input type="text" name="id_user" class="form-control bg-secondary-subtle fw-bold" 
                                    value="<?= $new_id; ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small fw-bold">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control" placeholder="Nama Staf" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small fw-bold">Username</label>
                                <input type="text" name="username" class="form-control" placeholder="user123" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small fw-bold">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="small fw-bold">Role Akses</label>
                                <select name="role" class="form-select" required>
                                    <option value="KASIR">KASIR (Akses Terbatas)</option>
                                    <option value="ADMIN">ADMIN (Akses Penuh)</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">DAFTARKAN USER BARU</button>
                    </form>
                    <h6 class="fw-bold mb-3">Staf Terdaftar</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light small">
                                <tr>
                                    <th>NAMA</th>
                                    <th>ROLE</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <?php
                                $users = mysqli_query($conn, "SELECT * FROM tb_user");
                                while ($row = mysqli_fetch_assoc($users)) :
                                ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold d-block"><?= $row['nama_lengkap']; ?></span>
                                        <small class="text-muted">@<?= $row['username']; ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= $row['role'] == 'ADMIN' ? 'bg-dark' : 'bg-light text-dark border'; ?>">
                                            <?= $row['role']; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['username'] != $username_logged) : ?>
                                            <a href="proses_user.php?aksi=hapus&id=<?= $row['id_user']; ?>" class="btn btn-sm text-danger border-0" onclick="return confirm('Hapus user ini?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php else : ?>
                                            <span class="text-muted small italic">SAYA</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else : ?>
                <div class="card card-custom shadow-sm border-0 overflow-hidden">
                    <div class="bg-primary p-4 text-white text-center">
                        <i class="bi bi-info-circle display-5 mb-3 d-block"></i>
                        <h5 class="fw-bold">Mode Akses Terbatas</h5>
                        <p class="mb-0 opacity-75 small">Anda login sebagai staf operasional.</p>
                    </div>
                    <div class="card-body p-4 text-center">
                        <p class="text-muted">Halaman <strong>Manajemen Tim</strong> dinonaktifkan untuk peran Anda. Jika terdapat kesalahan data pada akun atau memerlukan penambahan rekan tim baru, silakan hubungi <strong>Administrator</strong>.</p>
                        <div class="d-grid">
                            <a href="dashboard.php" class="btn btn-outline-primary btn-sm rounded-pill">Kembali ke Dashboard</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Ambil parameter status dari URL
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    const user = urlParams.get('user');

    if (status === 'username_ada') {
        Swal.fire({
            icon: 'warning',
            title: 'Gagal Menambah User!',
            text: `Username "@${user}" sudah terdaftar. Gunakan username lain.`,
            confirmButtonColor: '#315e88'
        });
    } else if (status === 'success_tambah') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'User baru telah didaftarkan.',
            timer: 2000,
            showConfirmButton: false
        });
    } else if (status === 'success_hapus') {
        Swal.fire({
            icon: 'success',
            title: 'Terhapus!',
            text: 'Akses user telah dihapus.',
            timer: 2000,
            showConfirmButton: false
        });
    }
</script>
</body>
</html>