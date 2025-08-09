<?php
session_start();
require '../config/database.php';

// Memuat autoloader dari Composer
require '../vendor/autoload.php';

// Menggunakan class PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Fungsi untuk mengirim email verifikasi
function kirim_email_verifikasi($email_penerima, $nama_penerima, $kode_verifikasi) {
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
        $mail->Subject = 'Kode Verifikasi Pendaftaran Akun SIROKI';
        $mail->Body    = "Halo <b>$nama_penerima</b>,<br><br>Terima kasih telah mendaftar. Gunakan kode berikut untuk memverifikasi akun Anda:<br><br><h1><b>$kode_verifikasi</b></h1><br>Salam,<br>Tim SIROKI";
        $mail->AltBody = "Kode verifikasi Anda adalah: $kode_verifikasi";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Jika email gagal dikirim, catat error (untuk debugging)
        // echo "Pesan tidak dapat dikirim. Mailer Error: {$mail->ErrorInfo}";
        return false;
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $nomor_telepon = $_POST['nomor_telepon'];
    $jabatan = $_POST['jabatan'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        header("Location: ../signup.php?error=password_mismatch");
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $verification_code = rand(100000, 999999);
    
    $sql = "INSERT INTO pegawai (id_pegawai, nama_pegawai, email, username, jabatan, nomor_telepon, password, verification_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);

    try {
        $id_pegawai = "PG" . rand(100, 999);
                
        $stmt->execute([$id_pegawai, $nama_lengkap, $email, $username, $jabatan, $nomor_telepon, $hashed_password, $verification_code]);

        // Kirim email verifikasi
        if (kirim_email_verifikasi($email, $nama_lengkap, $verification_code)) {
            // Jika email berhasil dikirim, simpan email ke session dan redirect
            $_SESSION['email_untuk_verifikasi'] = $email;
            header("Location: ../verification.php");
            exit();
        } else {
            // Jika email gagal dikirim
            header("Location: ../signup.php?error=email_failed");
            exit();
        }

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            header("Location: ../signup.php?error=user_exists");
        } else {
            header("Location: ../signup.php?error=db_error");
        }
        exit();
    }
}
?>