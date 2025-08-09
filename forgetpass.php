<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - SIROKI</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/login-style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <img src="assets/images/logo-ijo-nobg.png" alt="Logo SIROKI" class="logo">
            
            <h2 class="label_sign_in">Forget Your Password?</h2>
            <p class="subtitle">No worries, we'll send you reset instructions</p>
            
            <form action="actions/proses_forgetpass.php" method="POST">
                
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="e.g. Doni" required>
                </div>
                
                <div class="input-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="e.g. owner.doni@gmail.com" required>
                </div>
                
                <div class="form-actions-verification">
                    <a href="index.php" class="btn-back">&larr; Back</a>
                    <button type="submit" class="btn-next">Next &rarr;</button>
                </div>
                
            </form>
        </div>
    </div>
</body>
</html>