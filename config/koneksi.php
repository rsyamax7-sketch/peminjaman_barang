<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "db_peminjaman_barang";

$conn = mysqli_connect($host, $username, $password, $database);

if (!mysqli_connect_errno()) {
    mysqli_set_charset($conn, "utf8mb4");
} else {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>