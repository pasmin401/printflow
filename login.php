<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if (login($email, $pass)) {
        header('Location: index.php'); exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — PrintFlow</title>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <img src="assets/images/logo.svg" alt="CSM Printing" style="max: width 140px;px;height: 140px;PX;display:block;margin:0 auto;">
        
        </div>
    
        <h2>CSM Printflow <p>Welcome back</p></h2>
        <p>Sign in to manage your print orders</p>

        <?php if ($error): ?>
        <div class="login-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="admin@printflow.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:4px;">Sign In →</button>
        </form>
        <div class="register-link" style="text-align:center; margin-top:16px;">
    Belum punya akun? <a href="register.php">Daftar sekarang</a>
</div>
        <p style="text-align:center;margin-top:20px;font-size:12px;color:var(--text-muted);">
            Demo: admin@printflow.com / password
        </p>
    </div>
</div>
</body>
</html>
