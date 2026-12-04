<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

ensureSecurityColumns($conn);

$securityQuestions = [
    'What is your mother\'s maiden name?',
    'What was the name of your first pet?',
    'What was the name of your first school?',
    'What is your favorite color?',
    'Which city were you born in?',
    'What was your childhood nickname?',
];

if (isLoggedIn()) {
    if (isDoctor())    { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
    elseif (isAdmin()) { header("Location: http://localhost/medibook1/admin/index.php");      exit; }
    else               { header("Location: http://localhost/medibook1/dashboard.php");        exit; }
}

$form    = $_GET['form'] ?? '';
$error   = '';
$success = '';

$specializations = getSpecializations($conn);

// ======= PATIENT REGISTRATION =======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['type'] ?? '') === 'patient') {
    $form     = 'patient';
    $name     = clean($_POST['name']             ?? '');
    $email    = clean($_POST['email']            ?? '');
    $phone    = clean($_POST['phone']            ?? '');
    $password = $_POST['password']               ?? '';
    $confirm  = $_POST['confirm_password']       ?? '';

    $sec_q1 = clean($_POST['security_question1'] ?? '');
    $sec_a1 = clean($_POST['security_answer1'] ?? '');
    $sec_q2 = clean($_POST['security_question2'] ?? '');
    $sec_a2 = clean($_POST['security_answer2'] ?? '');

    if (empty($name) || empty($email) || empty($password) || empty($sec_q1) || empty($sec_a1) || empty($sec_q2) || empty($sec_a2)) {
        $error = "Name, email, password and security questions are required.";
    } elseif ($sec_q1 === $sec_q2) {
        $error = "Please choose two different security questions.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($sec_a1) < 3 || strlen($sec_a2) < 3) {
        $error = "Security answers must be at least 3 characters.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "This email is already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ans1Hash = password_hash(strtolower(trim($sec_a1)), PASSWORD_DEFAULT);
            $ans2Hash = password_hash(strtolower(trim($sec_a2)), PASSWORD_DEFAULT);
            $stmt   = mysqli_prepare($conn,
                "INSERT INTO users (name, email, phone, password, role, status,
                                     security_question1, security_answer1,
                                     security_question2, security_answer2)
                 VALUES (?, ?, ?, ?, 'user', 'active', ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssssssss',
                $name, $email, $phone, $hashed,
                $sec_q1, $ans1Hash, $sec_q2, $ans2Hash);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

// ======= DOCTOR REGISTRATION =======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['type'] ?? '') === 'doctor') {
    $form       = 'doctor';
    $name       = clean($_POST['name']            ?? '');
    $email      = clean($_POST['email']           ?? '');
    $gender     = clean($_POST['gender']          ?? '');
    $spec_id    = intval($_POST['specialty_id']   ?? 0);
    $experience = intval($_POST['experience']     ?? 0);
    $password   = $_POST['password']              ?? '';
    $confirm    = $_POST['confirm_password']      ?? '';

    $sec_q1 = clean($_POST['security_question1'] ?? '');
    $sec_a1 = clean($_POST['security_answer1'] ?? '');
    $sec_q2 = clean($_POST['security_question2'] ?? '');
    $sec_a2 = clean($_POST['security_answer2'] ?? '');

    if (empty($name) || empty($email) || empty($gender) || !$spec_id || empty($password) || empty($sec_q1) || empty($sec_a1) || empty($sec_q2) || empty($sec_a2)) {
        $error = "All fields are required.";
    } elseif ($sec_q1 === $sec_q2) {
        $error = "Please choose two different security questions.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($sec_a1) < 3 || strlen($sec_a2) < 3) {
        $error = "Security answers must be at least 3 characters.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "This email is already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            // Insert user with role=doctor, status=active
            $phone  = '';
            $ans1Hash = password_hash(strtolower(trim($sec_a1)), PASSWORD_DEFAULT);
            $ans2Hash = password_hash(strtolower(trim($sec_a2)), PASSWORD_DEFAULT);
            $phone  = '';
            $stmt   = mysqli_prepare($conn,
                "INSERT INTO users (name, email, phone, password, role, status,
                                     security_question1, security_answer1,
                                     security_question2, security_answer2)
                 VALUES (?, ?, ?, ?, 'doctor', 'active', ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssssssss',
                $name, $email, $phone, $hashed,
                $sec_q1, $ans1Hash, $sec_q2, $ans2Hash);
            if (mysqli_stmt_execute($stmt)) {
                $new_user_id = mysqli_insert_id($conn);
                $bio  = 'Gender: ' . $gender;
                // status = 'pending' so admin must approve before doctor can login
                $stmt2 = mysqli_prepare($conn,
                    "INSERT INTO doctors (user_id, specialty_id, bio, experience, fees, status)
                     VALUES (?, ?, ?, ?, 0, 'pending')");
                mysqli_stmt_bind_param($stmt2, 'iisi',
                    $new_user_id, $spec_id, $bio, $experience);
                if (mysqli_stmt_execute($stmt2)) {
                    $success = "Registration submitted! Please wait for admin approval before logging in.";
                } else {
                    $error = "Doctor profile could not be saved. Please try again.";
                }
            } else {
                $error = "Registration failed. Please try again.";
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
    <title>Register — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-wrapper">

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <button class="hamburger" onclick="document.querySelector('.nav-links').classList.toggle('open')">☰</button>
    <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="doctors.php">Doctors</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>
    <div class="nav-buttons">
        <a href="login.php"    class="btn btn-outline btn-sm">Login</a>
        <a href="register.php" class="btn btn-primary btn-sm">Register</a>
    </div>
</nav>

<!-- HERO -->
<div class="page-hero">
    <h1>Create an Account</h1>
    <p>Join MediBook — choose how you want to register</p>
</div>

<!-- ============================================================ -->
<!--  STEP 1 — CHOOSE ROLE                                        -->
<!-- ============================================================ -->
<?php if ($form === ''): ?>

<div class="section" style="max-width:700px">
    <h2 class="section-title">Who are you? 🤔</h2>
    <p class="section-subtitle">Select your role to continue registration</p>

    <div class="grid-2">

        <!-- PATIENT BUTTON -->
        <a href="register.php?form=patient" class="card card-teal card-center">
            <span style="font-size:4rem; display:block; margin-bottom:16px">🧑‍💼</span>
            <h3 style="font-size:1.3rem; font-weight:800; color:#1e293b; margin-bottom:10px">
                I am a Patient
            </h3>
            <p class="spec-desc">
                Book appointments, manage your health and consult with doctors easily
            </p>
            <div class="btn btn-primary" style="margin-top:20px; display:inline-block">
                Patient Register →
            </div>
        </a>

        <!-- DOCTOR BUTTON -->
        <a href="register.php?form=doctor" class="card card-blue card-center">
            <span style="font-size:4rem; display:block; margin-bottom:16px">👨‍⚕️</span>
            <h3 style="font-size:1.3rem; font-weight:800; color:#1e293b; margin-bottom:10px">
                I am a Doctor
            </h3>
            <p class="spec-desc">
                Register your profile and manage your patient appointments after admin approval
            </p>
            <div class="btn btn-blue" style="margin-top:20px; display:inline-block">
                Doctor Register →
            </div>
        </a>

    </div>

    <p class="form-footer" style="margin-top:28px">
        Already have an account? <a href="login.php">Login here</a>
    </p>
</div>

<!-- ============================================================ -->
<!--  PATIENT FORM                                                 -->
<!-- ============================================================ -->
<?php elseif ($form === 'patient'): ?>

<div class="form-container">
    <h2>Patient Registration 🧑‍💼</h2>
    <p class="form-subtitle">Create your patient account to book appointments</p>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            ✅ <?= $success ?>
            <br><br>
            <a href="login.php" class="btn btn-primary btn-sm">Login Now →</a>
        </div>
    <?php else: ?>

    <form method="POST" id="patientForm" onsubmit="return validatePatient()">
        <input type="hidden" name="type" value="patient">

        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" id="p_name"
                   placeholder="Your full name"
                   oninput="liveCheck('p_name')"
                   value="<?= isset($_POST['name']) ? clean($_POST['name']) : '' ?>">
            <div class="error-msg" id="p_name-error"></div>
        </div>

        <div class="form-group">
            <label>Email Address *</label>
            <input type="text" name="email" id="p_email"
                   placeholder="your@email.com"
                   oninput="liveCheck('p_email')"
                   value="<?= isset($_POST['email']) ? clean($_POST['email']) : '' ?>">
            <div class="error-msg" id="p_email-error"></div>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" id="p_phone"
                   placeholder="10-digit number"
                   oninput="liveCheck('p_phone')"
                   value="<?= isset($_POST['phone']) ? clean($_POST['phone']) : '' ?>">
            <div class="error-msg" id="p_phone-error"></div>
        </div>

        <div class="form-group">
            <label>Security Question 1 *</label>
            <select name="security_question1" id="p_q1" onchange="liveCheck('p_q1')">
                <option value="">-- Select a question --</option>
                <?php foreach ($securityQuestions as $question): ?>
                    <option value="<?= clean($question) ?>"
                        <?= (isset($_POST['security_question1']) && $_POST['security_question1'] === $question) ? 'selected' : '' ?> >
                        <?= clean($question) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="error-msg" id="p_q1-error"></div>
        </div>

        <div class="form-group">
            <label>Answer 1 *</label>
            <input type="text" name="security_answer1" id="p_a1"
                   placeholder="Enter your answer"
                   oninput="liveCheck('p_a1')"
                   value="<?= isset($_POST['security_answer1']) ? clean($_POST['security_answer1']) : '' ?>">
            <div class="error-msg" id="p_a1-error"></div>
        </div>

        <div class="form-group">
            <label>Security Question 2 *</label>
            <select name="security_question2" id="p_q2" onchange="liveCheck('p_q2')">
                <option value="">-- Select a different question --</option>
                <?php foreach ($securityQuestions as $question): ?>
                    <option value="<?= clean($question) ?>"
                        <?= (isset($_POST['security_question2']) && $_POST['security_question2'] === $question) ? 'selected' : '' ?> >
                        <?= clean($question) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="error-msg" id="p_q2-error"></div>
        </div>

        <div class="form-group">
            <label>Answer 2 *</label>
            <input type="text" name="security_answer2" id="p_a2"
                   placeholder="Enter your answer"
                   oninput="liveCheck('p_a2')"
                   value="<?= isset($_POST['security_answer2']) ? clean($_POST['security_answer2']) : '' ?>">
            <div class="error-msg" id="p_a2-error"></div>
        </div>

        <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" id="p_password"
                   placeholder="Minimum 6 characters"
                   oninput="checkStrength('p'); liveCheck('p_password')">
            <div class="error-msg" id="p_password-error"></div>
            <div class="strength-bar" id="p_strengthBar"></div>
            <div class="strength-text" id="p_strengthText"></div>
        </div>

        <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="confirm_password" id="p_confirm"
                   placeholder="Re-enter password"
                   oninput="checkMatch('p'); liveCheck('p_confirm')">
            <div class="error-msg" id="p_confirm-error"></div>
            <div class="match-text"  id="p_matchText"></div>
        </div>

        <button type="submit" class="btn btn-primary btn-full" id="p_submitBtn">
            Create Patient Account →
        </button>
    </form>

    <?php endif; ?>

    <p class="form-footer">Already registered? <a href="login.php">Login here</a></p>
    <p class="form-footer">Are you a Doctor? <a href="register.php?form=doctor">Doctor Register →</a></p>
    <p class="form-footer"><a href="register.php">← Back to Role Selection</a></p>
</div>

<!-- ============================================================ -->
<!--  DOCTOR FORM                                                  -->
<!-- ============================================================ -->
<?php elseif ($form === 'doctor'): ?>

<div class="form-container">
    <h2>Doctor Registration 👨‍⚕️</h2>
    <p class="form-subtitle">Submit your details — admin will review and approve your account</p>

    <!-- Approval notice -->
    <div class="alert alert-info">
        ℹ️ Your account will be <strong>reviewed by admin</strong> before you can login.
        Consultation fees will also be set by admin.
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            ✅ <?= $success ?>
            <br><br>
            <a href="login.php" class="btn btn-outline btn-sm">Go to Login</a>
        </div>
    <?php else: ?>

    <form method="POST" id="doctorForm" onsubmit="return validateDoctor()">
        <input type="hidden" name="type" value="doctor">

        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" id="d_name"
                   placeholder="Dr. Your Full Name"
                   oninput="liveCheck('d_name')"
                   value="<?= isset($_POST['name']) ? clean($_POST['name']) : '' ?>">
            <div class="error-msg" id="d_name-error"></div>
        </div>

        <div class="form-group">
            <label>Email Address *</label>
            <input type="text" name="email" id="d_email"
                   placeholder="doctor@email.com"
                   oninput="liveCheck('d_email')"
                   value="<?= isset($_POST['email']) ? clean($_POST['email']) : '' ?>">
            <div class="error-msg" id="d_email-error"></div>
        </div>

        <div class="form-group">
            <label>Gender *</label>
            <select name="gender" id="d_gender" onchange="liveCheck('d_gender')">
                <option value="">-- Select Gender --</option>
                <option value="Male"   <?= (($_POST['gender'] ?? '') === 'Male')   ? 'selected':'' ?>>Male</option>
                <option value="Female" <?= (($_POST['gender'] ?? '') === 'Female') ? 'selected':'' ?>>Female</option>
                <option value="Other"  <?= (($_POST['gender'] ?? '') === 'Other')  ? 'selected':'' ?>>Other</option>
            </select>
            <div class="error-msg" id="d_gender-error"></div>
        </div>

        <div class="form-group">
            <label>Specialization *</label>
            <select name="specialty_id" id="d_specialty" onchange="liveCheck('d_specialty')">
                <option value="">-- Select Specialization --</option>
                <?php foreach ($specializations as $spec): ?>
                    <option value="<?= $spec['id'] ?>"
                        <?= (isset($_POST['specialty_id']) && $_POST['specialty_id'] == $spec['id']) ? 'selected':'' ?>>
                        <?= $spec['icon'] ?? '🏥' ?> <?= clean($spec['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="error-msg" id="d_specialty-error"></div>
        </div>

        <div class="form-group">
            <label>Years of Experience *</label>
            <input type="number" name="experience" id="d_experience"
                   placeholder="e.g. 5" min="0" max="60"
                   oninput="liveCheck('d_experience')"
                   value="<?= isset($_POST['experience']) ? (int)$_POST['experience'] : '' ?>">
            <div class="error-msg" id="d_experience-error"></div>
        </div>

        <div class="form-group">
            <label>Security Question 1 *</label>
            <select name="security_question1" id="d_q1" onchange="liveCheck('d_q1')">
                <option value="">-- Select a question --</option>
                <?php foreach ($securityQuestions as $question): ?>
                    <option value="<?= clean($question) ?>"
                        <?= (isset($_POST['security_question1']) && $_POST['security_question1'] === $question) ? 'selected' : '' ?> >
                        <?= clean($question) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="error-msg" id="d_q1-error"></div>
        </div>

        <div class="form-group">
            <label>Answer 1 *</label>
            <input type="text" name="security_answer1" id="d_a1"
                   placeholder="Enter your answer"
                   oninput="liveCheck('d_a1')"
                   value="<?= isset($_POST['security_answer1']) ? clean($_POST['security_answer1']) : '' ?>">
            <div class="error-msg" id="d_a1-error"></div>
        </div>

        <div class="form-group">
            <label>Security Question 2 *</label>
            <select name="security_question2" id="d_q2" onchange="liveCheck('d_q2')">
                <option value="">-- Select a different question --</option>
                <?php foreach ($securityQuestions as $question): ?>
                    <option value="<?= clean($question) ?>"
                        <?= (isset($_POST['security_question2']) && $_POST['security_question2'] === $question) ? 'selected' : '' ?> >
                        <?= clean($question) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="error-msg" id="d_q2-error"></div>
        </div>

        <div class="form-group">
            <label>Answer 2 *</label>
            <input type="text" name="security_answer2" id="d_a2"
                   placeholder="Enter your answer"
                   oninput="liveCheck('d_a2')"
                   value="<?= isset($_POST['security_answer2']) ? clean($_POST['security_answer2']) : '' ?>">
            <div class="error-msg" id="d_a2-error"></div>
        </div>

        <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" id="d_password"
                   placeholder="Minimum 6 characters"
                   oninput="checkStrength('d'); liveCheck('d_password')">
            <div class="error-msg" id="d_password-error"></div>
            <div class="strength-bar" id="d_strengthBar"></div>
            <div class="strength-text" id="d_strengthText"></div>
        </div>

        <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="confirm_password" id="d_confirm"
                   placeholder="Re-enter password"
                   oninput="checkMatch('d'); liveCheck('d_confirm')">
            <div class="error-msg" id="d_confirm-error"></div>
            <div class="match-text"  id="d_matchText"></div>
        </div>

        <button type="submit" class="btn btn-blue btn-full" id="d_submitBtn">
            Submit for Approval 👨‍⚕️
        </button>
    </form>

    <?php endif; ?>

    <p class="form-footer">Already registered? <a href="login.php">Login here</a></p>
    <p class="form-footer">Are you a Patient? <a href="register.php?form=patient">Patient Register →</a></p>
    <p class="form-footer"><a href="register.php">← Back to Role Selection</a></p>
</div>

<?php endif; ?>

<!-- FOOTER -->
<footer>
    <p>🏥 <strong>MediBook</strong> — Your Health Partner</p>
    <p class="footer-copy">© 2025 MediBook. All rights reserved.</p>
</footer>

<!-- ===== JAVASCRIPT VALIDATION ===== -->
<script>

// ---- PATIENT ----
function validatePatient() {
    var valid = true;
    var name  = document.getElementById('p_name').value.trim();
    if (!name)               { showError('p_name','⚠️ Name is required.');        valid=false; } else clearError('p_name');
    var email = document.getElementById('p_email').value.trim();
    var ep    = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email)              { showError('p_email','⚠️ Email is required.');       valid=false; }
    else if(!ep.test(email)) { showError('p_email','⚠️ Enter a valid email.');     valid=false; } else clearError('p_email');
    var phone = document.getElementById('p_phone').value.trim();
    if (phone && !/^[0-9]{10}$/.test(phone)) { showError('p_phone','⚠️ Must be 10 digits.'); valid=false; } else clearError('p_phone');
    var q1 = document.getElementById('p_q1').value;
    if (!q1) { showError('p_q1','⚠️ Select security question 1.'); valid=false; } else clearError('p_q1');
    var a1 = document.getElementById('p_a1').value.trim();
    if (!a1) { showError('p_a1','⚠️ Answer 1 is required.'); valid=false; }
    else if (a1.length < 3) { showError('p_a1','⚠️ Answer must be at least 3 chars.'); valid=false; } else clearError('p_a1');
    var q2 = document.getElementById('p_q2').value;
    if (!q2) { showError('p_q2','⚠️ Select security question 2.'); valid=false; }
    else if (q2 === q1) { showError('p_q2','⚠️ Choose a different question.'); valid=false; } else clearError('p_q2');
    var a2 = document.getElementById('p_a2').value.trim();
    if (!a2) { showError('p_a2','⚠️ Answer 2 is required.'); valid=false; }
    else if (a2.length < 3) { showError('p_a2','⚠️ Answer must be at least 3 chars.'); valid=false; } else clearError('p_a2');
    var pass  = document.getElementById('p_password').value;
    if (!pass)               { showError('p_password','⚠️ Password required.');   valid=false; }
    else if(pass.length < 6) { showError('p_password','⚠️ Min 6 characters.');    valid=false; } else clearError('p_password');
    var conf  = document.getElementById('p_confirm').value;
    if (!conf)               { showError('p_confirm','⚠️ Please confirm.');        valid=false; }
    else if(conf !== pass)   { showError('p_confirm','⚠️ Passwords do not match.');valid=false; } else clearError('p_confirm');
    if (!valid) shakeBtn('p_submitBtn'); else loadBtn('p_submitBtn','⏳ Registering...');
    return valid;
}

// ---- DOCTOR ----
function validateDoctor() {
    var valid = true;
    var name  = document.getElementById('d_name').value.trim();
    if (!name)               { showError('d_name','⚠️ Name is required.');         valid=false; } else clearError('d_name');
    var email = document.getElementById('d_email').value.trim();
    var ep    = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email)              { showError('d_email','⚠️ Email is required.');        valid=false; }
    else if(!ep.test(email)) { showError('d_email','⚠️ Enter a valid email.');      valid=false; } else clearError('d_email');
    var gender = document.getElementById('d_gender').value;
    if (!gender)             { showError('d_gender','⚠️ Please select gender.');    valid=false; } else clearError('d_gender');
    var spec   = document.getElementById('d_specialty').value;
    if (!spec)               { showError('d_specialty','⚠️ Select specialization.');valid=false; } else clearError('d_specialty');
    var exp    = document.getElementById('d_experience').value;
    if (exp==='')            { showError('d_experience','⚠️ Experience required.'); valid=false; }
    else if(exp<0||exp>60)   { showError('d_experience','⚠️ Enter 0–60.');           valid=false; } else clearError('d_experience');
    var q1 = document.getElementById('d_q1').value;
    if (!q1) { showError('d_q1','⚠️ Select security question 1.'); valid=false; } else clearError('d_q1');
    var a1 = document.getElementById('d_a1').value.trim();
    if (!a1) { showError('d_a1','⚠️ Answer 1 is required.'); valid=false; }
    else if (a1.length < 3) { showError('d_a1','⚠️ Answer must be at least 3 chars.'); valid=false; } else clearError('d_a1');
    var q2 = document.getElementById('d_q2').value;
    if (!q2) { showError('d_q2','⚠️ Select security question 2.'); valid=false; }
    else if (q2 === q1) { showError('d_q2','⚠️ Choose a different question.'); valid=false; } else clearError('d_q2');
    var a2 = document.getElementById('d_a2').value.trim();
    if (!a2) { showError('d_a2','⚠️ Answer 2 is required.'); valid=false; }
    else if (a2.length < 3) { showError('d_a2','⚠️ Answer must be at least 3 chars.'); valid=false; } else clearError('d_a2');
    var pass   = document.getElementById('d_password').value;
    if (!pass)               { showError('d_password','⚠️ Password required.');     valid=false; }
    else if(pass.length < 6) { showError('d_password','⚠️ Min 6 characters.');      valid=false; } else clearError('d_password');
    var conf   = document.getElementById('d_confirm').value;
    if (!conf)               { showError('d_confirm','⚠️ Please confirm.');          valid=false; }
    else if(conf !== pass)   { showError('d_confirm','⚠️ Passwords do not match.');  valid=false; } else clearError('d_confirm');
    if (!valid) shakeBtn('d_submitBtn'); else loadBtn('d_submitBtn','⏳ Submitting...');
    return valid;
}

// ---- LIVE CHECK ----
function liveCheck(id) {
    var val = document.getElementById(id) ? document.getElementById(id).value.trim() : '';
    var ep  = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (id==='p_name'||id==='d_name') {
        if (!val) showError(id,'⚠️ Name is required.'); else clearError(id);
    }
    if (id==='p_email'||id==='d_email') {
        if (!val) showError(id,'⚠️ Email is required.');
        else if (!ep.test(val)) showError(id,'⚠️ Enter a valid email.'); else clearError(id);
    }
    if (id==='p_phone') {
        if (val && !/^[0-9]{10}$/.test(val)) showError(id,'⚠️ Must be 10 digits.'); else clearError(id);
    }
    if (id==='d_gender') {
        if (!val) showError(id,'⚠️ Select gender.'); else clearError(id);
    }
    if (id==='d_specialty') {
        if (!val) showError(id,'⚠️ Select specialization.'); else clearError(id);
    }
    if (id==='d_experience') {
        if (val===''||val<0||val>60) showError(id,'⚠️ Enter 0–60.'); else clearError(id);
    }
    if (id==='p_password'||id==='d_password') {
        if (!val) showError(id,'⚠️ Required.');
        else if (val.length<6) showError(id,'⚠️ Min 6 characters.'); else clearError(id);
    }
    if (id==='p_confirm') {
        var p = document.getElementById('p_password').value;
        if (!val) showError(id,'⚠️ Required.');
        else if (val!==p) showError(id,'⚠️ No match.'); else clearError(id);
    }
    if (id==='d_confirm') {
        var p = document.getElementById('d_password').value;
        if (!val) showError(id,'⚠️ Required.');
        else if (val!==p) showError(id,'⚠️ No match.'); else clearError(id);
    }
}

// ---- STRENGTH BAR ----
function checkStrength(prefix) {
    var val  = document.getElementById(prefix+'_password').value;
    var bar  = document.getElementById(prefix+'_strengthBar');
    var text = document.getElementById(prefix+'_strengthText');
    if (!val.length) { bar.style.width='0%'; text.innerText=''; return; }
    if      (val.length < 6)  { bar.style.width='30%';  bar.style.background='#ef4444'; text.innerText='🔴 Weak';   text.style.color='#ef4444'; }
    else if (val.length < 10) { bar.style.width='65%';  bar.style.background='#f59e0b'; text.innerText='🟡 Medium'; text.style.color='#f59e0b'; }
    else                      { bar.style.width='100%'; bar.style.background='#22c55e'; text.innerText='🟢 Strong'; text.style.color='#22c55e'; }
}

// ---- MATCH CHECK ----
function checkMatch(prefix) {
    var pass = document.getElementById(prefix+'_password').value;
    var conf = document.getElementById(prefix+'_confirm').value;
    var text = document.getElementById(prefix+'_matchText');
    var inp  = document.getElementById(prefix+'_confirm');
    if (!conf) { text.innerText=''; return; }
    if (conf !== pass) {
        inp.classList.add('input-error');
        text.innerText='❌ No match'; text.style.color='#ef4444';
    } else {
        inp.classList.remove('input-error'); inp.classList.add('input-success');
        text.innerText='✅ Match!'; text.style.color='#22c55e';
    }
}

// ---- HELPERS ----
function showError(id, msg) {
    var el = document.getElementById(id);
    var er = document.getElementById(id+'-error');
    if (!el||!er) return;
    el.classList.add('input-error'); el.classList.remove('input-success');
    er.innerText=msg; er.style.display='block';
}
function clearError(id) {
    var el = document.getElementById(id);
    var er = document.getElementById(id+'-error');
    if (!el||!er) return;
    el.classList.remove('input-error'); el.classList.add('input-success');
    er.style.display='none';
}
function shakeBtn(id) {
    var btn = document.getElementById(id);
    if (!btn) return;
    btn.classList.add('shake');
    setTimeout(function(){ btn.classList.remove('shake'); }, 500);
    var firstErr = document.querySelector('.input-error');
    if (firstErr) firstErr.scrollIntoView({behavior:'smooth',block:'center'});
}
function loadBtn(id, txt) {
    var btn = document.getElementById(id);
    if (!btn) return;
    btn.innerText = txt;
    btn.disabled  = true;
}
</script>

<style>
@keyframes shake {
    0%,100%{ transform:translateX(0);  }
    20%    { transform:translateX(-8px); }
    40%    { transform:translateX(8px);  }
    60%    { transform:translateX(-5px); }
    80%    { transform:translateX(5px);  }
}
.shake { animation: shake 0.5s ease; }
</style>

</body>
</html>