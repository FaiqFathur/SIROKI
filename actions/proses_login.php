<?php
session_start();
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username']; // Bisa username atau email
    $password = $_POST['password'];

    // Cari user berdasarkan username atau email
    $stmt = $pdo->prepare("SELECT * FROM pegawai WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    // Verifikasi user, password, DAN status verifikasi
    if ($user && password_verify($password, $user['password'])) {
        // Cek apakah akun sudah diverifikasi
        if ($user['is_verified']) {
            // Login berhasil
            $_SESSION['user_id'] = $user['id_pegawai'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['jabatan'];
            
            // Arahkan ke dashboard atau halaman utama (buat file ini nanti)
            // Arahkan berdasarkan role
            if ($user['jabatan'] == 'Koki') {
                header("Location: ../kitchen.php");
            } 
            elseif ($user['jabatan'] == 'Pelayan'){
                header("Location: ../pelayan-dashboard.php"); // Untuk role lain
            }
            elseif ($user['jabatan'] == 'Owner'){
                header("Location: ../owner-dashboard.php"); // Untuk role lain
            }
            exit();
        } else {
            // Akun ada tapi belum diverifikasi
            $_SESSION['email_untuk_verifikasi'] = $user['email']; // Siapkan untuk verifikasi ulang
            header("Location: ../index.php?error=not_verified"); 
            exit();
        }
    } else {
        // Login gagal (username/password salah)
        header("Location: ../index.php?error=invalid_credentials");
        exit();
    }
}
?>