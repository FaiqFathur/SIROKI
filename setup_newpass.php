<?php
session_start();
// Pastikan pengguna sudah melewati verifikasi reset
if (!isset($_SESSION['reset_verification_success'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Set Up New Password</title>
    <link rel="stylesheet" href="assets/css/login-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <img src="assets/images/logo-ijo-nobg.png" alt="Logo SIROKI" class="logo">
            <h2>Set Up New Password</h2>
            <p class="subtitle">Enter the new password to secure your account</p>
            <form action="actions/proses_setup_newpass.php" method="POST">
                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter Your Password" required>
                        <i class="fa-solid fa-eye-slash password-toggle-icon" id="togglePassword"></i>
                    </div>
                </div>
                <div class="input-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Enter Your Password" required>
                        <i class="fa-solid fa-eye-slash password-toggle-icon" id="toggleConfirmPassword"></i>
                    </div>
                </div>
                <button type="submit" class="btn-login" style="margin-top: 1rem;">Verify</button>
            </form>
        </div>
    </div>
    <script src="assets/js/signup-script.js"></script> 
</body>
</html>