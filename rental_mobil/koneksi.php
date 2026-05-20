<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '@Murot175');
define('DB_NAME', 'rental_mobil');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");
?>