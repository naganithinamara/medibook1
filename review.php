<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

if (isDoctor()) { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
if (isAdmin())  { header("Location: http://localhost/medibook1/admin/index.php");      exit; }

$user_id       = $_SESSION['user_id'];
$appointment_id = intval($_GET['apt_id'] ?? 0);

// Verify appointment belongs to this user and is completed
$stmt = mysqli_prepare($conn,
    "SELECT a.*, d.id AS doctor_id, u.name AS doctor_name,
            s.name AS specialty, s.icon
     FROM appointments a
     JOIN doctors d      ON a.doctor_id   = d.id
     JOIN users u        ON d.user_id     = u.id
     JOIN specializations s ON d.specialty_id = s.id
     WHERE a.id = ? AND a.user_id = ? AND a.status = 'completed'");
mysqli_stmt_bind_param($stmt, 'ii', $appointment_id, $user_id);
mysqli_stmt_execute($stmt);
$apt = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$apt) {
    echo "<div style='text-align:center;padding:80px;font-family:Poppins,sans-serif'>
          ❌ Appointment not found or not completed.
          <br><br><a href='my-appointments.php' style='color:#0d9488'>← Back to Appointments</a></div>";
    exit;
}

$doctor_id = $apt['doctor_id'];

// Check if already reviewed
$chk = mysqli_prepare($conn,
    "SELECT id FROM reviews WHERE user_id = ? AND doctor_id = ?");
mysqli_stmt_bind_param($chk, 'ii', $user_id, $doctor_id);
mysqli_stmt_execute($chk);
mysqli_stmt_store_result($chk);
$alreadyReviewed = mysqli_stmt_num_rows($chk) > 0;

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyReviewed) {
    $rating  = intval($_POST['rating']  ?? 0);
    $comment = clean($_POST['comment']  ?? '');

    if ($rating < 1 || $rating > 5) {
        $message = ['type'=>'error', 'text'=>'Please select a rating between 1 and 5.'];
    } elseif (empty($comment)) {
        $message = ['type'=>'error', 'text'=>'Please write a comment.'];
    } elseif (strlen($comment) < 10) {
        $message = ['type'=>'error', 'text'=>'Comment must be at least 10 characters.'];
    } else {
        $ins = mysqli_prepare($conn,
            "INSERT INTO reviews (user_id, doctor_id, rating, comment)
             VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'iiis', $user_id, $doctor_id, $rating, $comment);
        if (mysqli_stmt_execute($ins)) {
            $message     = ['type'=>'success',
                'text'=>'Thank you! Your review has been submitted successfully.'];
            $alreadyReviewed = true;
        } else {
            $message = ['type'=>'error', 'text'=>'Failed to submit review. Please try again.'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Doctor — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-wrapper">

<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <div class="nav-buttons">
        <a href="my-appointments.php" class="btn btn-light btn-sm">← My Appointments</a>
        <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
    </div>
</nav>

<div class="section" style="max-width:560px">
    <h1 class="page-title" style="text-align:center">⭐ Rate Your Doctor</h1>

    <!-- DOCTOR CARD -->
    <div class="card card-teal" style="display:flex; gap:16px; align-items:center; margin-bottom:24px">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($apt['doctor_name']) ?>&background=0d9488&color=fff&size=70"
             style="width:70px; height:70px; border-radius:50%; border:3px solid #ccfbf1; flex-shrink:0">
        <div>
            <div style="font-size:1.1rem; font-weight:800; color:#1e293b">
                Dr. <?= clean($apt['doctor_name']) ?>
            </div>
            <div class="doctor-specialty"><?= $apt['icon'] ?> <?= clean($apt['specialty']) ?></div>
            <div style="font-size:0.82rem; color:#64748b">
                📅 Appointment: <?= date('d M Y', strtotime($apt['appointment_date'])) ?>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $message['type']==='success'?'success':'error' ?>">
            <?= $message['text'] ?>
        </div>
    <?php endif; ?>

<?php if ($alreadyReviewed && (!is_array($message) || $message['type'] !== 'error')): ?>
    <!-- Already reviewed -->
        <div class="card card-green" style="text-align:center; padding:30px">
            <div style="font-size:3rem; margin-bottom:12px">✅</div>
            <h3 style="color:#166534; margin-bottom:8px">Review Submitted!</h3>
            <p style="color:#64748b; font-size:0.9rem">
                You have already reviewed Dr. <?= clean($apt['doctor_name']) ?>.
            </p>
            <a href="my-appointments.php" class="btn btn-primary" style="margin-top:16px">
                ← Back to Appointments
            </a>
            <a href="doctor-profile.php?id=<?= $doctor_id ?>" class="btn btn-outline" style="margin-top:16px">
                View Doctor Profile
            </a>
        </div>
    <?php else: ?>

    <!-- REVIEW FORM -->
    <div class="card card-teal">
        <div class="card-title">📝 Write Your Review</div>

        <form method="POST" id="reviewForm" onsubmit="return validateReview()">

            <!-- STAR RATING -->
            <div class="form-group">
                <label>Your Rating *</label>
                <div class="star-rating" id="starRating">
                    <span class="star" data-value="1" onclick="setRating(1)">☆</span>
                    <span class="star" data-value="2" onclick="setRating(2)">☆</span>
                    <span class="star" data-value="3" onclick="setRating(3)">☆</span>
                    <span class="star" data-value="4" onclick="setRating(4)">☆</span>
                    <span class="star" data-value="5" onclick="setRating(5)">☆</span>
                </div>
                <div id="ratingText" style="font-size:0.82rem; color:#64748b; margin-top:6px">
                    Click a star to rate
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="0">
                <div class="error-msg" id="rating-error"></div>
            </div>

            <!-- COMMENT -->
            <div class="form-group">
                <label>Your Comment *</label>
                <textarea name="comment" id="reviewComment"
                          placeholder="Share your experience with this doctor... (minimum 10 characters)"
                          oninput="liveCheck('reviewComment'); updateCount()"
                          style="min-height:120px"></textarea>
                <div style="text-align:right; font-size:0.78rem; color:#94a3b8; margin-top:4px">
                    <span id="commentCount">0</span> / 500 characters
                </div>
                <div class="error-msg" id="comment-error"></div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
                ⭐ Submit Review
            </button>

        </form>
    </div>

    <?php endif; ?>

    <div style="text-align:center; margin-top:16px">
        <a href="my-appointments.php" style="color:#64748b; font-size:0.875rem">
            ← Back to My Appointments
        </a>
    </div>
</div>

<footer>
    <p>🏥 <strong>MediBook</strong> — Your Health Partner</p>
    <p class="footer-copy">© 2025 MediBook. All rights reserved.</p>
</footer>

<script>
var selectedRating = 0;
var ratingLabels   = ['','😞 Poor','😐 Fair','🙂 Good','😊 Very Good','🤩 Excellent'];

// ---- Set star rating ----
function setRating(val) {
    selectedRating = val;
    document.getElementById('ratingInput').value = val;
    var stars = document.querySelectorAll('.star');
    stars.forEach(function(s, i) {
        s.innerText    = i < val ? '⭐' : '☆';
        s.style.color  = i < val ? '#f59e0b' : '#cbd5e1';
    });
    document.getElementById('ratingText').innerText =
        ratingLabels[val] + ' (' + val + '/5)';
    document.getElementById('ratingText').style.color = '#f59e0b';

    // Clear rating error
    var er = document.getElementById('rating-error');
    er.style.display = 'none';
}

// ---- Hover effect ----
document.querySelectorAll('.star').forEach(function(star) {
    star.addEventListener('mouseover', function() {
        var val = parseInt(this.getAttribute('data-value'));
        document.querySelectorAll('.star').forEach(function(s, i) {
            s.innerText   = i < val ? '⭐' : '☆';
            s.style.color = i < val ? '#f59e0b' : '#cbd5e1';
        });
    });
    star.addEventListener('mouseleave', function() {
        // Restore selected rating
        document.querySelectorAll('.star').forEach(function(s, i) {
            s.innerText   = i < selectedRating ? '⭐' : '☆';
            s.style.color = i < selectedRating ? '#f59e0b' : '#cbd5e1';
        });
    });
});

// ---- Comment counter ----
function updateCount() {
    var len = document.getElementById('reviewComment').value.length;
    var el  = document.getElementById('commentCount');
    el.innerText    = len;
    el.style.color  = len > 450 ? '#ef4444' : len > 350 ? '#f59e0b' : '#94a3b8';
}

// ---- Live check ----
function liveCheck(id) {
    if (id === 'reviewComment') {
        var val = document.getElementById('reviewComment').value.trim();
        if (val === '')          showError('reviewComment','comment-error','⚠️ Comment is required.');
        else if (val.length < 10) showError('reviewComment','comment-error','⚠️ At least 10 characters ('+ val.length +'/10).');
        else if (val.length > 500) showError('reviewComment','comment-error','⚠️ Cannot exceed 500 characters.');
        else clearError('reviewComment','comment-error');
    }
}

// ---- Validate on submit ----
function validateReview() {
    var valid = true;

    // Rating
    if (selectedRating === 0) {
        var er = document.getElementById('rating-error');
        er.innerText     = '⚠️ Please select a star rating.';
        er.style.display = 'block';
        valid = false;
    }

    // Comment
    var comment = document.getElementById('reviewComment').value.trim();
    if (comment === '') {
        showError('reviewComment','comment-error','⚠️ Comment is required.'); valid=false;
    } else if (comment.length < 10) {
        showError('reviewComment','comment-error','⚠️ At least 10 characters.'); valid=false;
    } else if (comment.length > 500) {
        showError('reviewComment','comment-error','⚠️ Cannot exceed 500 characters.'); valid=false;
    } else {
        clearError('reviewComment','comment-error');
    }

    if (!valid) {
        var btn = document.getElementById('submitBtn');
        btn.classList.add('shake');
        setTimeout(function(){ btn.classList.remove('shake'); }, 500);
    } else {
        document.getElementById('submitBtn').innerText = '⏳ Submitting...';
        document.getElementById('submitBtn').disabled  = true;
    }
    return valid;
}

function showError(inputId, errorId, msg) {
    var el = document.getElementById(inputId);
    var er = document.getElementById(errorId);
    if (el) { el.classList.add('input-error'); el.classList.remove('input-success'); }
    if (er) { er.innerText = msg; er.style.display = 'block'; }
}
function clearError(inputId, errorId) {
    var el = document.getElementById(inputId);
    var er = document.getElementById(errorId);
    if (el) { el.classList.remove('input-error'); el.classList.add('input-success'); }
    if (er) { er.style.display = 'none'; }
}
</script>

<style>
.star-rating { display:flex; gap:8px; font-size:2rem; cursor:pointer; }
.star { color:#cbd5e1; transition:color 0.2s, transform 0.1s; }
.star:hover { transform:scale(1.2); }
@keyframes shake {
    0%,100%{transform:translateX(0)} 20%{transform:translateX(-8px)}
    40%{transform:translateX(8px)} 60%{transform:translateX(-5px)} 80%{transform:translateX(5px)}
}
.shake { animation:shake 0.5s ease; }
</style>

</body>
</html>