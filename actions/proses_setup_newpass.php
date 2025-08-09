<?php
session_start();
require '../config/database.php';

if (!isset($_SESSION['reset_verification_success'], $_SESSION['email_untuk_reset']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

$password = $_POST['password'];
$confirm_password = $_POST['confirm_password'];
$email = $_SESSION['email_untuk_reset'];

if ($password !== $confirm_password) {
    header('Location: ../setup_newpass.php?error=password_mismatch');
    exit();
}

// Hash password baru
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Update password di database dan hapus token reset
$stmt = $pdo->prepare("UPDATE pegawai SET password = ?, reset_token = NULL, reset_token_expires_at = NULL WHERE email = ?");
$stmt->execute([$hashed_password, $email]);

// Hapus session dan arahkan ke login dengan pesan sukses
unset($_SESSION['email_untuk_reset']);
unset($_SESSION['reset_verification_success']);

header('Location: ../congrats_reset.php?success=password_reset');
exit();
?>