<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

$specializations = getSpecializations($conn);
$search    = clean($_GET['search'] ?? '');
$specialty = intval($_GET['specialty'] ?? 0);

$sql = "SELECT d.*, u.name, s.name AS specialty, s.icon
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        JOIN specializations s ON d.specialty_id = s.id
        WHERE d.status = 'active'";

if ($search) {
    $s = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (u.name LIKE '%$s%' OR s.name LIKE '%$s%')";
}
if ($specialty) {
    $sql .= " AND d.specialty_id = " . intval($specialty);
}

$result  = mysqli_query($conn, $sql);
$doctors = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Doctors — MediBook</title>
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

<!-- FILTER BAR -->
<div class="filter-bar">
    <form class="filter-bar-inner" method="GET">
        <input type="text" name="search" class="filter-input"
               placeholder="🔍 Search doctor or specialty..."
               value="<?= $search ?>">
        <select name="specialty" class="filter-select">
            <option value="">All Specialties</option>
            <?php foreach ($specializations as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $specialty == $s['id'] ? 'selected' : '' ?>>
                    <?= $s['icon'] ?> <?= clean($s['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <a href="doctors.php" class="filter-clear">Clear ✕</a>
    </form>
</div>

<!-- DOCTORS LIST -->
<div class="section">
    <h2 class="section-title">
        <?= ($search || $specialty) ? 'Search Results (' . count($doctors) . ' found)' : 'All Doctors (' . count($doctors) . ')' ?>
    </h2>

    <?php if (empty($doctors)): ?>
        <div class="empty-state">
            <div class="empty-icon">🔍</div>
            <h3>No doctors found</h3>
            <p>Try different search terms or <a href="doctors.php" style="color:var(--primary)">view all doctors</a></p>
        </div>
    <?php else: ?>
    <div class="grid-3">
        <?php foreach ($doctors as $doc):
            $rating = getDoctorRating($conn, $doc['id']);
        ?>
        <div class="card doctor-card">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($doc['name']) ?>&background=c9a84c&color=0a0a0a&size=90"
                 alt="<?= clean($doc['name']) ?>">
            <div class="doctor-name"><?= clean($doc['name']) ?></div>
            <div class="doctor-specialty"><?= $doc['icon'] ?> <?= clean($doc['specialty']) ?></div>
            <div class="doctor-meta">
                <span>📅 <?= $doc['experience'] ?> yrs</span>
                <span>💰 ₹<?= number_format($doc['fees']) ?></span>
            </div>
            <?php if ($rating['total'] > 0): ?>
                <div class="doctor-rating"><?= showStars(round($rating['avg_rating'])) ?> <small>(<?= $rating['total'] ?>)</small></div>
            <?php else: ?>
                <p class="no-reviews">No reviews yet</p>
            <?php endif; ?>
            <div class="doctor-actions">
                <a href="doctor-profile.php?id=<?= $doc['id'] ?>" class="btn btn-dark btn-sm">Profile</a>
                <a href="book-appointment.php?doctor_id=<?= $doc['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>


<!-- FOOTER -->
<footer>
    <p>🏥 <strong>MediBook</strong> — Premium Healthcare Platform</p>
    <p style="margin-top:8px; font-size:0.8rem">© 2025 MediBook. All rights reserved.</p>
</footer>

<script>
function toggleMenu() {
    document.getElementById('navLinks').classList.toggle('open');
}
</script>
</body>
</html>