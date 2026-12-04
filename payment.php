<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

if (isDoctor()) { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
if (isAdmin())  { header("Location: http://localhost/medibook1/admin/index.php");      exit; }

// Check booking session exists
if (empty($_SESSION['booking'])) {
    header("Location: http://localhost/medibook1/doctors.php");
    exit;
}

$booking    = $_SESSION['booking'];
$user_id    = $_SESSION['user_id'];
$fees       = floatval($booking['fees']);
$error      = '';
$success    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = clean($_POST['payment_method'] ?? '');
    $txn_ref        = 'TXN' . strtoupper(uniqid());

    // Validate payment fields
    if (empty($payment_method)) {
        $error = "Please select a payment method.";
    } elseif ($payment_method === 'upi') {
        $upi_id = clean($_POST['upi_id'] ?? '');
        if (empty($upi_id)) {
            $error = "Please enter your UPI ID.";
        } elseif (!preg_match('/^[a-zA-Z0-9.\-_]+@[a-zA-Z]+$/', $upi_id)) {
            $error = "Please enter a valid UPI ID (e.g. name@upi).";
        }
    } elseif ($payment_method === 'card') {
        $card_num  = preg_replace('/\s/', '', $_POST['card_number'] ?? '');
        $card_name = clean($_POST['card_name'] ?? '');
        $card_exp  = clean($_POST['card_expiry'] ?? '');
        $card_cvv  = clean($_POST['card_cvv'] ?? '');
        if (strlen($card_num) !== 16 || !ctype_digit($card_num)) {
            $error = "Please enter a valid 16-digit card number.";
        } elseif (empty($card_name)) {
            $error = "Please enter the cardholder name.";
        } elseif (empty($card_exp) || !preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_exp)) {
            $error = "Please enter a valid expiry date (MM/YY).";
        } elseif (strlen($card_cvv) !== 3 || !ctype_digit($card_cvv)) {
            $error = "Please enter a valid 3-digit CVV.";
        }
    } elseif ($payment_method === 'netbanking') {
        $bank = clean($_POST['bank'] ?? '');
        if (empty($bank)) {
            $error = "Please select your bank.";
        }
    }

    if (!$error) {
        // Save appointment to DB
        $stmt = mysqli_prepare($conn,
            "INSERT INTO appointments
             (user_id, doctor_id, slot_id, appointment_date, notes, status)
             VALUES (?,?,?,?,?,'pending')");
        mysqli_stmt_bind_param($stmt, 'iiiss',
            $user_id,
            $booking['doctor_id'],
            $booking['slot_id'],
            $booking['appointment_date'],
            $booking['notes']);

        if (mysqli_stmt_execute($stmt)) {
            $apt_id = mysqli_insert_id($conn);
            // Clear booking session
            unset($_SESSION['booking']);
            $success = true;
        } else {
            $error = "Booking failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-wrapper">

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <div class="nav-buttons">
        <a href="doctors.php" class="btn btn-light btn-sm">← Back</a>
        <a href="logout.php"  class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="section" style="max-width:580px">

    <!-- SUCCESS PAGE -->
    <?php if ($success): ?>
    <div class="card card-green" style="text-align:center; padding:40px">
        <div style="font-size:4rem; margin-bottom:16px">✅</div>
        <h2 style="color:#166534; font-size:1.5rem; font-weight:800; margin-bottom:10px">
            Payment Successful!
        </h2>
        <p style="color:#64748b; margin-bottom:6px">
            Your appointment has been booked successfully.
        </p>
        <p style="color:#64748b; font-size:0.875rem; margin-bottom:24px">
            Transaction Ref: <strong style="color:#0d9488"><?= $txn_ref ?></strong>
        </p>

        <div class="booking-summary" style="text-align:left; margin-bottom:24px">
            <strong>📋 Booking Summary</strong><br><br>
            Doctor: <strong>Dr. <?= clean($booking['doctor_name'] ?? '') ?></strong><br>
            Specialty: <?= clean($booking['specialty'] ?? '') ?><br>
            Date: <?= date('d M Y', strtotime($booking['appointment_date'] ?? 'now')) ?><br>
            Amount Paid: <strong style="color:#0d9488">₹<?= number_format($fees) ?></strong><br>
            Status: <span class="badge badge-yellow">Pending Confirmation</span>
        </div>

        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap">
            <a href="my-appointments.php" class="btn btn-primary">
                📅 View My Appointments
            </a>
            <a href="doctors.php" class="btn btn-outline">
                🔍 Book Another
            </a>
        </div>
    </div>

    <?php else: ?>

    <!-- PAYMENT HEADER -->
    <h1 class="page-title" style="text-align:center; margin-bottom:6px">💳 Payment</h1>
    <p style="text-align:center; color:#64748b; margin-bottom:24px; font-size:0.875rem">
        Complete your payment to confirm the appointment
    </p>

    <!-- BOOKING SUMMARY CARD -->
    <div class="card card-teal" style="margin-bottom:20px">
        <div class="card-title">📋 Booking Summary</div>
        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size:0.875rem">
            <div>
                <div style="color:#64748b">Doctor</div>
                <div style="font-weight:700; color:#1e293b">Dr. <?= clean($booking['doctor_name']) ?></div>
            </div>
            <div>
                <div style="color:#64748b">Specialty</div>
                <div style="font-weight:600; color:#0d9488"><?= clean($booking['specialty']) ?></div>
            </div>
            <div>
                <div style="color:#64748b">Date</div>
                <div style="font-weight:600">📅 <?= date('d M Y', strtotime($booking['appointment_date'])) ?></div>
            </div>
            <div>
                <div style="color:#64748b">Amount</div>
                <div style="font-weight:800; font-size:1.2rem; color:#0d9488">
                    ₹<?= number_format($fees) ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <!-- PAYMENT FORM -->
    <div class="card card-blue">
        <div class="card-title">💳 Select Payment Method</div>

        <form method="POST" id="paymentForm" onsubmit="return validatePayment()">

            <!-- PAYMENT METHOD TABS -->
            <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap">
                <label class="pay-tab" id="tab-upi" onclick="showMethod('upi')">
                    <input type="radio" name="payment_method" value="upi" id="pm_upi" style="display:none">
                    <span style="font-size:1.3rem">📱</span>
                    <span>UPI</span>
                </label>
                <label class="pay-tab" id="tab-card" onclick="showMethod('card')">
                    <input type="radio" name="payment_method" value="card" id="pm_card" style="display:none">
                    <span style="font-size:1.3rem">💳</span>
                    <span>Card</span>
                </label>
                <label class="pay-tab" id="tab-netbanking" onclick="showMethod('netbanking')">
                    <input type="radio" name="payment_method" value="netbanking" id="pm_netbanking" style="display:none">
                    <span style="font-size:1.3rem">🏦</span>
                    <span>Net Banking</span>
                </label>
            </div>

            <!-- UPI -->
            <div id="method-upi" class="pay-method" style="display:none">
                <div class="card card-teal" style="padding:16px; margin-bottom:16px">
                    <div style="text-align:center; margin-bottom:16px">
                        <div style="font-size:3rem">📱</div>
                        <div style="font-weight:700; color:#1e293b; margin:8px 0">
                            Pay via UPI
                        </div>
                        <div style="font-size:0.82rem; color:#64748b">
                            Enter your UPI ID to pay ₹<?= number_format($fees) ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>UPI ID *</label>
                        <input type="text" name="upi_id" id="upi_id"
                               placeholder="yourname@upi / yourname@okaxis"
                               oninput="liveCheckUPI()">
                        <div class="error-msg" id="upi_id-error"></div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:8px">
                        <span style="font-size:0.75rem; color:#64748b">Popular:</span>
                        <button type="button" class="btn btn-light btn-sm"
                                onclick="document.getElementById('upi_id').value='name@okaxis'">
                            @okaxis
                        </button>
                        <button type="button" class="btn btn-light btn-sm"
                                onclick="document.getElementById('upi_id').value='name@paytm'">
                            @paytm
                        </button>
                        <button type="button" class="btn btn-light btn-sm"
                                onclick="document.getElementById('upi_id').value='name@gpay'">
                            @gpay
                        </button>
                    </div>
                </div>
            </div>

            <!-- CARD -->
            <div id="method-card" class="pay-method" style="display:none">
                <div class="card card-blue" style="padding:16px; margin-bottom:16px">

                    <!-- Card preview -->
                    <div id="cardPreview" style="background:linear-gradient(135deg,#0d9488,#0ea5e9);
                         border-radius:12px; padding:20px; margin-bottom:16px; color:white">
                        <div style="font-size:0.75rem; opacity:0.8; margin-bottom:16px">
                            MediBook Card
                        </div>
                        <div id="previewNumber" style="font-size:1.1rem; font-weight:700;
                             letter-spacing:3px; margin-bottom:16px; font-family:monospace">
                            •••• •••• •••• ••••
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:0.82rem">
                            <div>
                                <div style="opacity:0.7; font-size:0.7rem">CARDHOLDER</div>
                                <div id="previewName">YOUR NAME</div>
                            </div>
                            <div>
                                <div style="opacity:0.7; font-size:0.7rem">EXPIRY</div>
                                <div id="previewExpiry">MM/YY</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Card Number *</label>
                        <input type="text" name="card_number" id="card_number"
                               placeholder="1234 5678 9012 3456"
                               maxlength="19"
                               oninput="formatCard(this); liveCheckCard('card_number')">
                        <div class="error-msg" id="card_number-error"></div>
                    </div>

                    <div class="form-group">
                        <label>Cardholder Name *</label>
                        <input type="text" name="card_name" id="card_name"
                               placeholder="Name as on card"
                               oninput="document.getElementById('previewName').innerText=this.value.toUpperCase()||'YOUR NAME'; liveCheckCard('card_name')">
                        <div class="error-msg" id="card_name-error"></div>
                    </div>

                    <div class="admin-form-grid">
                        <div class="form-group">
                            <label>Expiry Date *</label>
                            <input type="text" name="card_expiry" id="card_expiry"
                                   placeholder="MM/YY" maxlength="5"
                                   oninput="formatExpiry(this); liveCheckCard('card_expiry')">
                            <div class="error-msg" id="card_expiry-error"></div>
                        </div>
                        <div class="form-group">
                            <label>CVV *</label>
                            <input type="password" name="card_cvv" id="card_cvv"
                                   placeholder="•••" maxlength="3"
                                   oninput="liveCheckCard('card_cvv')">
                            <div class="error-msg" id="card_cvv-error"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NET BANKING -->
            <div id="method-netbanking" class="pay-method" style="display:none">
                <div class="card card-green" style="padding:16px; margin-bottom:16px">
                    <div class="form-group">
                        <label>Select Your Bank *</label>
                        <select name="bank" id="bank_select" onchange="liveCheckBank()">
                            <option value="">-- Select Bank --</option>
                            <option value="SBI">State Bank of India (SBI)</option>
                            <option value="HDFC">HDFC Bank</option>
                            <option value="ICICI">ICICI Bank</option>
                            <option value="Axis">Axis Bank</option>
                            <option value="Kotak">Kotak Mahindra Bank</option>
                            <option value="PNB">Punjab National Bank (PNB)</option>
                            <option value="BOB">Bank of Baroda</option>
                            <option value="Canara">Canara Bank</option>
                            <option value="Union">Union Bank of India</option>
                            <option value="Yes">Yes Bank</option>
                        </select>
                        <div class="error-msg" id="bank-error"></div>
                    </div>
                    <div class="alert alert-info" style="margin-top:8px">
                        ℹ️ You will be redirected to your bank's secure portal to complete payment.
                    </div>
                </div>
            </div>

            <!-- SELECT A METHOD PLACEHOLDER -->
            <div id="method-none" style="text-align:center; padding:30px; color:#94a3b8">
                <div style="font-size:2.5rem; margin-bottom:10px">💳</div>
                <p style="font-size:0.875rem">Select a payment method above to continue</p>
            </div>

            <!-- AMOUNT & SUBMIT -->
            <div style="background:#f0fdf4; border:1px solid #ccfbf1; border-radius:10px;
                        padding:16px; margin-bottom:16px; display:flex;
                        justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px">
                <div>
                    <div style="font-size:0.82rem; color:#64748b">Total Amount</div>
                    <div style="font-size:1.5rem; font-weight:800; color:#0d9488">
                        ₹<?= number_format($fees) ?>
                    </div>
                </div>
                <div style="font-size:0.75rem; color:#94a3b8; display:flex; align-items:center; gap:6px">
                    🔒 Secure Payment
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="payBtn"
                    style="font-size:1rem; padding:14px">
                💳 Pay ₹<?= number_format($fees) ?> Now
            </button>

            <p style="text-align:center; font-size:0.78rem; color:#94a3b8; margin-top:12px">
                🔒 Your payment is 100% secure and encrypted
            </p>

        </form>
    </div>

    <div style="text-align:center; margin-top:12px">
        <a href="javascript:history.back()" style="color:#64748b; font-size:0.875rem">
            ← Go Back
        </a>
    </div>

    <?php endif; ?>
</div>

<footer>
    <p>🏥 <strong>MediBook</strong> — Your Health Partner</p>
    <p class="footer-copy">© 2025 MediBook. All rights reserved.</p>
</footer>

<script>
var activeMethod = '';

// ---- Show payment method panel ----
function showMethod(method) {
    activeMethod = method;
    document.querySelectorAll('.pay-method').forEach(function(el) {
        el.style.display = 'none';
    });
    document.querySelectorAll('.pay-tab').forEach(function(el) {
        el.classList.remove('pay-tab-active');
    });
    document.getElementById('method-none').style.display = 'none';
    document.getElementById('method-' + method).style.display = 'block';
    document.getElementById('tab-' + method).classList.add('pay-tab-active');
    document.getElementById('pm_' + method).checked = true;
}

// ---- Format card number with spaces ----
function formatCard(input) {
    var v = input.value.replace(/\D/g, '').substring(0, 16);
    var formatted = v.match(/.{1,4}/g);
    input.value = formatted ? formatted.join(' ') : v;
    // Update preview
    var display = v.padEnd(16,'•').match(/.{1,4}/g).join(' ');
    document.getElementById('previewNumber').innerText = display;
}

// ---- Format expiry MM/YY ----
function formatExpiry(input) {
    var v = input.value.replace(/\D/g,'');
    if (v.length >= 2) v = v.substring(0,2) + '/' + v.substring(2,4);
    input.value = v;
    document.getElementById('previewExpiry').innerText = v || 'MM/YY';
}

// ---- Main validation ----
function validatePayment() {
    var valid = true;

    if (!activeMethod) {
        alert('⚠️ Please select a payment method.');
        return false;
    }

    if (activeMethod === 'upi') {
        var upi = document.getElementById('upi_id').value.trim();
        if (!upi) { showErr('upi_id','⚠️ UPI ID is required.'); valid=false; }
        else if (!/^[a-zA-Z0-9.\-_]+@[a-zA-Z]+$/.test(upi)) {
            showErr('upi_id','⚠️ Enter valid UPI ID (e.g. name@upi)'); valid=false;
        } else clearErr('upi_id');
    }

    if (activeMethod === 'card') {
        var num = document.getElementById('card_number').value.replace(/\s/g,'');
        if (num.length !== 16 || !/^\d+$/.test(num)) {
            showErr('card_number','⚠️ Enter valid 16-digit card number.'); valid=false;
        } else clearErr('card_number');

        var name = document.getElementById('card_name').value.trim();
        if (!name) { showErr('card_name','⚠️ Cardholder name is required.'); valid=false; }
        else clearErr('card_name');

        var exp = document.getElementById('card_expiry').value;
        if (!exp || !/^(0[1-9]|1[0-2])\/([0-9]{2})$/.test(exp)) {
            showErr('card_expiry','⚠️ Enter valid expiry MM/YY.'); valid=false;
        } else clearErr('card_expiry');

        var cvv = document.getElementById('card_cvv').value;
        if (cvv.length !== 3 || !/^\d+$/.test(cvv)) {
            showErr('card_cvv','⚠️ Enter valid 3-digit CVV.'); valid=false;
        } else clearErr('card_cvv');
    }

    if (activeMethod === 'netbanking') {
        var bank = document.getElementById('bank_select').value;
        if (!bank) { showErr('bank_select','⚠️ Please select your bank.'); valid=false; }
        else clearErr('bank_select');
    }

    if (!valid) {
        var btn = document.getElementById('payBtn');
        btn.classList.add('shake');
        setTimeout(function(){ btn.classList.remove('shake'); }, 500);
    } else {
        document.getElementById('payBtn').innerText = '⏳ Processing Payment...';
        document.getElementById('payBtn').disabled  = true;
    }
    return valid;
}

// ---- Live checks ----
function liveCheckUPI() {
    var v = document.getElementById('upi_id').value.trim();
    if (!v) showErr('upi_id','⚠️ UPI ID required.');
    else if (!/^[a-zA-Z0-9.\-_]+@[a-zA-Z]+$/.test(v)) showErr('upi_id','⚠️ Invalid UPI ID.');
    else clearErr('upi_id');
}
function liveCheckCard(id) {
    if (id==='card_number') {
        var v = document.getElementById('card_number').value.replace(/\s/g,'');
        if (v.length < 16) showErr('card_number','⚠️ 16 digits required ('+ v.length +'/16).');
        else clearErr('card_number');
    }
    if (id==='card_name') {
        var v = document.getElementById('card_name').value.trim();
        if (!v) showErr('card_name','⚠️ Name required.'); else clearErr('card_name');
    }
    if (id==='card_expiry') {
        var v = document.getElementById('card_expiry').value;
        if (!v||!/^(0[1-9]|1[0-2])\/([0-9]{2})$/.test(v)) showErr('card_expiry','⚠️ MM/YY format.');
        else clearErr('card_expiry');
    }
    if (id==='card_cvv') {
        var v = document.getElementById('card_cvv').value;
        if (v.length < 3) showErr('card_cvv','⚠️ 3 digits required.'); else clearErr('card_cvv');
    }
}
function liveCheckBank() {
    var v = document.getElementById('bank_select').value;
    if (!v) showErr('bank_select','⚠️ Select a bank.'); else clearErr('bank_select');
}

function showErr(id, msg) {
    var el = document.getElementById(id);
    var er = document.getElementById(id+'-error');
    if (el) { el.classList.add('input-error'); el.classList.remove('input-success'); }
    if (er) { er.innerText=msg; er.style.display='block'; }
}
function clearErr(id) {
    var el = document.getElementById(id);
    var er = document.getElementById(id+'-error');
    if (el) { el.classList.remove('input-error'); el.classList.add('input-success'); }
    if (er) { er.style.display='none'; }
}
</script>

<style>
.pay-tab {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 12px 20px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    cursor: pointer;
    font-size: 0.82rem;
    font-weight: 600;
    color: #64748b;
    transition: all 0.3s;
    background: white;
    min-width: 80px;
}
.pay-tab:hover { border-color: #0d9488; color: #0d9488; background: #f0fdf4; }
.pay-tab-active { border-color: #0d9488 !important; color: #0d9488 !important; background: #f0fdf4 !important; }

@keyframes shake {
    0%,100%{transform:translateX(0)} 20%{transform:translateX(-8px)}
    40%{transform:translateX(8px)} 60%{transform:translateX(-5px)} 80%{transform:translateX(5px)}
}
.shake { animation:shake 0.5s ease; }
</style>

</body>
</html>