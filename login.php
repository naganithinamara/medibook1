<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

ensureSecurityColumns($conn);

if (isLoggedIn()) {
    if (isAdmin())       { header("Location: http://localhost/medibook1/admin/index.php");      exit; }
    elseif (isDoctor())  { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
    else                 { header("Location: http://localhost/medibook1/dashboard.php");        exit; }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $role = loginUser($conn, $email, $password);
        if ($role === 'pending') {
            $error = "⏳ Your account is pending admin approval. Please wait.";
        } elseif ($role === 'rejected') {
            $error = "❌ Your registration was rejected. Please contact admin.";
        } elseif ($role === 'blocked') {
            $error = "🚫 Your account has been blocked. Please contact admin.";
        } elseif ($role) {
            if ($role === 'admin')       $redirect = 'admin/index.php';
            elseif ($role === 'doctor')  $redirect = 'doctor-dashboard.php';
            else                         $redirect = 'dashboard.php';
            header("Location: http://localhost/medibook1/" . $redirect);
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <div></div>
    <div class="nav-buttons">
        <a href="index.php" class="btn btn-dark btn-sm">← Home</a>
    </div>
</nav>

<div class="form-container">
    <h2>Welcome Back 👋</h2>
    <p style="text-align:center; color:var(--text-muted); margin-bottom:28px; font-size:0.875rem">Sign in to your MediBook account</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
        <div class="alert alert-success">✅ Your password has been reset successfully. Please login with your new password.</div>
    <?php endif; ?>

    <form method="POST" id="loginForm" onsubmit="return validateLogin()">

        <div class="form-group">
            <label>Email Address</label>
            <input type="text" name="email" id="email"
                   placeholder="your@email.com"
                   value="<?= isset($_POST['email']) ? clean($_POST['email']) : '' ?>"
                   oninput="clearError('email')">
            <div class="error-msg" id="email-error">⚠️ Please enter a valid email.</div>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" id="password"
                   placeholder="Enter your password"
                   oninput="clearError('password')">
            <div class="error-msg" id="password-error">⚠️ Password required.</div>
            <span onclick="togglePassword()" id="eyeIcon"
                  style="cursor:pointer; font-size:0.82rem; color:var(--primary);
                         margin-top:6px; display:inline-block; font-weight:600">
                👁️ Show Password
            </span>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Sign In →</button>
        <p style="text-align:center; margin-top:14px">
            <a href="forgot-password.php" class="form-link">Forgot password?</a>
        </p>
    </form>

    <p style="text-align:center; margin-top:20px; font-size:0.875rem; color:var(--text-muted)">
        Don't have an account?
    </p>
    <p class="form-footer"><a href="register.php" style="color:var(--primary); font-weight:600">Register here</a>
    </p>

    <div style="background:var(--dark4); border:1px solid var(--border); border-radius:8px;
                padding:16px; margin-top:20px; font-size:0.82rem; color:var(--text-muted)">
        <strong style="color:var(--text)">🧪 Demo Accounts:</strong><br><br>
        👨‍💼 Admin: admin@medibook.com / password<br>
        👤 User: rohit@gmail.com / 123456
    </div>
</div>

<script>
function validateLogin() {
    var isValid = true;
    var email = document.getElementById('email').value.trim();
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email) { showError('email', '⚠️ Email is required.'); isValid = false; }
    else if (!emailPattern.test(email)) { showError('email', '⚠️ Enter a valid email.'); isValid = false; }
    else clearError('email');

    var password = document.getElementById('password').value.trim();
    if (!password) { showError('password', '⚠️ Password is required.'); isValid = false; }
    else if (password.length < 4) { showError('password', '⚠️ Minimum 4 characters.'); isValid = false; }
    else clearError('password');
    return isValid;
}

function showError(field, msg) {
    var input = document.getElementById(field);
    var error = document.getElementById(field + '-error');
    input.classList.add('input-error');
    input.classList.remove('input-success');
    error.innerText = msg;
    error.style.display = 'block';
}

function clearError(field) {
    var input = document.getElementById(field);
    var error = document.getElementById(field + '-error');
    if (error) {
        input.classList.remove('input-error');
        input.classList.add('input-success');
        error.style.display = 'none';
    }
}

function togglePassword() {
    var pass = document.getElementById('password');
    var icon = document.getElementById('eyeIcon');
    if (pass.type === 'password') { pass.type = 'text'; icon.innerText = '🙈 Hide Password'; }
    else { pass.type = 'password'; icon.innerText = '👁️ Show Password'; }
}
</script>

</body>
</html>