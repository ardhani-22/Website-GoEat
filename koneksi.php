<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_goeat"; // Pastikan nama database sama persis dengan di phpMyAdmin

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>