<?php
include 'koneksi.php';
session_start();

//PROTEKSI HALAMAN LOGIN//
//Jika user sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['role'])) {
    header("Location: dashboard.php");
    exit();
}

$error_message = "";
$user_input = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_input = $_POST['username'];

    //Sanitasi input untuk mencegah SQL Injection
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = mysqli_real_escape_string($conn, $_POST['password']);

    //Query ke tabel tb_user sesuai struktur database Anda
    $query = "SELECT * FROM tb_user WHERE username='$user' AND password='$pass'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        //MENYIMPAN DATA KE SESSION
        $_SESSION['id_user']      = $row['id_user'];
        $_SESSION['username']     = $row['username'];
        $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
        
        //Menggunakan strtoupper untuk memastikan pembandingan role nantinya (ADMIN/KASIR) konsisten
        $role_db = strtoupper($row['role']);
        $_SESSION['role'] = $role_db; 

        $login_success = true;
    } else {
        $error_message = "Username atau Password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GoEat System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #4884c0 0%, #2f577f 100%);
            height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0;
        }
        .login-card {
            background: white; padding: 2.5rem; border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); width: 100%; max-width: 420px; text-align: center;
        }
        .brand-logo { font-size: 2.8rem; font-weight: 800; color: #4884c0; margin-bottom: 0.2rem; }
        .form-control { border-radius: 12px; padding: 12px 15px; margin-bottom: 1rem; border: 1px solid #4884c0; }
        .form-control:focus { border-color: #4884c0; box-shadow: 0 0 0 0.25rem rgba(230, 126, 34, 0.2); }
        .btn-primary-goeat { 
            background-color: #4884c0; color: white; border-radius: 12px; 
            width: 100%; padding: 14px; font-weight: 700; border: none; 
            text-transform: uppercase; transition: 0.3s; 
        }
        .btn-primary-goeat:hover { background-color: #4884c0; transform: translateY(-2px); }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-logo mb-4"><i class="bi bi-stars me-2">Go Eat</i></div>
    <!-- <p class="text-muted small">Silakan login untuk mengelola outlet Anda</p> -->
    
    <form method="POST" action="">
        <div class="text-start">
            <label class="fw-bold mb-1">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username" 
                required autocomplete="off" value="<?= htmlspecialchars($user_input); ?>">
        </div>
        <div class="text-start">
            <label class="fw-bold mb-1">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-primary-goeat mt-2">LOGIN</button>
    </form>
    <div class="footer-text mt-4 small text-muted">&copy; 2026 GoEat Management System.</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if (isset($login_success)) : ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: 'Selamat datang, <?= $_SESSION['nama_lengkap']; ?> (<?= $_SESSION['role']; ?>)',
        timer: 1500,
        showConfirmButton: false
    }).then(() => {
        window.location.href = 'dashboard.php';
    });
</script>
<?php endif; ?>

<?php if ($error_message !== "") : ?>
<script>
    Swal.fire({
        icon: 'error',
        title: 'Login Gagal',
        text: '<?= $error_message; ?>',
        confirmButtonColor: '#4884c0'
    });
</script>
<?php endif; ?>

</body>
</html>