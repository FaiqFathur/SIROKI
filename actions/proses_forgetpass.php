<?php
session_start();
date_default_timezone_set('Asia/Jakarta'); 
require '../config/database.php';
require '../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Anda bisa memindahkan fungsi ini ke file terpisah agar lebih rapi
function kirim_email_reset($email_penerima, $nama_penerima, $kode_reset) {
    $mail = new PHPMailer(true);

    try {
        // Pengaturan Server SMTP Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'siroki.resto@gmail.com'; // <-- GANTI DENGAN ALAMAT EMAIL GMAIL ANDA
        $mail->Password   = 'bhnu rigp axxd msid';    // <-- GANTI DENGAN 16 KARAKTER APP PASSWORD ANDA
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        // Pengaturan Pengirim dan Penerima
        $mail->setFrom('siroki.resto@gmail.com', 'SIROKI'); // <-- GANTI DENGAN EMAIL DAN NAMA ANDA
        $mail->addAddress($email_penerima, $nama_penerima);

        // Konten Email
        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi Reset Password Akun SIROKI';
        $mail->Body    = "Halo <b>$nama_penerima</b>,<br><br>Gunakan kode berikut untuk memverifikasi akun Anda:<br><br><h1><b>$kode_reset</b></h1><br>Salam,<br>Tim SIROKI";
        $mail->AltBody = "Kode verifikasi Anda adalah: $kode_reset";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Jika email gagal dikirim, catat error (untuk debugging)
        // echo "Pesan tidak dapat dikirim. Mailer Error: {$mail->ErrorInfo}";
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $username = $_POST['username'];

    // Cari pengguna berdasarkan email dan username
    $stmt = $pdo->prepare("SELECT * FROM pegawai WHERE email = ? AND username = ?");
    $stmt->execute([$email, $username]);
    $user = $stmt->fetch();

    if ($user) {
        // Jika pengguna ditemukan, buat token dan waktu kedaluwarsa
        $reset_code = rand(100000, 999999);
        $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Simpan token dan waktu kedaluwarsa ke database
        $update_stmt = $pdo->prepare("UPDATE pegawai SET reset_token = ?, reset_token_expires_at = ? WHERE email = ?");
        $update_stmt->execute([$reset_code, $expires_at, $email]);

        // Kirim email (gunakan fungsi kirim email Anda)
        if (kirim_email_reset($email, $user['nama_pegawai'], $reset_code)) { // Ganti dengan: kirim_email_reset($email, $user['nama_pegawai'], $reset_code)
            $_SESSION['email_untuk_reset'] = $email;
            header('Location: ../verification_forgetpass.php');
            exit();
        } else {
            header('Location: ../forgetpass.php?error=email_failed');
            exit();
        }
    } else {
        header('Location: ../forgetpass.php?error=user_not_found');
        exit();
    }
}
?>