<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        header("Location: index.php?error=Harap+isi+semua+field");
        exit();
    }

    $stmt = mysqli_prepare($conn, "SELECT id_user, nama, username, password, role FROM user WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        // Gunakan password_verify jika password di-hash dengan password_hash()
        // Jika password plaintext, gunakan: $row['password'] === $password
        $valid = password_verify($password, $row['password']);

        // Fallback untuk password plaintext (development)
        if (!$valid && $row['password'] === $password) {
            $valid = true;
        }

        if ($valid) {
            $_SESSION['id_user']  = $row['id_user'];
            $_SESSION['nama']     = $row['nama'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role']     = $row['role'];

            if ($row['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: penyewa/dashboard.php");
            }
            exit();
        } else {
            header("Location: index.php?error=Username+atau+password+salah");
            exit();
        }
    } else {
        header("Location: index.php?error=Username+atau+password+salah");
        exit();
    }

    mysqli_stmt_close($stmt);
} else {
    header("Location: index.php");
    exit();
}
?>