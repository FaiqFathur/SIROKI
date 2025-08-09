<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIROKI</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <link rel="stylesheet" href="assets/css/login-style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <img src="assets/images/logo-ijo-nobg.png" alt="Logo SIROKI" class="logo">
            
            <p align='left' class='label_sign_in'>Sign In</p>
            <p class="subtitle"align='left'>Get started now, enter your Email and Password to access your account</p>
            
            <form action="actions/proses_login.php" method="POST">
                
                <?php if(isset($_GET['error'])): ?>
                    <?php if($_GET['error'] == 'invalid_credentials'): ?>
                        <div class="alert-error">Username atau Password salah!</div>
                    <?php elseif($_GET['error'] == 'not_verified'): ?>
                        <div class="alert-error">Akun Anda belum diverifikasi. Silakan cek email Anda atau <a href="actions/resend_verification_code.php">kirim ulang kode</a>.</div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if(isset($_GET['success']) && $_GET['success'] == 'password_reset'): ?>
                    <div class="alert-success">Password Anda berhasil diubah. Silakan login.</div>
                <?php endif; ?>

                <div class="input-group">
                    <label for="username" >Email or Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username" required>
                </div>
                
                <div class="input-group">
                    <label for="password" >Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <i class="fa-solid fa-eye-slash" id="togglePassword"></i>
                    </div>
                </div>
                
                <div class="options">
                    <a href="forgetpass.php" class="forgot-password">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn-login">Login</button>
                
            </form>
            
            <p class="signup-link" align='left'>
                Don't have an account? <a href="signup.php">Sign Up</a>
            </p>
        </div>
    </div>

    <script src="assets/js/login-script.js"></script>
</body>
</html>