<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

ensureSecurityColumns($conn);

$step      = 'email';
$error     = '';
$success   = '';
$email     = '';
$question1 = '';
$question2 = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stage = $_POST['stage'] ?? 'email';
    $email = clean($_POST['email'] ?? '');

    if ($stage === 'email') {
        if (empty($email)) {
            $error = 'Please enter your registered email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT security_question1, security_question2 FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$user) {
                $error = 'No account was found with that email.';
            } elseif (empty($user['security_question1']) || empty($user['security_question2'])) {
                $error = 'This account does not have security questions set up.';
            } else {
                $step      = 'questions';
                $question1 = $user['security_question1'];
                $question2 = $user['security_question2'];
            }
        }
    }

    if ($stage === 'questions') {
        $answer1 = clean($_POST['security_answer1'] ?? '');
        $answer2 = clean($_POST['security_answer2'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($email)) {
            $error = 'Please provide your email address.';
            $step  = 'questions';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
            $step  = 'questions';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT id, security_question1, security_question2, security_answer1, security_answer2 FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$user) {
                $error = 'No account was found with that email.';
                $step  = 'email';
            } elseif (empty($user['security_question1']) || empty($user['security_question2'])) {
                $error = 'This account does not have security questions set up.';
                $step  = 'email';
            } else {
                $question1 = $user['security_question1'];
                $question2 = $user['security_question2'];

                if (empty($answer1) || empty($answer2) || empty($password) || empty($confirm)) {
                    $error = 'All fields are required to reset your password.';
                    $step  = 'questions';
                } elseif (strlen($password) < 6) {
                    $error = 'Password must be at least 6 characters.';
                    $step  = 'questions';
                } elseif ($password !== $confirm) {
                    $error = 'Passwords do not match.';
                    $step  = 'questions';
                } elseif (!password_verify(strtolower(trim($answer1)), $user['security_answer1']) ||
                          !password_verify(strtolower(trim($answer2)), $user['security_answer2'])) {
                    $error = 'Security answers do not match our records.';
                    $step  = 'questions';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt2 = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt2, 'si', $passwordHash, $user['id']);
                    if (mysqli_stmt_execute($stmt2)) {
                        header('Location: login.php?reset=success');
                        exit;
                    } else {
                        $error = 'Unable to update password. Please try again later.';
                        $step = 'questions';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — MediBook</title>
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
    <h2>Forgot Password</h2>
    <p style="text-align:center; color:var(--text-muted); margin-bottom:28px; font-size:0.95rem">
        Recover your account using your security questions.
    </p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= $success ?><br><br>
            <a href="login.php" class="btn btn-primary btn-sm">Go to Login</a>
        </div>
    <?php elseif ($step === 'questions'): ?>
        <form method="POST" id="questionsForm" onsubmit="return validateReset()">
            <input type="hidden" name="stage" value="questions">
            <input type="hidden" name="email" value="<?= clean($email) ?>">

            <div class="form-group">
                <label>Security Question 1</label>
                <div class="readonly-field"><?= clean($question1) ?></div>
            </div>

            <div class="form-group">
                <label>Answer 1 *</label>
                <input type="text" name="security_answer1" id="r_a1"
                       placeholder="Enter answer 1"
                       value="<?= isset($_POST['security_answer1']) ? clean($_POST['security_answer1']) : '' ?>"
                       oninput="clearError('r_a1')">
                <div class="error-msg" id="r_a1-error"></div>
            </div>

            <div class="form-group">
                <label>Security Question 2</label>
                <div class="readonly-field"><?= clean($question2) ?></div>
            </div>

            <div class="form-group">
                <label>Answer 2 *</label>
                <input type="text" name="security_answer2" id="r_a2"
                       placeholder="Enter answer 2"
                       value="<?= isset($_POST['security_answer2']) ? clean($_POST['security_answer2']) : '' ?>"
                       oninput="clearError('r_a2')">
                <div class="error-msg" id="r_a2-error"></div>
            </div>

            <div class="form-group">
                <label>New Password *</label>
                <input type="password" name="password" id="r_password"
                       placeholder="Minimum 6 characters"
                       oninput="clearError('r_password')">
                <div class="error-msg" id="r_password-error"></div>
            </div>

            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" id="r_confirm"
                       placeholder="Re-enter password"
                       oninput="clearError('r_confirm')">
                <div class="error-msg" id="r_confirm-error"></div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="r_submitBtn">Reset Password →</button>
        </form>
    <?php else: ?>
        <form method="POST" id="emailForm" onsubmit="return validateEmail()">
            <input type="hidden" name="stage" value="email">

            <div class="form-group">
                <label>Email Address *</label>
                <input type="text" name="email" id="email"
                       placeholder="your@email.com"
                       value="<?= clean($email) ?>"
                       oninput="clearError('email')">
                <div class="error-msg" id="email-error"></div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="emailSubmitBtn">
                Continue →
            </button>
        </form>
    <?php endif; ?>

    <p class="form-footer">
        Remembered your password? <a href="login.php">Login here</a>
    </p>
</div>

<script>
function validateEmail() {
    var email = document.getElementById('email').value.trim();
    var pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email) {
        showError('email', '⚠️ Email is required.');
        return false;
    }
    if (!pattern.test(email)) {
        showError('email', '⚠️ Enter a valid email.');
        return false;
    }
    return true;
}

function validateReset() {
    var valid = true;
    var a1 = document.getElementById('r_a1').value.trim();
    var a2 = document.getElementById('r_a2').value.trim();
    var pass = document.getElementById('r_password').value;
    var conf = document.getElementById('r_confirm').value;

    if (!a1) { showError('r_a1', '⚠️ Answer 1 is required.'); valid = false; } else clearError('r_a1');
    if (!a2) { showError('r_a2', '⚠️ Answer 2 is required.'); valid = false; } else clearError('r_a2');
    if (!pass) { showError('r_password', '⚠️ Password is required.'); valid = false; }
    else if (pass.length < 6) { showError('r_password', '⚠️ Minimum 6 characters.'); valid = false; } else clearError('r_password');
    if (!conf) { showError('r_confirm', '⚠️ Confirm password is required.'); valid = false; }
    else if (pass !== conf) { showError('r_confirm', '⚠️ Passwords do not match.'); valid = false; } else clearError('r_confirm');
    if (!valid) { document.getElementById('r_submitBtn').classList.add('shake'); setTimeout(function(){ document.getElementById('r_submitBtn').classList.remove('shake'); }, 500); }
    return valid;
}

function showError(field, msg) {
    var input = document.getElementById(field);
    var error = document.getElementById(field + '-error');
    if (input) input.classList.add('input-error');
    if (error) {
        error.innerText = msg;
        error.style.display = 'block';
    }
}

function clearError(field) {
    var input = document.getElementById(field);
    var error = document.getElementById(field + '-error');
    if (input) {
        input.classList.remove('input-error');
        input.classList.add('input-success');
    }
    if (error) {
        error.style.display = 'none';
    }
}
</script>

</body>
</html>
