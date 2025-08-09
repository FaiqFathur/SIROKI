<!DOCTYPE html>
<html lang="id">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="utf-8" />
    <title>Employee Sign Up - SIROKI</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login-style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card login-card--wide">
            <img src="assets/images/logo-ijo-nobg.png" alt="Logo SIROKI" class="logo">
            
            <p class="label_sign_in" align='left'>Employee Sign Up</p>
            <p class="subtitle"align='left'>Get ready to eat smart sign up and explore the Siroki experience.</p>
            
            <form action="actions/proses_signup.php" method="POST">
                
                <div class="form-grid">
                    <div class="input-group">
                        <label for="nama_lengkap">Name</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="e.g. Budi Doremi" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="e.g. budi_koki" required>
                    </div>

                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="e.g. budi@siroki.com" required>
                    </div>

                    <div class="input-group">
                        <label for="nomor_telepon">Phone Number</label>
                        <input type="tel" id="nomor_telepon" name="nomor_telepon" placeholder="+62 812 3456 7890" required>
                    </div>

                    <div class="input-group">
                        <label for="jabatan">Jabatan</label>
                        <select id="jabatan" name="jabatan" class="input-group-select" required>
                            <option value="" disabled selected>Pilih jabatan...</option>
                            <option value="Kasir">Kasir</option>
                            <option value="Pelayan">Pelayan</option>
                            <option value="Koki">Koki</option>
                        </select>
                    </div>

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
                </div> <div class="form-actions">
                    <button type="submit" class="btn-next">Next &rarr;</button>
                </div>
                
            </form>
        </div>
    </div>

    <script src="assets/js/signup-script.js"></script> 
</body>
</html>