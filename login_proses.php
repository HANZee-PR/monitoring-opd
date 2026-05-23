<?php
session_start();
require_once 'config/koneksi.php';

if (isset($_POST['submit_login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Cek kalau ada yang kosong
    if (empty($username) || empty($password)) {
        echo "<script>alert('Harap isi username dan password!'); window.location='login.php';</script>";
        exit();
    }

    // Cari user di database
    $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user) {
        // Cek kecocokan hash password
        if (password_verify($password, $user['password'])) {
            
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['nama']      = $user['nama_lengkap'];
            $_SESSION['role']      = $user['role'];

            if ($user['role'] === 'staff') {
                header("Location: dashboard_staff.php");
            } else if ($user['role'] === 'pimpinan') {
                header("Location: dashboard_pimpinan.php");
            }
            exit();

        } else {
            // JIKA PASSWORD SALAH
            echo "<script>alert('Akses Ditolak: Kata sandi salah!'); window.location='login.php';</script>";
            exit();
        }
    } else {
        // JIKA USERNAME TIDAK ADA DI DATABASE
        echo "<script>alert('Akses Ditolak: Username tidak terdaftar!'); window.location='login.php';</script>";
        exit();
    }
} else {
    // JIKA AKSES LANGSUNG TANPA TOMBOL
    header("Location: login.php");
    exit();
}
?>