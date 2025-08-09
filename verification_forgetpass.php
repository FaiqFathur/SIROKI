<?php
session_start();
// Pastikan pengguna datang dari proses sebelumnya
if (!isset($_SESSION['email_untuk_reset'])) {
    header('Location: forgot_password.php');
    exit();
}
$email_pengguna = htmlspecialchars($_SESSION['email_untuk_reset']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verification - Forgot Password</title>
    <link rel="stylesheet" href="assets/css/login-style.css">
    </head>
<body>
    <div class="login-container">
        <div class="login-card">
            <img src="assets/images/logo-ijo-nobg.png" alt="Logo SIROKI" class="logo">
            <h2 class="label_sign_in">Verification Email</h2>
            <p class="subtitle">We sent a code to <br><strong><?= $email_pengguna ?></strong></p>
            
            <form action="actions/proses_verifikasi_reset.php" method="POST">
                
                <div class="input-group" style="text-align: center;">
                    <label for="code-1" style="text-align: center; display: block; width: 100%;">Enter Code</label>
                    <div class="verification-code-container">
                        <input type="text" id="code-1" name="code[]" class="verification-code-input" maxlength="1" required>
                        <input type="text" name="code[]" class="verification-code-input" maxlength="1" required>
                        <input type="text" name="code[]" class="verification-code-input" maxlength="1" required>
                        <input type="text" name="code[]" class="verification-code-input" maxlength="1" required>
                        <input type="text" name="code[]" class="verification-code-input" maxlength="1" required>
                        <input type="text" name="code[]" class="verification-code-input" maxlength="1" required>
                    </div>
                </div>

                <p class="resend-link">Didn't get a code? <a href="#" id='resendLink'>Click to resend</a></p>
                <p class="resend-link">Code expires in: <strong id="countdown">01:00</strong></p>
                <div class="form-actions-verification">
                    <a href="forgetpass.php" class="btn-back">&larr; Back</a>
                    <button type="submit" class="btn-next">Next &rarr;</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        // JavaScript untuk Countdown Timer
        let timeLeft = 120; // 1 menit dalam detik
        const countdownEl = document.getElementById('countdown');
        const timer = setInterval(() => {
            if (timeLeft <= 0) {
                clearInterval(timer);
                countdownEl.innerHTML = "Expired";
            } else {
                let minutes = Math.floor(timeLeft / 60);
                let seconds = timeLeft % 60;
                countdownEl.innerHTML = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }
            timeLeft -= 1;
        }, 1000);
    </script>
    <script src="assets/js/verification-script.js"></script> 
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const resendLink = document.getElementById('resendLink');
        
        resendLink.addEventListener('click', function(e) {
            e.preventDefault(); // Mencegah link melakukan navigasi

            // Beri feedback ke pengguna
            resendLink.textContent = 'Sending...';
            resendLink.style.pointerEvents = 'none'; // Matikan link sementara

            // Kirim permintaan ke backend menggunakan Fetch API (AJAX)
            fetch('actions/resend_code_reset.php', {
                method: 'POST',
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message); // Tampilkan notifikasi sukses
                    
                    // Reset timer ke 1 menit lagi (60 detik)
                    timeLeft = 120; 
                    
                    // Aktifkan kembali link
                    resendLink.textContent = 'Click to resend';
                    resendLink.style.pointerEvents = 'auto';
                } else {
                    alert('Error: ' + data.message); // Tampilkan notifikasi error
                    resendLink.textContent = 'Click to resend';
                    resendLink.style.pointerEvents = 'auto';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred.');
                resendLink.textContent = 'Click to resend';
                resendLink.style.pointerEvents = 'auto';
            });
        });
    });
    </script>

    
</body>
</html>