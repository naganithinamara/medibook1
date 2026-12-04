<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

if (isDoctor()) { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
if (isAdmin())  { header("Location: http://localhost/medibook1/admin/index.php");      exit; }

$doctor_id = intval($_GET['doctor_id'] ?? 0);
$doctor    = getDoctor($conn, $doctor_id);

if (!$doctor) {
    echo "<div style='text-align:center;padding:80px;font-family:Poppins,sans-serif'>
          ❌ Doctor not found. <a href='doctors.php' style='color:#0d9488'>Go back</a></div>";
    exit;
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot_id  = intval($_POST['slot_id']          ?? 0);
    $apt_date = clean($_POST['appointment_date']  ?? '');
    $notes    = clean($_POST['notes']             ?? '');

    if (!$slot_id) {
        $error = "Please select a time slot.";
    } elseif (!$apt_date) {
        $error = "Please choose an appointment date.";
    } elseif ($apt_date <= date('Y-m-d')) {
        $error = "Please choose a future date (tomorrow or later).";
    } else {
        // Check duplicate
        $stmt = mysqli_prepare($conn,
            "SELECT id FROM appointments
             WHERE doctor_id=? AND slot_id=? AND appointment_date=? AND status!='cancelled'");
        mysqli_stmt_bind_param($stmt, 'iis', $doctor_id, $slot_id, $apt_date);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "This slot is already booked on that date. Please choose another slot or date.";
        } else {
            // Store booking details in session and redirect to payment
            $_SESSION['booking'] = [
                'doctor_id'        => $doctor_id,
                'slot_id'          => $slot_id,
                'appointment_date' => $apt_date,
                'notes'            => $notes,
                'doctor_name'      => $doctor['name'],
                'specialty'        => $doctor['specialty'],
                'fees'             => $doctor['fees'],
            ];
            header("Location: http://localhost/medibook1/payment.php");
            exit;
        }
    }
}

$slots      = getTimeSlots($conn, $doctor_id);
$ratingData = getDoctorRating($conn, $doctor_id);
$avgRating  = $ratingData['avg_rating'] ?? 0;
$minDate    = date('Y-m-d', strtotime('+1 day'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <div class="nav-buttons">
        <a href="doctors.php"  class="btn btn-light btn-sm">← Back</a>
        <a href="logout.php"   class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="booking-section">

    <h1 class="page-title" style="text-align:center; margin-bottom:28px">📅 Book Appointment</h1>

    <!-- STEPS -->
    <div class="steps">
        <div class="step active"><span class="step-num">1</span> Select Slot</div>
        <span class="step-arrow">→</span>
        <div class="step active"><span class="step-num">2</span> Pick Date</div>
        <span class="step-arrow">→</span>
        <div class="step active"><span class="step-num">3</span> Confirm</div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
        <div style="text-align:center; margin-top:20px">
            <a href="my-appointments.php" class="btn btn-primary">View My Appointments →</a>
        </div>
    <?php else: ?>

    <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <!-- DOCTOR INFO CARD -->
    <div class="card card-teal doctor-booking-card">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($doctor['name']) ?>&background=0d9488&color=fff&size=80"
             class="doctor-booking-img">
        <div>
            <div class="doctor-booking-name">Dr. <?= clean($doctor['name']) ?></div>
            <div class="doctor-booking-specialty"><?= clean($doctor['specialty']) ?></div>
            <div class="doctor-booking-meta">
                🎓 <?= $doctor['experience'] ?> yrs experience &nbsp;|&nbsp;
                💰 ₹<?= number_format((float)$doctor['fees']) ?> per visit
                <?php if ($avgRating > 0): ?>
                    &nbsp;|&nbsp; ⭐ <?= number_format((float)$avgRating, 1) ?>/5
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- BOOKING FORM -->
    <div class="card">
        <form method="POST" id="bookingForm" onsubmit="return validateBooking()">

            <!-- STEP 1: TIME SLOT -->
            <div class="booking-step-title">Step 1: Select a Time Slot *</div>

            <?php if (empty($slots)): ?>
                <div class="alert alert-info">
                    ℹ️ No time slots available for this doctor yet.
                    Please check back later or choose another doctor.
                </div>
            <?php else: ?>
                <div class="slots-grid" id="slotsGrid">
                    <?php foreach ($slots as $slot): ?>
                        <div class="slot-btn"
                             onclick="selectSlot(this, <?= $slot['id'] ?>)"
                             data-slot="<?= $slot['id'] ?>">
                            🕐 <?= date('h:i A', strtotime($slot['start_time'])) ?><br>
                            <small class="text-gray"><?= clean($slot['day_of_week']) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="slot_id" id="slotInput" value="">
                <div class="error-msg" id="slot-error"></div>
            <?php endif; ?>

            <hr class="divider">

            <!-- STEP 2: DATE -->
            <div class="booking-step-title">Step 2: Choose a Date *</div>
            <div class="form-group">
                <input type="date" name="appointment_date" id="aptDate"
                       min="<?= $minDate ?>"
                       oninput="liveCheckDate()"
                       onchange="liveCheckDate()">
                <div class="error-msg" id="date-error"></div>
            </div>

            <hr class="divider">

            <!-- STEP 3: NOTES -->
            <div class="booking-step-title">Step 3: Notes (Optional)</div>
            <div class="form-group">
                <textarea name="notes" id="aptNotes"
                          placeholder="Describe your symptoms or reason for visit..."
                          oninput="updateNotesCount()"></textarea>
                <div style="text-align:right; font-size:0.78rem; color:#94a3b8; margin-top:4px">
                    <span id="notesCount">0</span> / 300 characters
                </div>
                <div class="error-msg" id="notes-error"></div>
            </div>

            <hr class="divider">

            <!-- SUMMARY -->
            <div class="booking-summary">
                <strong>📋 Summary</strong><br><br>
                Doctor: <strong>Dr. <?= clean($doctor['name']) ?></strong><br>
                Specialty: <?= clean($doctor['specialty']) ?><br>
                Consultation Fees: <strong>₹<?= number_format((float)$doctor['fees']) ?></strong><br>
                Selected Slot: <span id="summarySlot" style="color:#0d9488; font-weight:600">Not selected yet</span><br>
                Selected Date: <span id="summaryDate" style="color:#0d9488; font-weight:600">Not selected yet</span><br>
                Status after booking: <span class="badge badge-yellow">Pending</span>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="bookBtn">
                ✅ Confirm Booking
            </button>

        </form>
    </div>

    <?php endif; ?>
</div>

<footer>
    <p>🏥 <strong>MediBook</strong> — Your Health Partner</p>
    <p class="footer-copy">© 2025 MediBook. All rights reserved.</p>
</footer>

<!-- ===== JAVASCRIPT VALIDATION ===== -->
<script>
var selectedSlotText = '';

// ---- Select slot ----
function selectSlot(el, id) {
    document.querySelectorAll('.slot-btn').forEach(function(s) {
        s.classList.remove('selected');
    });
    el.classList.add('selected');
    document.getElementById('slotInput').value = id;

    // Update summary
    selectedSlotText = el.innerText.replace('\n', ' ');
    document.getElementById('summarySlot').innerText = selectedSlotText;

    // Clear slot error
    var er = document.getElementById('slot-error');
    er.style.display = 'none';
}

// ---- Live date check ----
function liveCheckDate() {
    var val     = document.getElementById('aptDate').value;
    var minDate = '<?= $minDate ?>';
    var error   = document.getElementById('date-error');
    var input   = document.getElementById('aptDate');

    if (val === '') {
        showError('aptDate', 'date-error', '⚠️ Please choose an appointment date.');
    } else if (val <= '<?= date('Y-m-d') ?>') {
        showError('aptDate', 'date-error', '⚠️ Date must be tomorrow or later.');
    } else {
        clearError('aptDate', 'date-error');
        // Update summary
        var dateObj = new Date(val);
        var options = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
        document.getElementById('summaryDate').innerText =
            dateObj.toLocaleDateString('en-IN', options);
    }
}

// ---- Notes counter ----
function updateNotesCount() {
    var len = document.getElementById('aptNotes').value.length;
    var el  = document.getElementById('notesCount');
    el.innerText = len;
    el.style.color = len > 250 ? '#f59e0b' : len > 300 ? '#ef4444' : '#94a3b8';

    if (len > 300) {
        showError('aptNotes', 'notes-error', '⚠️ Notes cannot exceed 300 characters.');
    } else {
        clearError('aptNotes', 'notes-error');
    }
}

// ---- Main validation on submit ----
function validateBooking() {
    var valid = true;

    // Check slot selected
    var slotId = document.getElementById('slotInput').value;
    if (!slotId) {
        var er = document.getElementById('slot-error');
        er.innerText = '⚠️ Please select a time slot first.';
        er.style.display = 'block';
        valid = false;
    } else {
        var er = document.getElementById('slot-error');
        er.style.display = 'none';
    }

    // Check date selected and valid
    var date = document.getElementById('aptDate').value;
    if (date === '') {
        showError('aptDate', 'date-error', '⚠️ Please choose an appointment date.');
        valid = false;
    } else if (date <= '<?= date('Y-m-d') ?>') {
        showError('aptDate', 'date-error', '⚠️ Date must be tomorrow or later.');
        valid = false;
    } else {
        clearError('aptDate', 'date-error');
    }

    // Check notes length
    var notes = document.getElementById('aptNotes').value;
    if (notes.length > 300) {
        showError('aptNotes', 'notes-error', '⚠️ Notes cannot exceed 300 characters.');
        valid = false;
    } else {
        clearError('aptNotes', 'notes-error');
    }

    if (!valid) {
        // Shake button
        var btn = document.getElementById('bookBtn');
        btn.classList.add('shake');
        setTimeout(function() { btn.classList.remove('shake'); }, 500);

        // Scroll to first error
        var firstErr = document.querySelector('.error-msg[style*="block"]');
        if (firstErr) firstErr.scrollIntoView({ behavior:'smooth', block:'center' });

    } else {
        // Loading state
        document.getElementById('bookBtn').innerText = '⏳ Booking...';
        document.getElementById('bookBtn').disabled  = true;
    }

    return valid;
}

// ---- Show error ----
function showError(inputId, errorId, msg) {
    var input = document.getElementById(inputId);
    var error = document.getElementById(errorId);
    if (input) {
        input.classList.add('input-error');
        input.classList.remove('input-success');
    }
    if (error) {
        error.innerText     = msg;
        error.style.display = 'block';
    }
}

// ---- Clear error ----
function clearError(inputId, errorId) {
    var input = document.getElementById(inputId);
    var error = document.getElementById(errorId);
    if (input) {
        input.classList.remove('input-error');
        input.classList.add('input-success');
    }
    if (error) {
        error.style.display = 'none';
    }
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