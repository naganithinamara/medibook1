<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c_name    = clean($_POST['c_name']    ?? '');
    $c_email   = clean($_POST['c_email']   ?? '');
    $c_phone   = clean($_POST['c_phone']   ?? '');
    $c_subject = clean($_POST['c_subject'] ?? '');
    $c_message = clean($_POST['c_message'] ?? '');

    if ($c_name && $c_email && $c_message) {
        $success = "Thank you, <strong>$c_name</strong>! Your message has been sent. We will get back to you soon.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-wrapper">

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <button class="hamburger" onclick="document.querySelector('.nav-links').classList.toggle('open')"></button>
    <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="doctors.php">Doctors</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="faq.php">FAQs</a></li>
        <li><a href="contact.php" class="active">Contact</a></li>
    </ul>
    <div class="nav-buttons">
        <?php if (isLoggedIn()): ?>
            <span class="nav-user">👤 <?= clean($_SESSION['user_name']) ?></span>
            <a href="dashboard.php" class="btn btn-primary btn-sm">Dashboard</a>
            <a href="logout.php"    class="btn btn-outline btn-sm">Logout</a>
        <?php else: ?>
            <a href="login.php"    class="btn btn-outline btn-sm">Login</a>
            <a href="register.php" class="btn btn-primary btn-sm">Register</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<div class="page-hero">
    <h1>Contact Us 📞</h1>
    <p>We are here to help. Reach out to us anytime.</p>
</div>

<!-- MAIN SECTION -->
<div class="section" style="max-width:960px">
    <div class="grid-2">

        <!-- LEFT: CONTACT INFO -->
        <div>
            <h3 style="margin-bottom:20px; font-size:1.3rem; font-weight:700;">Get in Touch</h3>

            <div class="card card-teal" style="padding:16px; display:flex; gap:15px; align-items:center; margin-bottom:15px">
                <span style="font-size:2rem">📍</span>
                <div>
                    <strong>Address</strong><br>
                    <span style="color:#64748b; font-size:0.9rem">123 Health Street, Medical City, India</span>
                </div>
            </div>

            <div class="card card-blue" style="padding:16px; display:flex; gap:15px; align-items:center; margin-bottom:15px">
                <span style="font-size:2rem">📞</span>
                <div>
                    <strong>Phone</strong><br>
                    <span style="color:#64748b; font-size:0.9rem">+91 98765 43210</span>
                </div>
            </div>

            <div class="card card-green" style="padding:16px; display:flex; gap:15px; align-items:center; margin-bottom:15px">
                <span style="font-size:2rem">📧</span>
                <div>
                    <strong>Email</strong><br>
                    <span style="color:#64748b; font-size:0.9rem">RKU@medibook.com</span>
                </div>
            </div>

            <div class="card card-yellow" style="padding:16px; display:flex; gap:15px; align-items:center; margin-bottom:15px">
                <span style="font-size:2rem">🕐</span>
                <div>
                    <strong>Working Hours</strong><br>
                    <span style="color:#64748b; font-size:0.9rem">Monday – Saturday: 8am to 8pm</span>
                </div>
            </div>

            <div class="card card-purple" style="padding:16px">
                <strong>Follow Us</strong><br><br>
                <div style="display:flex; gap:10px; flex-wrap:wrap">
                    <a href="#" class="btn btn-blue btn-sm">📘 Facebook</a>
                    <a href="#" class="btn btn-outline btn-sm">🐦 Twitter</a>
                    <a href="#" class="btn btn-sm" style="background:#e1306c; color:white; border-radius:25px; padding:6px 16px; font-weight:600; font-size:0.82rem">📸 Instagram</a>
                </div>
            </div>
        </div>

        <!-- RIGHT: CONTACT FORM -->
        <div>
            <h3 style="margin-bottom:20px; font-size:1.3rem; font-weight:700;">Send us a Message</h3>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= $success ?></div>
            <?php endif; ?>

            <div class="card card-teal">
                <form method="POST" id="contactForm" onsubmit="return validateContact()">

                    <!-- NAME -->
                    <div class="form-group">
                        <label>Your Name *</label>
                        <input type="text" name="c_name" id="c_name"
                               placeholder="Enter your full name"
                               oninput="liveCheck('c_name')"
                               value="<?= isset($_POST['c_name']) ? clean($_POST['c_name']) : '' ?>">
                        <div class="error-msg" id="c_name-error"></div>
                    </div>

                    <!-- EMAIL -->
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="text" name="c_email" id="c_email"
                               placeholder="your@email.com"
                               oninput="liveCheck('c_email')"
                               value="<?= isset($_POST['c_email']) ? clean($_POST['c_email']) : '' ?>">
                        <div class="error-msg" id="c_email-error"></div>
                    </div>

                    <!-- PHONE -->
                    <div class="form-group">
                        <label>Phone Number <span style="color:#94a3b8; font-weight:400">(optional)</span></label>
                        <input type="text" name="c_phone" id="c_phone"
                               placeholder="10-digit phone number"
                               oninput="liveCheck('c_phone')"
                               value="<?= isset($_POST['c_phone']) ? clean($_POST['c_phone']) : '' ?>">
                        <div class="error-msg" id="c_phone-error"></div>
                    </div>

                    <!-- SUBJECT -->
                    <div class="form-group">
                        <label>Subject *</label>
                        <select name="c_subject" id="c_subject" onchange="liveCheck('c_subject')">
                            <option value="">-- Select a subject --</option>
                            <option value="Appointment Query"  <?= (($_POST['c_subject'] ?? '') === 'Appointment Query')  ? 'selected' : '' ?>>📅 Appointment Query</option>
                            <option value="Doctor Information" <?= (($_POST['c_subject'] ?? '') === 'Doctor Information') ? 'selected' : '' ?>>👨‍⚕️ Doctor Information</option>
                            <option value="Technical Support"  <?= (($_POST['c_subject'] ?? '') === 'Technical Support')  ? 'selected' : '' ?>>🛠️ Technical Support</option>
                            <option value="Billing"            <?= (($_POST['c_subject'] ?? '') === 'Billing')            ? 'selected' : '' ?>>💳 Billing</option>
                            <option value="General Inquiry"    <?= (($_POST['c_subject'] ?? '') === 'General Inquiry')    ? 'selected' : '' ?>>💬 General Inquiry</option>
                            <option value="Other"              <?= (($_POST['c_subject'] ?? '') === 'Other')              ? 'selected' : '' ?>>📝 Other</option>
                        </select>
                        <div class="error-msg" id="c_subject-error"></div>
                    </div>

                    <!-- MESSAGE -->
                    <div class="form-group">
                        <label>Message *</label>
                        <textarea name="c_message" id="c_message"
                                  placeholder="Write your message here... (minimum 20 characters)"
                                  oninput="liveCheck('c_message'); updateCounter()"
                                  style="min-height:120px"><?= isset($_POST['c_message']) ? clean($_POST['c_message']) : '' ?></textarea>
                        <div style="text-align:right; font-size:0.78rem; color:#94a3b8; margin-top:4px">
                            <span id="charCount">0</span> / 500 characters
                        </div>
                        <div class="error-msg" id="c_message-error"></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
                        Send Message 📨
                    </button>

                </form>
            </div>
        </div>

    </div>
</div>

<!-- MAP -->
<div class="section-white" style="padding:20px 0">
    <div class="section" style="max-width:960px">
        <h2 class="section-title">Find Us Here 📍</h2>
        <p class="section-subtitle">Visit our clinic at the address below</p>
        <div class="map-placeholder">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3719.123456789!2d72.1234567!3d21.1234567!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMjHCsDA3JzI0LjQiTiA3MsKwMDcnMjQuNCJF!5e0!3m2!1sen!2sin!4v1234567890"
                width="100%" height="300"
                style="border:0; border-radius:16px;"
                allowfullscreen="" loading="lazy">
            </iframe>
        </div>
    </div>
</div>


<!-- FOOTER -->
<footer>
    <p>🏥 <strong>MediBook</strong> — Premium Healthcare Platform</p>
    <p style="margin-top:8px; font-size:0.8rem">© 2025 MediBook. All rights reserved.</p>
</footer>

<!-- ===== JAVASCRIPT VALIDATION ===== -->
<script>

function validateContact() {
    var valid = true;

    // ---- NAME ----
    var name = document.getElementById('c_name').value.trim();
    if (name === '') {
        showError('c_name', '⚠️ Name is required.');
        valid = false;
    } else if (name.length < 3) {
        showError('c_name', '⚠️ Name must be at least 3 characters.');
        valid = false;
    } else if (!/^[a-zA-Z\s]+$/.test(name)) {
        showError('c_name', '⚠️ Name can only contain letters and spaces.');
        valid = false;
    } else {
        clearError('c_name');
    }

    // ---- EMAIL ----
    var email = document.getElementById('c_email').value.trim();
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (email === '') {
        showError('c_email', '⚠️ Email is required.');
        valid = false;
    } else if (!emailPattern.test(email)) {
        showError('c_email', '⚠️ Please enter a valid email address.');
        valid = false;
    } else {
        clearError('c_email');
    }

    // ---- PHONE (optional) ----
    var phone = document.getElementById('c_phone').value.trim();
    if (phone !== '' && !/^[6-9][0-9]{9}$/.test(phone)) {
        showError('c_phone', '⚠️ Enter a valid 10-digit Indian mobile number.');
        valid = false;
    } else {
        clearError('c_phone');
    }

    // ---- SUBJECT ----
    var subject = document.getElementById('c_subject').value;
    if (subject === '') {
        showError('c_subject', '⚠️ Please select a subject.');
        valid = false;
    } else {
        clearError('c_subject');
    }

    // ---- MESSAGE ----
    var message = document.getElementById('c_message').value.trim();
    if (message === '') {
        showError('c_message', '⚠️ Message is required.');
        valid = false;
    } else if (message.length < 20) {
        showError('c_message', '⚠️ Message must be at least 20 characters.');
        valid = false;
    } else if (message.length > 500) {
        showError('c_message', '⚠️ Message cannot exceed 500 characters.');
        valid = false;
    } else {
        clearError('c_message');
    }

    // ---- Scroll to first error ----
    if (!valid) {
        var firstError = document.querySelector('.input-error');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        // Shake the button
        var btn = document.getElementById('submitBtn');
        btn.classList.add('shake');
        setTimeout(function () { btn.classList.remove('shake'); }, 500);
    } else {
        // Loading state
        var btn = document.getElementById('submitBtn');
        btn.innerText = '⏳ Sending...';
        btn.disabled = true;
    }

    return valid;
}

// ---- Live validation while typing ----
function liveCheck(fieldId) {
    var val = document.getElementById(fieldId).value.trim();

    if (fieldId === 'c_name') {
        if      (val === '')                       showError('c_name', '⚠️ Name is required.');
        else if (val.length < 3)                   showError('c_name', '⚠️ At least 3 characters.');
        else if (!/^[a-zA-Z\s]+$/.test(val))       showError('c_name', '⚠️ Letters and spaces only.');
        else                                       clearError('c_name');
    }

    if (fieldId === 'c_email') {
        var ep = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if      (val === '')       showError('c_email', '⚠️ Email is required.');
        else if (!ep.test(val))    showError('c_email', '⚠️ Enter a valid email address.');
        else                       clearError('c_email');
    }

    if (fieldId === 'c_phone') {
        if (val !== '' && !/^[6-9][0-9]{9}$/.test(val))
            showError('c_phone', '⚠️ Must be a valid 10-digit number starting with 6-9.');
        else
            clearError('c_phone');
    }

    if (fieldId === 'c_subject') {
        if (val === '') showError('c_subject', '⚠️ Please select a subject.');
        else            clearError('c_subject');
    }

    if (fieldId === 'c_message') {
        if      (val === '')         showError('c_message', '⚠️ Message is required.');
        else if (val.length < 20)    showError('c_message', '⚠️ At least 20 characters (' + val.length + '/20 typed).');
        else if (val.length > 500)   showError('c_message', '⚠️ Cannot exceed 500 characters.');
        else                         clearError('c_message');
    }
}

// ---- Character counter for message ----
function updateCounter() {
    var len = document.getElementById('c_message').value.length;
    var el  = document.getElementById('charCount');
    el.innerText = len;
    el.style.color = len > 450 ? '#ef4444' : len > 350 ? '#f59e0b' : '#94a3b8';
}

// ---- Show error ----
function showError(fieldId, message) {
    var input = document.getElementById(fieldId);
    var error = document.getElementById(fieldId + '-error');
    input.classList.add('input-error');
    input.classList.remove('input-success');
    error.innerText = message;
    error.style.display = 'block';
}

// ---- Clear error ----
function clearError(fieldId) {
    var input = document.getElementById(fieldId);
    var error = document.getElementById(fieldId + '-error');
    input.classList.remove('input-error');
    input.classList.add('input-success');
    error.style.display = 'none';
}

</script>

<style>
@keyframes shake {
    0%,100% { transform: translateX(0); }
    20%      { transform: translateX(-8px); }
    40%      { transform: translateX(8px); }
    60%      { transform: translateX(-5px); }
    80%      { transform: translateX(5px); }
}
.shake { animation: shake 0.5s ease; }
</style>

</body>
</html>