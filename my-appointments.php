<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

$appointments = getUserAppointments($conn, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="logo">🏥 MediBook</div>
    <div></div>
    <div class="nav-buttons">
        <span class="nav-user">👤 <?= clean($_SESSION['user_name']) ?></span>
        <a href="logout.php" class="btn btn-dark btn-sm">Logout</a>
    </div>
</nav>

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-logo">🏥 MediBook</div>
        <nav class="sidebar-nav">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="my-appointments.php" class="active">📅 My Appointments</a>
            <a href="doctors.php">🔍 Find Doctors</a>
            <a href="profile.php">👤 My Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">📅 My Appointments</h1>
            <div style="display: flex; gap: 10px;">
                <a href="download-appointments.php" class="btn btn-secondary">📥 Download</a>
                <a href="doctors.php" class="btn btn-primary">➕ Book New</a>
            </div>
        </div>

        <div class="filter-tabs">
            <button class="btn btn-sm btn-primary" onclick="filterTable('all',this)">All</button>
            <button class="btn btn-sm btn-dark" onclick="filterTable('pending',this)">Pending</button>
            <button class="btn btn-sm btn-dark" onclick="filterTable('confirmed',this)">Confirmed</button>
            <button class="btn btn-sm btn-dark" onclick="filterTable('completed',this)">Completed</button>
            <button class="btn btn-sm btn-dark" onclick="filterTable('cancelled',this)">Cancelled</button>
        </div>

        <div class="table-container">
            <?php if (empty($appointments)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <p>No appointments yet.</p>
                    <a href="doctors.php" class="btn btn-primary" style="margin-top:16px">Book First Appointment</a>
                </div>
            <?php else: ?>
            <table id="aptTable">
                <thead>
                    <tr>
                        <th>#</th><th>Doctor</th><th>Specialty</th>
                        <th>Date</th><th>Time</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $i => $apt): ?>
                    <tr class="apt-row" data-status="<?= $apt['status'] ?>">
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= clean($apt['doctor_name']) ?></strong></td>
                        <td><?= clean($apt['specialty']) ?></td>
                        <td><?= date('d M Y', strtotime($apt['appointment_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($apt['start_time'])) ?></td>
                        <td>
                            <?php
                            $badge = 'badge-yellow';
                            if ($apt['status'] === 'confirmed') $badge = 'badge-green';
                            if ($apt['status'] === 'cancelled')  $badge = 'badge-red';
                            if ($apt['status'] === 'completed')  $badge = 'badge-blue';
                            ?>
                            <span class="badge <?= $badge ?>"><?= ucfirst($apt['status']) ?></span>
                        </td>
                        <td>
                            <?php if (in_array($apt['status'], ['pending','confirmed'])): ?>
                                <a href="cancel.php?id=<?= $apt['id'] ?>"
                                   onclick="return confirm('Cancel this appointment?')"
                                   class="btn btn-danger btn-sm">Cancel</a>
                            <?php elseif ($apt['status'] === 'completed'): ?>
                                <a href="review.php?apt_id=<?= $apt['id'] ?>"
                                   class="btn btn-yellow btn-sm">⭐ Rate Doctor</a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </main>
</div>

<footer><p>🏥 <strong>MediBook</strong> — Premium Healthcare | © 2025</p></footer>

<script>
function filterTable(status, btn) {
    document.querySelectorAll('.filter-tabs .btn-sm').forEach(function(b) {
        b.classList.remove('btn-primary'); b.classList.add('btn-dark');
    });
    btn.classList.remove('btn-dark'); btn.classList.add('btn-primary');
    document.querySelectorAll('.apt-row').forEach(function(row) {
        row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
    });
}
</script>
</body>
</html>