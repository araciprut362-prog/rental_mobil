<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
require_once '../koneksi.php';

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama     = trim($_POST['nama_mobil']);
    $jumlah   = (int)$_POST['jumlah'];
    $kondisi  = trim($_POST['kondisi']);
    $harga    = (int)$_POST['harga_sewa'];

    $stmt = mysqli_prepare($conn, "INSERT INTO mobil (nama_mobil, jumlah, kondisi, harga_sewa) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sisi", $nama, $jumlah, $kondisi, $harga);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: dashboard.php?msg=Mobil+berhasil+ditambahkan");
    } else {
        header("Location: dashboard.php?err=Gagal+menambahkan+mobil");
    }
    mysqli_stmt_close($stmt);

} elseif ($aksi === 'edit') {
    $id      = (int)$_POST['id_mobil'];
    $nama    = trim($_POST['nama_mobil']);
    $jumlah  = (int)$_POST['jumlah'];
    $kondisi = trim($_POST['kondisi']);
    $harga   = (int)$_POST['harga_sewa'];

    $stmt = mysqli_prepare($conn, "UPDATE mobil SET nama_mobil=?, jumlah=?, kondisi=?, harga_sewa=? WHERE id_mobil=?");
    mysqli_stmt_bind_param($stmt, "sisii", $nama, $jumlah, $kondisi, $harga, $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: dashboard.php?msg=Data+mobil+berhasil+diperbarui");
    } else {
        header("Location: dashboard.php?err=Gagal+memperbarui+data+mobil");
    }
    mysqli_stmt_close($stmt);

} elseif ($aksi === 'hapus') {
    $id = (int)$_POST['id_mobil'];

    $stmt = mysqli_prepare($conn, "DELETE FROM mobil WHERE id_mobil=?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: dashboard.php?msg=Mobil+berhasil+dihapus");
    } else {
        header("Location: dashboard.php?err=Gagal+menghapus+mobil");
    }
    mysqli_stmt_close($stmt);

} else {
    header("Location: dashboard.php");
}
exit();
?>