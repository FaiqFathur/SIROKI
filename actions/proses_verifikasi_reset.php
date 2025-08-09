<?php
session_start();
date_default_timezone_set('Asia/Jakarta'); 
require '../config/database.php';

// Pastikan pengguna datang dari proses sebelumnya
if (!isset($_SESSION['email_untuk_reset']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgetpass.php');
    exit();
}

// Gabungkan 6 input kode menjadi satu string
$input_code = implode('', $_POST['code']);
$email = $_SESSION['email_untuk_reset'];

// Query untuk mencocokkan email dan kode verifikasi
$sql = "SELECT * FROM pegawai WHERE email = ? AND reset_token = ? AND reset_token_expires_at > NOW()";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email, $input_code]);
$user = $stmt->fetch();

if ($user) {
    // Hapus session dan arahkan ke login dengan pesan sukses
    $_SESSION['reset_verification_success'] = true; 
    header('Location: ../setup_newpass.php'); // <-- UBAH BARIS INI
    exit();
} else {
    // Jika kode salah, kembalikan ke halaman verifikasi dengan pesan error
    header('Location: ../verification_forgetpass.php?error=invalid_code');
    exit();
}
?>