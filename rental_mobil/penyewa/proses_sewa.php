<?php
session_start();

// ─── Auth guard ────────────────────────────────────────
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'penyewa') {
    header("Location: ../index.php");
    exit();
}

// ─── Hanya terima POST ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

require_once '../koneksi.php';

// ─── Ambil & sanitasi input ────────────────────────────
$id_user         = (int) $_SESSION['id_user'];
$id_mobil        = (int) $_POST['id_mobil'];
$jumlah_sewa     = (int) $_POST['jumlah_sewa'];
$tanggal_sewa    = trim($_POST['tanggal_sewa']);
$tanggal_kembali = trim($_POST['tanggal_kembali']);

// ─── Validasi field wajib ──────────────────────────────
if (!$id_mobil || !$jumlah_sewa || !$tanggal_sewa || !$tanggal_kembali) {
    header("Location: dashboard.php?err=" . urlencode("Semua field harus diisi."));
    exit();
}

// ─── Validasi format tanggal ───────────────────────────
$tgl_sewa_obj    = DateTime::createFromFormat('Y-m-d', $tanggal_sewa);
$tgl_kembali_obj = DateTime::createFromFormat('Y-m-d', $tanggal_kembali);

if (!$tgl_sewa_obj || !$tgl_kembali_obj) {
    header("Location: dashboard.php?err=" . urlencode("Format tanggal tidak valid."));
    exit();
}

// ─── Validasi logika tanggal ───────────────────────────
$today = new DateTime(date('Y-m-d'));

if ($tgl_sewa_obj < $today) {
    header("Location: dashboard.php?err=" . urlencode("Tanggal sewa tidak boleh sebelum hari ini."));
    exit();
}

if ($tgl_kembali_obj <= $tgl_sewa_obj) {
    header("Location: dashboard.php?err=" . urlencode("Tanggal kembali harus setelah tanggal sewa."));
    exit();
}

// ─── Hitung durasi (untuk pesan sukses) ───────────────
$durasi = (int) $tgl_sewa_obj->diff($tgl_kembali_obj)->days;

// ─── Ambil data mobil dari DB ─────────────────────────
$stmt_cek = mysqli_prepare($conn, "SELECT nama_mobil, jumlah, harga_sewa FROM mobil WHERE id_mobil = ? LIMIT 1");
if (!$stmt_cek) {
    header("Location: dashboard.php?err=" . urlencode("Terjadi kesalahan sistem."));
    exit();
}
mysqli_stmt_bind_param($stmt_cek, 'i', $id_mobil);
mysqli_stmt_execute($stmt_cek);
$result = mysqli_stmt_get_result($stmt_cek);
$mobil  = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_cek);

if (!$mobil) {
    header("Location: dashboard.php?err=" . urlencode("Kendaraan tidak ditemukan."));
    exit();
}

// ─── Validasi stok ────────────────────────────────────
if ($jumlah_sewa < 1) {
    header("Location: dashboard.php?err=" . urlencode("Jumlah sewa minimal 1 unit."));
    exit();
}

if ($jumlah_sewa > (int) $mobil['jumlah']) {
    header("Location: dashboard.php?err=" . urlencode(
        "Stok tidak mencukupi. Tersedia: " . $mobil['jumlah'] . " unit."
    ));
    exit();
}

// ─── Transaksi: insert penyewaan + kurangi stok ───────
mysqli_begin_transaction($conn);

try {
    // 1. Insert ke tabel penyewaan
    //    Kolom sesuai struktur DB: id_sewa(auto), id_user, id_mobil, jumlah_sewa, tanggal_sewa
    //    tanggal_kembali disimpan juga (kolom ada di form, tambahkan jika kolom sudah ada)
    $stmt_sewa = mysqli_prepare($conn,
        "INSERT INTO penyewaan (id_user, id_mobil, jumlah_sewa, tanggal_sewa)
         VALUES (?, ?, ?, ?)"
    );

    if (!$stmt_sewa) {
        throw new Exception("Prepare sewa gagal: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt_sewa, 'iiis',
        $id_user,
        $id_mobil,
        $jumlah_sewa,
        $tanggal_sewa
    );

    if (!mysqli_stmt_execute($stmt_sewa)) {
        throw new Exception("Execute sewa gagal: " . mysqli_stmt_error($stmt_sewa));
    }

    mysqli_stmt_close($stmt_sewa);

    // 2. Kurangi stok mobil
    $stok_baru = (int) $mobil['jumlah'] - $jumlah_sewa;

    $stmt_stok = mysqli_prepare($conn,
        "UPDATE mobil SET jumlah = ? WHERE id_mobil = ?"
    );

    if (!$stmt_stok) {
        throw new Exception("Prepare stok gagal: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt_stok, 'ii', $stok_baru, $id_mobil);

    if (!mysqli_stmt_execute($stmt_stok)) {
        throw new Exception("Execute stok gagal: " . mysqli_stmt_error($stmt_stok));
    }

    mysqli_stmt_close($stmt_stok);

    // ─── Commit ───────────────────────────────────────
    mysqli_commit($conn);

    $nama_mobil  = $mobil['nama_mobil'];
    $total_harga = (int) $mobil['harga_sewa'] * $jumlah_sewa * $durasi;
    $total_fmt   = number_format($total_harga, 0, ',', '.');

    $pesan = "Sewa berhasil! {$nama_mobil} — {$jumlah_sewa} unit, {$durasi} hari. Total estimasi: Rp {$total_fmt}";
    header("Location: dashboard.php?msg=" . urlencode($pesan));
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log("[proses_sewa] " . $e->getMessage());

    header("Location: dashboard.php?err=" . urlencode("Terjadi kesalahan: " . $e->getMessage()));
    exit();
}