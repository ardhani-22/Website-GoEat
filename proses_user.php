<?php
include 'koneksi.php';
session_start();

// Mengambil nilai aksi baik dari POST (form) maupun GET (link hapus)
$aksi = isset($_REQUEST['aksi']) ? $_REQUEST['aksi'] : '';

// 1. PROSES TAMBAH USER
if ($aksi == 'tambah_user') {
    $id       = mysqli_real_escape_string($conn, $_POST['id_user']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $role     = $_POST['role'];

    // CEK APAKAH USERNAME SUDAH ADA
    $cek_user = mysqli_query($conn, "SELECT username FROM tb_user WHERE username = '$username'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        // Jika username sudah ada (Duplicate Entry), arahkan kembali dengan status error
        header("Location: akun.php?status=username_ada&user=" . $username);
        exit();
    } else {
        // JIKA BELUM ADA, JALANKAN INSERT
        // Menentukan kolom secara spesifik agar tidak bentrok dengan auto-increment jika ada
        $sql = "INSERT INTO tb_user (id_user, username, password, nama_lengkap, role) 
                VALUES ('$id', '$username', '$password', '$nama', '$role')";
        
        if (mysqli_query($conn, $sql)) {
            header("Location: akun.php?status=success_tambah");
        } else {
            header("Location: akun.php?status=error");
        }
    }
}

// 2. PROSES HAPUS USER
if ($aksi == 'hapus') {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    if (mysqli_query($conn, "DELETE FROM tb_user WHERE id_user = '$id'")) {
        header("Location: akun.php?status=success_hapus");
    } else {
        header("Location: akun.php?status=error");
    }
}

// 3. PROSES UPDATE PASSWORD SENDIRI
if ($aksi == 'update_pass') {
    $user     = $_SESSION['username'];
    $new_pass = mysqli_real_escape_string($conn, $_POST['new_pass']);
    
    $sql_update = "UPDATE tb_user SET password = '$new_pass' WHERE username = '$user'";
    
    if (mysqli_query($conn, $sql_update)) {
        header("Location: akun.php?status=pass_updated");
    } else {
        header("Location: akun.php?status=error");
    }
}
?>