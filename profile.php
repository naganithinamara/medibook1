<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

if (isDoctor()) { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
if (isAdmin())  { header("Location: http://localhost/medibook1/admin/index.php");      exit; }

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = clean($_POST['name']  ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $photo = $user['photo'] ?? '';

    // Photo upload (optional)
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $file    = $_FILES['photo'];
        $allowed = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($file['type'], $allowed)) {
            $message = ['type'=>'error', 'text'=>'Only JPG and PNG files are allowed.'];
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $message = ['type'=>'error', 'text'=>'File size must be less than 2MB.'];
        } else {
            $uploadDir = 'uploads/profiles/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $filepath = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                if (!empty($photo) && file_exists($photo)) unlink($photo);
                $photo = $filepath;
            }
        }
    }

    if (!$message) {
        if (!empty($_POST['new_password'])) {
            if (!password_verify($_POST['current_password'] ?? '', $user['password'])) {
                $message = ['type'=>'error', 'text'=>'Current password is incorrect.'];
            } elseif (strlen($_POST['new_password']) < 6) {
                $message = ['type'=>'error', 'text'=>'New password must be at least 6 characters.'];
            } elseif ($_POST['new_password'] !== $_POST['confirm_new_password']) {
                $message = ['type'=>'error', 'text'=>'New passwords do not match.'];
            } else {
                $newHash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "UPDATE users SET name=?, phone=?, password=?, photo=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, 'ssssi', $name, $phone, $newHash, $photo, $user_id);
                mysqli_stmt_execute($stmt);
                $_SESSION['user_name'] = $name;
                $message = ['type'=>'success', 'text'=>'Profile and password updated successfully!'];
            }
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET name=?, phone=?, photo=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'sssi', $name, $phone, $photo, $user_id);
            mysqli_stmt_execute($stmt);
            $_SESSION['user_name'] = $name;
            $message = ['type'=>'success', 'text'=>'Profile updated successfully!'];
        }
        // Refresh
        $s2 = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
        mysqli_stmt_bind_param($s2, 'i', $user_id);
        mysqli_stmt_execute($s2);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($s2));
    }
}

$photoSrc = !empty($user['photo']) && file_exists($user['photo'])
    ? $user['photo']
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=0d9488&color=fff&size=100';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="dashboard-layout">

    <div class="sidebar">
        <div class="sidebar-logo">🏥 MediBook</div>
        <nav class="sidebar-nav">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="my-appointments.php">📅 My Appointments</a>
            <a href="doctors.php">🔍 Find Doctors</a>
            <a href="profile.php" class="active">👤 Edit Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
        <div class="sidebar-footer">
            Logged in as<br>
            <strong><?= clean($_SESSION['user_name']) ?></strong><br>
            <span>Patient</span>
        </div>
    </div>

    <div class="main-content">
        <h1 class="page-title">👤 Edit Profile</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type']==='success'?'success':'error' ?>">
                <?= $message['text'] ?>
            </div>
        <?php endif; ?>

        <div class="card card-teal" style="max-width:540px">

            <!-- PHOTO PREVIEW -->
            <div class="profile-avatar">
                <img id="photoPreview" src="<?= $photoSrc ?>"
                     style="width:100px;height:100px;border-radius:50%;
                            border:4px solid #ccfbf1;object-fit:cover;
                            box-shadow:0 4px 16px rgba(13,148,136,0.2)">
                <div class="profile-name"><?= clean($user['name']) ?></div>
                <span class="badge badge-teal" style="margin-top:6px">Patient</span>
            </div>

            <form method="POST" enctype="multipart/form-data"
                  id="profileForm" onsubmit="return validateProfile()">

                <!-- PHOTO UPLOAD -->
                <div class="card card-blue" style="margin-bottom:20px; padding:16px">
                    <div class="card-title">
                        📸 Profile Photo
                        <span style="font-size:0.75rem;color:#64748b;font-weight:400">(optional)</span>
                    </div>
                    <div class="form-group">
                        <label>Upload Photo
                            <span style="color:#94a3b8;font-size:0.78rem;font-weight:400">
                                — JPG or PNG only, max 2MB
                            </span>
                        </label>
                        <input type="file" name="photo" id="photoInput"
                               accept=".jpg,.jpeg,.png"
                               onchange="previewPhoto(this)">
                        <div class="error-msg" id="photoInput-error"></div>
                    </div>
                </div>

                <!-- PERSONAL INFO -->
                <div class="card card-teal" style="margin-bottom:20px; padding:16px">
                    <div class="card-title">👤 Personal Information</div>

                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="prof_name"
                               value="<?= clean($user['name']) ?>"
                               placeholder="Enter your full name"
                               oninput="liveCheck('prof_name')">
                        <div class="error-msg" id="prof_name-error"></div>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" value="<?= clean($user['email']) ?>"
                               disabled class="input-disabled">
                        <small class="text-muted">Email cannot be changed</small>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" id="prof_phone"
                               value="<?= clean($user['phone'] ?? '') ?>"
                               placeholder="10-digit number (optional)"
                               oninput="liveCheck('prof_phone')">
                        <div class="error-msg" id="prof_phone-error"></div>
                    </div>
                </div>

                <!-- CHANGE PASSWORD -->
                <div class="card card-purple" style="margin-bottom:20px; padding:16px">
                    <div class="card-title">
                        🔒 Change Password
                        <span style="font-size:0.75rem;color:#64748b;font-weight:400">(optional)</span>
                    </div>
                    <p style="font-size:0.82rem;color:#64748b;margin-bottom:14px">
                        Leave blank if you don't want to change your password.
                    </p>

                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" id="prof_current"
                               placeholder="Enter current password"
                               oninput="liveCheck('prof_current')">
                        <div class="error-msg" id="prof_current-error"></div>
                    </div>

                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" id="prof_new"
                               placeholder="Minimum 6 characters"
                               oninput="liveCheck('prof_new'); checkStrength()">
                        <div class="error-msg" id="prof_new-error"></div>
                        <div class="strength-bar" id="strengthBar"></div>
                        <div class="strength-text" id="strengthText"></div>
                    </div>

                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_new_password" id="prof_confirm"
                               placeholder="Re-enter new password"
                               oninput="liveCheck('prof_confirm'); checkMatch()">
                        <div class="error-msg" id="prof_confirm-error"></div>
                        <div class="match-text" id="matchText"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full" id="saveBtn">
                    💾 Save Changes
                </button>

            </form>
        </div>
    </div>
</div>

<footer>
    <p>🏥 <strong>MediBook</strong> — Your Health Partner</p>
    <p class="footer-copy">© 2025 MediBook. All rights reserved.</p>
</footer>

<script>
// =============================================
// PHOTO PREVIEW + VALIDATION
// =============================================
function previewPhoto(input) {
    var file  = input.files[0];
    var error = document.getElementById('photoInput-error');
    var inp   = document.getElementById('photoInput');
    if (!file) return;

    var allowed = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!allowed.includes(file.type)) {
        inp.classList.add('input-error');
        error.innerText = '⚠️ Only JPG and PNG files are allowed.';
        error.style.display = 'block';
        input.value = ''; return;
    }
    if (file.size > 2 * 1024 * 1024) {
        inp.classList.add('input-error');
        error.innerText = '⚠️ File size must be less than 2MB.';
        error.style.display = 'block';
        input.value = ''; return;
    }
    inp.classList.remove('input-error');
    inp.classList.add('input-success');
    error.style.display = 'none';
    var reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('photoPreview').src = e.target.result;
    };
    reader.readAsDataURL(file);
}

// =============================================
// MAIN FORM VALIDATION ON SUBMIT
// =============================================
function validateProfile() {
    var valid = true;

    // NAME — required, min 3 chars, letters and spaces only
    var name = document.getElementById('prof_name').value.trim();
    if (name === '') {
        showError('prof_name', '⚠️ Name is required.'); valid = false;
    } else if (name.length < 3) {
        showError('prof_name', '⚠️ Name must be at least 3 characters.'); valid = false;
    } else if (!/^[a-zA-Z\s]+$/.test(name)) {
        showError('prof_name', '⚠️ Name can only contain letters and spaces.'); valid = false;
    } else { clearError('prof_name'); }

    // PHONE — optional, but if filled must be 10 digits
    var phone = document.getElementById('prof_phone').value.trim();
    if (phone !== '' && !/^[6-9][0-9]{9}$/.test(phone)) {
        showError('prof_phone', '⚠️ Enter a valid 10-digit mobile number.'); valid = false;
    } else { clearError('prof_phone'); }

    // PASSWORD SECTION — only validate if new_password is filled
    var current = document.getElementById('prof_current').value;
    var newPass = document.getElementById('prof_new').value;
    var confirm = document.getElementById('prof_confirm').value;

    if (newPass !== '' || confirm !== '' || current !== '') {
        // Current password required if changing
        if (current === '') {
            showError('prof_current', '⚠️ Current password is required to change password.'); valid = false;
        } else { clearError('prof_current'); }

        // New password min 6
        if (newPass === '') {
            showError('prof_new', '⚠️ New password is required.'); valid = false;
        } else if (newPass.length < 6) {
            showError('prof_new', '⚠️ Password must be at least 6 characters.'); valid = false;
        } else { clearError('prof_new'); }

        // Confirm must match
        if (confirm === '') {
            showError('prof_confirm', '⚠️ Please confirm your new password.'); valid = false;
        } else if (confirm !== newPass) {
            showError('prof_confirm', '⚠️ Passwords do not match.'); valid = false;
        } else { clearError('prof_confirm'); }
    } else {
        clearError('prof_current');
        clearError('prof_new');
        clearError('prof_confirm');
    }

    if (!valid) {
        shakeBtn('saveBtn');
        var firstErr = document.querySelector('.input-error');
        if (firstErr) firstErr.scrollIntoView({ behavior:'smooth', block:'center' });
    } else {
        document.getElementById('saveBtn').innerText = '⏳ Saving...';
        document.getElementById('saveBtn').disabled  = true;
    }
    return valid;
}

// =============================================
// LIVE VALIDATION WHILE TYPING
// =============================================
function liveCheck(id) {
    var val = document.getElementById(id) ? document.getElementById(id).value.trim() : '';

    if (id === 'prof_name') {
        if (val === '')              showError(id, '⚠️ Name is required.');
        else if (val.length < 3)    showError(id, '⚠️ At least 3 characters.');
        else if (!/^[a-zA-Z\s]+$/.test(val)) showError(id, '⚠️ Letters and spaces only.');
        else                         clearError(id);
    }

    if (id === 'prof_phone') {
        if (val !== '' && !/^[6-9][0-9]{9}$/.test(val))
            showError(id, '⚠️ Valid 10-digit number starting with 6-9.');
        else clearError(id);
    }

    if (id === 'prof_current') {
        var newPass = document.getElementById('prof_new').value;
        if (newPass !== '' && val === '')
            showError(id, '⚠️ Current password required.');
        else clearError(id);
    }

    if (id === 'prof_new') {
        if (val === '')           { clearError(id); return; }
        if (val.length < 6)       showError(id, '⚠️ Minimum 6 characters.');
        else                       clearError(id);
    }

    if (id === 'prof_confirm') {
        var newPass = document.getElementById('prof_new').value;
        if (val === '')           { clearError(id); return; }
        if (val !== newPass)       showError(id, '⚠️ Passwords do not match.');
        else                       clearError(id);
    }
}

// =============================================
// PASSWORD STRENGTH BAR
// =============================================
function checkStrength() {
    var val  = document.getElementById('prof_new').value;
    var bar  = document.getElementById('strengthBar');
    var text = document.getElementById('strengthText');
    if (!val.length) { bar.style.width = '0%'; text.innerText = ''; return; }
    if (val.length < 6)     { bar.style.width='30%';  bar.style.background='#ef4444'; text.innerText='🔴 Weak';   text.style.color='#ef4444'; }
    else if (val.length<10) { bar.style.width='65%';  bar.style.background='#f59e0b'; text.innerText='🟡 Medium'; text.style.color='#f59e0b'; }
    else                    { bar.style.width='100%'; bar.style.background='#22c55e'; text.innerText='🟢 Strong'; text.style.color='#22c55e'; }
}

// =============================================
// CONFIRM PASSWORD MATCH
// =============================================
function checkMatch() {
    var pass = document.getElementById('prof_new').value;
    var conf = document.getElementById('prof_confirm').value;
    var text = document.getElementById('matchText');
    if (!conf) { text.innerText = ''; return; }
    if (conf !== pass) { text.innerText = '❌ No match'; text.style.color = '#ef4444'; }
    else               { text.innerText = '✅ Match!';   text.style.color = '#22c55e'; }
}

// =============================================
// HELPERS
// =============================================
function showError(id, msg) {
    var el = document.getElementById(id);
    var er = document.getElementById(id + '-error');
    if (!el || !er) return;
    el.classList.add('input-error');
    el.classList.remove('input-success');
    er.innerText     = msg;
    er.style.display = 'block';
}

function clearError(id) {
    var el = document.getElementById(id);
    var er = document.getElementById(id + '-error');
    if (!el || !er) return;
    el.classList.remove('input-error');
    el.classList.add('input-success');
    er.style.display = 'none';
}

function shakeBtn(id) {
    var btn = document.getElementById(id);
    if (!btn) return;
    btn.classList.add('shake');
    setTimeout(function () { btn.classList.remove('shake'); }, 500);
}
</script>

<style>
@keyframes shake {
    0%,100%{ transform:translateX(0);   }
    20%    { transform:translateX(-8px); }
    40%    { transform:translateX(8px);  }
    60%    { transform:translateX(-5px); }
    80%    { transform:translateX(5px);  }
}
.shake { animation: shake 0.5s ease; }
</style>

</body>
</html>