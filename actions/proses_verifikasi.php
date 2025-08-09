<?php
session_start();
require '../config/database.php';

// Pastikan pengguna datang dari proses sebelumnya
if (!isset($_SESSION['email_untuk_verifikasi']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

// Gabungkan 6 input kode menjadi satu string
$input_code = implode('', $_POST['code']);
$email = $_SESSION['email_untuk_verifikasi'];

// Query untuk mencocokkan email dan kode verifikasi
$sql = "SELECT * FROM pegawai WHERE email = ? AND verification_code = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email, $input_code]);
$user = $stmt->fetch();

if ($user) {
    // Jika kode benar, update status verifikasi pengguna
    $update_sql = "UPDATE pegawai SET is_verified = TRUE, verification_code = NULL WHERE email = ?";
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->execute([$email]);

    // Hapus session dan arahkan ke login dengan pesan sukses
    unset($_SESSION['email_untuk_verifikasi']);
    unset($_SESSION['kode_verifikasi_untuk_testing']);
    header('Location: ../congrats.php'); // <-- UBAH BARIS INI
    exit();
} else {
    // Jika kode salah, kembalikan ke halaman verifikasi dengan pesan error
    header('Location: ../verification.php?error=invalid_code');
    exit();
}
?>