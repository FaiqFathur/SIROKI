<?php
session_start();
date_default_timezone_set('Asia/Jakarta'); 
require '../config/database.php';

// Penting: Pastikan Anda sudah memiliki fungsi untuk mengirim email.
// Akan lebih baik jika fungsi ini ada di file terpisah (misal: helpers/email_helper.php)
// lalu di-require di sini dan di proses_forgetpass.php agar tidak duplikat kode.
require '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function kirim_email_reset($email_penerima, $nama_penerima, $kode_reset) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'siroki.resto@gmail.com';
        $mail->Password   = 'bhnu rigp axxd msid'; // Gunakan App Password Anda
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->setFrom('siroki.resto@gmail.com', 'SIROKI');
        $mail->addAddress($email_penerima, $nama_penerima);
        $mail->isHTML(true);
        $mail->Subject = 'Kode Reset Password Baru Akun SIROKI';
        $mail->Body    = "Halo <b>$nama_penerima</b>,<br><br>Berikut adalah kode reset password baru Anda:<br><br><h1><b>$kode_reset</b></h1><br>Kode ini hanya berlaku selama 15 menit.<br>Salam,<br>Tim SIROKI";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
// Akhir dari fungsi email


// Pastikan ada sesi email untuk di-reset
if (!isset($_SESSION['email_untuk_reset'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid.']);
    exit();
}

$email = $_SESSION['email_untuk_reset'];

// Dapatkan nama pengguna dari database
$user_stmt = $pdo->prepare("SELECT nama_pegawai FROM pegawai WHERE email = ?");
$user_stmt->execute([$email]);
$user = $user_stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Pengguna tidak ditemukan.']);
    exit();
}

// Buat token baru dan waktu kedaluwarsa baru
$new_reset_code = rand(100000, 999999);
$new_expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

// Update database dengan token baru
$update_stmt = $pdo->prepare("UPDATE pegawai SET reset_token = ?, reset_token_expires_at = ? WHERE email = ?");
$update_stmt->execute([$new_reset_code, $new_expires_at, $email]);

// Kirim email baru
if (kirim_email_reset($email, $user['nama_pegawai'], $new_reset_code)) {
    // Jika berhasil, kirim respon sukses dalam format JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Kode baru telah berhasil dikirim.']);
} else {
    // Jika gagal, kirim respon error dalam format JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Gagal mengirim email.']);
}
?>