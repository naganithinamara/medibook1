<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

$id     = intval($_GET['id'] ?? 0);
$doctor = getDoctor($conn, $id);

if (!$doctor) {
    echo "<div style='text-align:center;padding:80px;color:#888'>Doctor not found. <a href='doctors.php' style='color:#c9a84c'>Go back</a></div>";
    exit;
}

$rating  = getDoctorRating($conn, $id);
$slots   = getTimeSlots($conn, $id);

$sql     = "SELECT r.*, u.name AS reviewer FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.doctor_id = ? ORDER BY r.created_at DESC";
$stmt    = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$reviews = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($doctor['name']) ?> — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <div></div>
    <div class="nav-buttons">
        <a href="doctors.php" class="btn btn-dark btn-sm">← All Doctors</a>
        <?php if (isLoggedIn()): ?>
            <a href="logout.php" class="btn btn-primary btn-sm">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary btn-sm">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="doctor-profile-section">

    <!-- HEADER CARD -->
    <div class="card doctor-header-card">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($doctor['name']) ?>&background=c9a84c&color=0a0a0a&size=120"
             class="doctor-profile-img">
        <div style="flex:1">
            <div class="doctor-profile-name"><?= clean($doctor['name']) ?></div>
            <div class="doctor-profile-specialty"><?= clean($doctor['specialty']) ?></div>
            <div class="doctor-profile-meta">
                <span>📅 <?= $doctor['experience'] ?> years experience</span>
                <span>💰 Fees: <strong style="color:var(--white)">₹<?= number_format($doctor['fees']) ?></strong></span>
                <span>📞 <?= clean($doctor['phone'] ?? 'Not listed') ?></span>
            </div>
            <?php if ($rating['total'] > 0): ?>
            <div class="doctor-profile-rating">
                <?= showStars(round($rating['avg_rating'])) ?>
                <strong style="color:var(--white)"><?= number_format($rating['avg_rating'], 1) ?></strong>
                <span style="color:var(--text-muted); font-size:0.875rem">(<?= $rating['total'] ?> reviews)</span>
            </div>
            <?php endif; ?>
        </div>
        <a href="book-appointment.php?doctor_id=<?= $id ?>" class="btn btn-primary btn-book">📅 Book Appointment</a>
    </div>

    <!-- ABOUT + SLOTS -->
    <div class="doctor-profile-grid">
        <div class="card">
            <div class="card-title">👨‍⚕️ About Doctor</div>
            <p class="text-gray" style="line-height:1.8"><?= nl2br(clean($doctor['bio'] ?? 'No bio available.')) ?></p>
        </div>

        <div class="card">
            <div class="card-title">📅 Available Time Slots</div>
            <?php if (empty($slots)): ?>
                <p class="text-gray">No slots available yet.</p>
            <?php else: ?>
                <div class="slots-list">
                    <?php foreach ($slots as $slot): ?>
                    <div class="slot-item">
                        <strong style="color:var(--text)"><?= clean($slot['day_of_week']) ?></strong>
                        <span><?= date('h:i A', strtotime($slot['start_time'])) ?> - <?= date('h:i A', strtotime($slot['end_time'])) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- REVIEWS -->
    <!-- PATIENT REVIEWS SECTION -->
    <?php if (!empty($reviews)): ?>
    <div class="card">
        <div class="card-title">⭐ Patient Reviews</div>
        <div class="reviews-list">
            <?php foreach ($reviews as $r): ?>
            <div class="review-item">
                <div class="review-header">
                    <strong style="color:var(--white)"><?= clean($r['reviewer']) ?></strong>
                    <span><?= showStars($r['rating']) ?></span>
                </div>
                <p class="text-gray"><?= clean($r['comment']) ?></p>
                <small class="text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></small>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<footer><p>🏥 <strong>MediBook</strong> — Premium Healthcare | © 2025</p></footer>
</body>
</html>