<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <button class="hamburger" onclick="toggleMenu()"></button>
    <ul class="nav-links" id="navLinks">
        <li><a href="index.php">Home</a></li>
        <li><a href="doctors.php">Doctors</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="faq.php">FAQs</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>
    <div class="nav-buttons">
        <?php if (isLoggedIn()): ?>
            <a href="dashboard.php" class="btn btn-dark btn-sm">Dashboard</a>
            <a href="logout.php" class="btn btn-primary btn-sm">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-dark btn-sm">Login</a>
            <a href="register.php" class="btn btn-primary btn-sm">Register</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<div style="background:linear-gradient(135deg,var(--dark2),var(--dark3)); border-bottom:1px solid var(--border); padding:80px 20px; text-align:center">
    <h1 style="font-size:2.5rem; font-weight:800; color:var(--white); letter-spacing:-1px; margin-bottom:14px">
        About <span style="color:var(--primary)">MediBook</span>
    </h1>
    <p style="color:var(--text-muted); font-size:1.05rem; max-width:560px; margin:0 auto">
        We're on a mission to make quality healthcare accessible to everyone, everywhere.
    </p>
</div>

<!-- MISSION -->
<div class="section">
    <h2 class="section-title">Our Mission</h2>
    <p class="section-subtitle">What drives us every day</p>
    <div class="grid-3">
        <div class="card card-gold-top text-center">
            <div class="how-icon">🎯</div>
            <h3 style="font-weight:700; color:var(--white); margin-bottom:10px">Accessibility</h3>
            <p class="text-gray">Making healthcare accessible for patients across cities and towns with a few clicks.</p>
        </div>
        <div class="card card-blue-top text-center">
            <div class="how-icon">🤝</div>
            <h3 style="font-weight:700; color:var(--white); margin-bottom:10px">Trust</h3>
            <p class="text-gray">All doctors are verified professionals. Your health is our top priority.</p>
        </div>
        <div class="card card-green-top text-center">
            <div class="how-icon">⚡</div>
            <h3 style="font-weight:700; color:var(--white); margin-bottom:10px">Speed</h3>
            <p class="text-gray">Book an appointment in under 2 minutes. No waiting, no hassle.</p>
        </div>
    </div>
</div>

<!-- STATS -->
<div class="section-alt">
<div class="section">
    <h2 class="section-title">By The Numbers</h2>
    <p class="section-subtitle">Our impact so far</p>
    <div class="grid-3">
        <div class="card card-white-top text-center">
            <div class="achievement-number num-teal">5,000+</div>
            <div class="achievement-label">😊 Happy Patients</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-green">150+</div>
            <div class="achievement-label">👨‍⚕️ Verified Doctors</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-yellow">10,000+</div>
            <div class="achievement-label">📅 Appointments</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-blue">20+</div>
            <div class="achievement-label">🏥 Specializations</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-purple">15+</div>
            <div class="achievement-label">🌆 Cities</div>
        </div>
        <div class="card card-white-top text-center">
            <div class="achievement-number num-red">98%</div>
            <div class="achievement-label">⭐ Satisfaction Rate</div>
        </div>
    </div>
</div>
</div>

<!-- TEAM -->
<div class="section">
    <h2 class="section-title">Meet the Team</h2>
    <p class="section-subtitle">The people building MediBook</p>
    <div class="grid-3">
        <?php
        $team = [
            ['name' => 'Dr. Vanama Upendra','role' => 'Founder & CEO'],
            ['name' => 'Dr. Rajesh varma',    'role' => 'Head of Technology'],
            ['name' => 'Dr. Amara Naga Nithin',  'role' => 'Chief Medical Officer'],
        ];
        foreach ($team as $member):
        ?>
        <div class="card text-center">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($member['name']) ?>&background=c9a84c&color=0a0a0a&size=90"
                 style="width:90px; height:90px; border-radius:50%; border:3px solid var(--primary); margin-bottom:16px">
            <h3 style="font-weight:700; color:var(--white); margin-bottom:4px"><?= $member['name'] ?></h3>
            <p style="color:var(--primary); font-size:0.875rem; font-weight:600"><?= $member['role'] ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<footer>
    <p>🏥 <strong>MediBook</strong> — Premium Healthcare Platform</p>
    <p style="margin-top:8px; font-size:0.8rem">© 2025 MediBook. All rights reserved.</p>
</footer>

<script>
function toggleMenu() { document.getElementById('navLinks').classList.toggle('open'); }
</script>
</body>
</html>