<?php
// Mulai session untuk bisa mengambil data email dari halaman sebelumnya
session_start();

// Ambil email dari session. Jika tidak ada, gunakan email contoh.
// Nantinya, halaman proses signup Anda yang akan mengisi session ini.
$email_pengguna = isset($_SESSION['email_untuk_verifikasi']) ? htmlspecialchars($_SESSION['email_untuk_verifikasi']) : "owner.doni@company.com";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="utf-8" />
    <title>Email Verification - SIROKI</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/login-style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <img src="assets/images/logo-ijo-nobg.png" alt="Logo SIROKI" class="logo">
            
            <h2 class="label_sign_in">Verification Email</h2>
            <p class="subtitle">We sent a code to <br><strong><?= $email_pengguna ?></strong></p>
            
            <form action="actions/proses_verifikasi.php" method="POST">
                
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

                <div class="form-actions-verification">
                    <a href="signup.php" class="btn-back">&larr; Back</a>
                    <button type="submit" class="btn-next">Next &rarr;</button>
                </div>
                
            </form>
        </div>
    </div>

    <script src="assets/js/verification-script.js"></script> 
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const resendLink = document.getElementById('resendLink');
        
        if (resendLink) {
            resendLink.addEventListener('click', function(e) {
                e.preventDefault(); // Mencegah link berpindah halaman

                // Beri feedback visual ke pengguna
                resendLink.textContent = 'Sending...';
                resendLink.style.pointerEvents = 'none'; // Menonaktifkan link untuk sementara

                // Kirim permintaan ke backend menggunakan Fetch API (AJAX)
                fetch('actions/resend_code.php', {
                    method: 'POST',
                })
                .then(response => response.json())
                .then(data => {
                    // Tampilkan pesan dari server (sukses atau gagal)
                    alert(data.message); 
                    
                    // Kembalikan link ke kondisi semula
                    resendLink.textContent = 'Click to resend';
                    resendLink.style.pointerEvents = 'auto';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan yang tidak terduga. Silakan coba lagi.');
                    resendLink.textContent = 'Click to resend';
                    resendLink.style.pointerEvents = 'auto';
                });
            });
        }
    });
    </script>
</body>
</html>