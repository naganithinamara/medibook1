<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

$specializations = getSpecializations($conn);
$doctors         = getDoctors($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook — Premium Healthcare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <button class="hamburger" onclick="toggleMenu()"></button>
    <ul class="nav-links" id="navLinks">
        <li><a href="index.php">Home</a></li>
        <li><a href="doctors.php">Doctors</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="faq.php">FAQs</a></li>
        <li><a href="contact.php">Contact</a></li>
        <?php if (isLoggedIn()): ?>
            <li><a href="dashboard.php">Dashboard</a></li>
        <?php endif; ?>
    </ul>
    <div class="nav-buttons">
        <?php if (isLoggedIn()): ?>
            <span class="nav-user">👤 <?= clean($_SESSION['user_name']) ?></span>
            <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-dark btn-sm">Login</a>
            <a href="register.php" class="btn btn-blue btn-sm">Register</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <h1>Your Health,<br><span>Our Priority</span> 🩺</h1>
    <p>Book appointments with top-rated doctors in just a few clicks. Fast, simple, reliable.</p>
    <form class="search-bar" action="doctors.php" method="GET">
        <input type="text" name="search" placeholder="Search doctor or specialty...">
        <button type="submit">🔍 Search</button>
    </form>
</section>

<!-- SPECIALIZATIONS -->
<div class="section-alt">
<div class="section" style="padding-bottom:50px">
    <h2 class="section-title">Browse by Specialty</h2>
    <p class="section-subtitle">Find the right specialist for your needs</p>
    <div class="grid-3">
        <?php foreach ($specializations as $spec): ?>
        <a href="doctors.php?specialty=<?= $spec['id'] ?>">
            <div class="card spec-card">
                <div class="spec-icon"><?= $spec['icon'] ?></div>
                <h3><?= clean($spec['name']) ?></h3>
                <p class="spec-desc"><?= clean($spec['description']) ?></p>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
</div>

<!-- TOP DOCTORS -->
<div class="section">
    <h2 class="section-title">Our Top Doctors</h2>
    <p class="section-subtitle">Experienced specialists ready to help you</p>
    <div class="grid-3">
        <?php foreach ($doctors as $doc):
            $rating = getDoctorRating($conn, $doc['id']);
        ?>
        <div class="card doctor-card">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($doc['name']) ?>&background=c9a84c&color=0a0a0a&size=90"
                 alt="<?= clean($doc['name']) ?>">
            <div class="doctor-name"><?= clean($doc['name']) ?></div>
            <div class="doctor-specialty"><?= clean($doc['specialty']) ?></div>
            <div class="doctor-meta">
                <span>📅 <?= $doc['experience'] ?> yrs</span>
                <span>💰 ₹<?= number_format($doc['fees']) ?></span>
            </div>
            <?php if ($rating['total'] > 0): ?>
                <div class="doctor-rating">
                    <?= showStars(round($rating['avg_rating'])) ?>
                    <small>(<?= $rating['total'] ?> reviews)</small>
                </div>
            <?php else: ?>
                <p class="no-reviews">No reviews yet</p>
            <?php endif; ?>
            <span class="badge badge-green" style="margin-bottom:14px">✅ Available</span>
            <div class="doctor-actions">
                <a href="doctor-profile.php?id=<?= $doc['id'] ?>" class="btn btn-dark btn-sm">Profile</a>
                <a href="book-appointment.php?doctor_id=<?= $doc['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div style="text-align:center; margin-top:36px">
        <a href="doctors.php" class="btn btn-primary btn-lg">View All Doctors →</a>
    </div>
</div>

<!-- HOW IT WORKS -->
<div class="section-alt">
<div class="section">
    <h2 class="section-title">How It Works</h2>
    <p class="section-subtitle">Book your appointment in 3 simple steps</p>
    <div class="grid-3">
        <div class="card card-blue-top">
            <div class="how-icon">🔍</div>
            <h3 style="font-weight:700; margin-bottom:8px; color:var(--white)">Find a Doctor</h3>
            <p class="text-gray">Search by specialty, name or location to find the right doctor for you.</p>
        </div>
        <div class="card card-gold-top" style="text-align:center">
            <div class="how-icon">📅</div>
            <h3 style="font-weight:700; margin-bottom:8px; color:var(--white)">Pick a Time</h3>
            <p class="text-gray">Choose a convenient date and available time slot that fits your schedule.</p>
        </div>
        <div class="card card-green-top">
            <div class="how-icon">✅</div>
            <h3 style="font-weight:700; margin-bottom:8px; color:var(--white)">Get Confirmed</h3>
            <p class="text-gray">Receive confirmation and visit your doctor on the scheduled time.</p>
        </div>
    </div>
</div>
</div>

<!-- ACHIEVEMENTS -->
<div class="achievements-section">
<div class="section">
    <h2 class="section-title">Our Achievements 🏆</h2>
    <p class="section-subtitle">Numbers that speak for themselves</p>
    <div class="grid-3">
        <div class="card card-white-top text-center">
            <div class="achievement-number num-teal">
                <span class="counter" data-target="5000">0</span>+
            </div>
            <div class="achievement-label">😊 Happy Patients</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-green">
                <span class="counter" data-target="150">0</span>+
            </div>
            <div class="achievement-label">👨‍⚕️ Qualified Doctors</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-yellow">
                <span class="counter" data-target="10000">0</span>+
            </div>
            <div class="achievement-label">📅 Appointments Booked</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-blue">
                <span class="counter" data-target="20">0</span>+
            </div>
            <div class="achievement-label">🏥 Specializations</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-purple">
                <span class="counter" data-target="15">0</span>+
            </div>
            <div class="achievement-label">🌆 Cities Covered</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-red">
                <span class="counter" data-target="98">0</span>%
            </div>
            <div class="achievement-label">⭐ Patient Satisfaction</div>
        </div>
    </div>
</div>
</div>

<!-- FOOTER -->
<footer>
    <p>🏥 <strong>MediBook</strong> — Premium Healthcare Platform</p>
    <p style="margin-top:8px; font-size:0.8rem">© 2025 MediBook. All rights reserved.</p>
</footer>

<script>
function toggleMenu() {
    var nav = document.getElementById('navLinks');
    nav.classList.toggle('open');
}

function animateCounters() {
    var counters = document.querySelectorAll('.counter');
    counters.forEach(function(counter) {
        var target = parseInt(counter.getAttribute('data-target'));
        var count  = 0;
        var speed  = Math.floor(2000 / target);
        if (speed < 5) speed = 5;
        var timer = setInterval(function() {
            count += Math.ceil(target / 100);
            if (count >= target) { count = target; clearInterval(timer); }
            counter.innerText = count.toLocaleString();
        }, speed);
    });
}
window.addEventListener('load', animateCounters);
</script>

</body>
</html>