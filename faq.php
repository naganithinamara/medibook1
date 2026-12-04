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
    <title>FAQs — MediBook</title>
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
        <span style="color:var(--primary)">Frequently</span> Asked Questions
    </h1>
    <p style="color:var(--text-muted); font-size:1.05rem; max-width:560px; margin:0 auto">
        Find answers to common questions about MediBook and how to use our platform.
    </p>
</div>

<div class="section">
    <h2 class="section-title">❓ Your Questions Answered</h2>
    <p class="section-subtitle">Everything you need to know</p>
    
    <div class="faq-container">
        <!-- PATIENT FAQs -->
        <div class="faq-category">
            <h3 class="faq-category-title">👤 For Patients</h3>
            <details class="faq-item">
                <summary>How do I book an appointment?</summary>
                <p>Simply navigate to "Find Doctors", select a doctor based on specialty or search, choose your preferred time slot and date, add any notes, proceed to payment, and your appointment is booked!</p>
            </details>
            <details class="faq-item">
                <summary>Can I cancel or reschedule my appointment?</summary>
                <p>Yes! You can cancel any appointment from "My Appointments" page. To reschedule, cancel the current booking and book a new time slot with the same or another doctor.</p>
            </details>
            <details class="faq-item">
                <summary>How do I leave a review for a doctor?</summary>
                <p>After your appointment is marked as completed, you'll see a "Write Review" option next to that appointment. Click it to rate the doctor (1-5 stars) and add your feedback.</p>
            </details>
            <details class="faq-item">
                <summary>What if I forgot my password?</summary>
                <p>Click "Forgot Password" on the login page. Answer your security questions, set a new password, and you'll be able to login again immediately.</p>
            </details>
            <details class="faq-item">
                <summary>Is my personal data safe?</summary>
                <p>Yes! Your data is encrypted and protected. We follow industry-standard security practices to keep your personal and medical information confidential.</p>
            </details>
            <details class="faq-item">
                <summary>Can I download my appointment records?</summary>
                <p>Yes! Go to "My Appointments", click the Download button to get a CSV file of all your appointments including doctor details and dates.</p>
            </details>
        </div>

        <!-- DOCTOR FAQs -->
        <div class="faq-category">
            <h3 class="faq-category-title">👨‍⚕️ For Doctors</h3>
            <details class="faq-item">
                <summary>How do I register as a doctor on MediBook?</summary>
                <p>Click "Register" and select "Doctor Registration". Fill in your professional details, select your specialty, and submit. Your registration will be reviewed by our admin, and you'll receive approval within 24 hours.</p>
            </details>
            <details class="faq-item">
                <summary>When can I start receiving appointments?</summary>
                <p>After admin approves your registration, set up your time slots using the time-slots feature in your dashboard. Once slots are created, patients can book appointments with you.</p>
            </details>
            <details class="faq-item">
                <summary>How do I manage my consultation fees?</summary>
                <p>Fees are set by the admin through the admin panel. Contact support if you need to update your fees.</p>
            </details>
            <details class="faq-item">
                <summary>How do I confirm or complete appointments?</summary>
                <p>On your dashboard, you'll see pending appointments. Click the status dropdown to confirm pending appointments or mark them as completed after consultations.</p>
            </details>
            <details class="faq-item">
                <summary>Where can I see my patient reviews and ratings?</summary>
                <p>Go to the "My Reviews" section in your dashboard. You'll find all reviews from patients including their ratings, comments, and dates.</p>
            </details>
            <details class="faq-item">
                <summary>Can I edit my profile information?</summary>
                <p>Yes! Click "Edit Profile" to update your name, phone, bio, experience, and profile photo. Changes are saved immediately.</p>
            </details>
        </div>

        <!-- GENERAL FAQs -->
        <div class="faq-category">
            <h3 class="faq-category-title">⚙️ General Questions</h3>
            <details class="faq-item">
                <summary>Do I need to pay upfront for appointments?</summary>
                <p>Yes, payment is required at the time of booking. We accept multiple payment methods including UPI, credit/debit cards, and net banking.</p>
            </details>
            <details class="faq-item">
                <summary>What payment methods are accepted?</summary>
                <p>We accept UPI (via any UPI app), credit/debit cards, and net banking. All payments are secure and processed instantly.</p>
            </details>
            <details class="faq-item">
                <summary>Is there a refund policy?</summary>
                <p>Refunds are processed if you cancel at least 24 hours before your appointment. Cancellations within 24 hours are non-refundable.</p>
            </details>
            <details class="faq-item">
                <summary>How many specializations are available?</summary>
                <p>We currently offer 20+ medical specializations including General Practice, Dentistry, Cardiology, Orthopedics, and more.</p>
            </details>
            <details class="faq-item">
                <summary>What devices can I use MediBook on?</summary>
                <p>MediBook works seamlessly on desktop, tablet, and mobile phones. Use any modern web browser to access the platform.</p>
            </details>
            <details class="faq-item">
                <summary>How do I contact support?</summary>
                <p>Visit our Contact page to send us a message. Our support team typically responds within 24 hours.</p>
            </details>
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
    const navLinks = document.getElementById('navLinks');
    navLinks.style.display = navLinks.style.display === 'flex' ? 'none' : 'flex';
}

// Scroll to top on page load
window.scrollTo(0, 0);
</script>

</body>
</html>