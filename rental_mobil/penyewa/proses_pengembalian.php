<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'penyewa') {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: riwayat.php");
    exit();
}

require_once '../koneksi.php';

$id_user = (int) $_SESSION['id_user'];
$id_sewa = (int) $_POST['id_sewa'];

if (!$id_sewa) {
    header("Location: riwayat.php?err=" . urlencode("Data tidak valid."));
    exit();
}

// Ambil data penyewaan + pastikan milik user ini + belum dikembalikan
$stmt = mysqli_prepare($conn,
    "SELECT p.id_sewa, p.id_mobil, p.jumlah_sewa, p.status, m.nama_mobil
     FROM penyewaan p
     JOIN mobil m ON p.id_mobil = m.id_mobil
     WHERE p.id_sewa = ? AND p.id_user = ?
     LIMIT 1"
);

if (!$stmt) {
    header("Location: riwayat.php?err=" . urlencode("Terjadi kesalahan sistem."));
    exit();
}

mysqli_stmt_bind_param($stmt, 'ii', $id_sewa, $id_user);
mysqli_stmt_execute($stmt);
$sewa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$sewa) {
    header("Location: riwayat.php?err=" . urlencode("Data sewa tidak ditemukan."));
    exit();
}

if ($sewa['status'] === 'dikembalikan') {
    header("Location: riwayat.php?err=" . urlencode("Kendaraan ini sudah dikembalikan sebelumnya."));
    exit();
}

// Transaksi: update status + kembalikan stok
mysqli_begin_transaction($conn);

try {
    $tanggal_kembali = date('Y-m-d');

    // 1. Update status penyewaan → dikembalikan
    $stmt_upd = mysqli_prepare($conn,
        "UPDATE penyewaan SET status = 'dikembalikan', tanggal_kembali = ? WHERE id_sewa = ?"
    );

    if (!$stmt_upd) throw new Exception("Prepare update gagal: " . mysqli_error($conn));

    mysqli_stmt_bind_param($stmt_upd, 'si', $tanggal_kembali, $id_sewa);

    if (!mysqli_stmt_execute($stmt_upd)) throw new Exception("Execute update gagal: " . mysqli_stmt_error($stmt_upd));
    mysqli_stmt_close($stmt_upd);

    // 2. Tambah kembali stok mobil
    $stmt_stok = mysqli_prepare($conn,
        "UPDATE mobil SET jumlah = jumlah + ? WHERE id_mobil = ?"
    );

    if (!$stmt_stok) throw new Exception("Prepare stok gagal: " . mysqli_error($conn));

    mysqli_stmt_bind_param($stmt_stok, 'ii', $sewa['jumlah_sewa'], $sewa['id_mobil']);

    if (!mysqli_stmt_execute($stmt_stok)) throw new Exception("Execute stok gagal: " . mysqli_stmt_error($stmt_stok));
    mysqli_stmt_close($stmt_stok);

    mysqli_commit($conn);

    $pesan = "Pengembalian " . $sewa['nama_mobil'] . " berhasil! Stok telah bertambah " . $sewa['jumlah_sewa'] . " unit.";
    header("Location: riwayat.php?msg=" . urlencode($pesan));
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log("[proses_pengembalian] " . $e->getMessage());
    header("Location: riwayat.php?err=" . urlencode("Terjadi kesalahan: " . $e->getMessage()));
    exit();
}