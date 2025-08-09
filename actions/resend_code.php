<?php
session_start();
require '../config/database.php';

// Memuat fungsi untuk kirim email
// Saran: Sebaiknya fungsi kirim email ada di file terpisah agar tidak duplikat kode.
require '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function kirim_email_verifikasi($email_penerima, $nama_penerima, $kode_verifikasi) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'siroki.resto@gmail.com'; // Gunakan email Anda
        $mail->Password   = 'bhnu rigp axxd msid';    // Gunakan App Password Anda
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->setFrom('siroki.resto@gmail.com', 'SIROKI Restaurant');
        $mail->addAddress($email_penerima, $nama_penerima);
        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi Baru Akun SIROKI';
        $mail->Body    = "Halo <b>$nama_penerima</b>,<br><br>Berikut adalah kode verifikasi baru Anda:<br><br><h1><b>$kode_verifikasi</b></h1><br>Salam,<br>Tim SIROKI";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
// Akhir fungsi email

// Pastikan ada sesi email untuk diverifikasi ulang
if (!isset($_SESSION['email_untuk_verifikasi'])) {
    // Set header ke JSON dan kirim pesan error
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid atau telah berakhir.']);
    exit();
}

$email = $_SESSION['email_untuk_verifikasi'];

// Dapatkan nama pengguna dari database untuk personalisasi email
$user_stmt = $pdo->prepare("SELECT nama_pegawai FROM pegawai WHERE email = ?");
$user_stmt->execute([$email]);
$user = $user_stmt->fetch();

if (!$user) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Pengguna tidak ditemukan.']);
    exit();
}

// Buat kode verifikasi baru
$new_verification_code = rand(100000, 999999);

// Update database dengan kode baru
$update_stmt = $pdo->prepare("UPDATE pegawai SET verification_code = ? WHERE email = ?");
$update_stmt->execute([$new_verification_code, $email]);

// Kirim email yang berisi kode baru
if (kirim_email_verifikasi($email, $user['nama_pegawai'], $new_verification_code)) {
    // Jika berhasil, kirim respon sukses dalam format JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Kode verifikasi baru telah berhasil dikirim.']);
} else {
    // Jika gagal, kirim respon error dalam format JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Gagal mengirim email. Silakan coba lagi.']);
}
?>