<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

// Redirect doctors and admins to their own dashboards
if (isDoctor()) { header("Location: http://localhost/medibook1/doctor-dashboard.php"); exit; }
if (isAdmin())  { header("Location: http://localhost/medibook1/admin/index.php");      exit; }

$user_id      = $_SESSION['user_id'];
$appointments = getUserAppointments($conn, $user_id);

$total     = count($appointments);
$upcoming  = count(array_filter($appointments, fn($a) => in_array($a['status'], ['pending','confirmed'])));
$completed = count(array_filter($appointments, fn($a) => $a['status'] === 'completed'));
$cancelled = count(array_filter($appointments, fn($a) => $a['status'] === 'cancelled'));

$upcomingApts = array_filter($appointments, fn($a) => in_array($a['status'], ['pending','confirmed']) && $a['appointment_date'] >= date('Y-m-d'));
usort($upcomingApts, fn($a, $b) => strtotime($a['appointment_date']) <=> strtotime($b['appointment_date']));
$nextApt = $upcomingApts[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — MediBook</title>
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
            <a href="dashboard.php" class="active">📊 Dashboard</a>
            <a href="my-appointments.php">📅 My Appointments</a>
            <a href="doctors.php">🔍 Find Doctors</a>
            <a href="profile.php">👤 My Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <h1 class="page-title">Welcome, <?= clean($_SESSION['user_name']) ?>! 👋</h1>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $total ?></div>
                <div class="stat-label">Total Appointments</div>
            </div>
            <div class="stat-card stat-blue">
                <div class="stat-number num-blue"><?= $upcoming ?></div>
                <div class="stat-label">Upcoming</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-number num-green"><?= $completed ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-number num-red"><?= $cancelled ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <div class="quick-actions">
            <a href="doctors.php" class="btn btn-primary">➕ Book Appointment</a>
            <a href="my-appointments.php" class="btn btn-dark">📋 All Appointments</a>
        </div>

        <?php if ($nextApt): ?>
        <div class="reminder-card">
            <div class="reminder-icon">⏰</div>
            <div class="reminder-content">
                <h4>Upcoming Appointment Reminder</h4>
                <p><strong>Doctor:</strong> <?= clean($nextApt['doctor_name']) ?> (<?= clean($nextApt['specialty']) ?>)</p>
                <p><strong>Date:</strong> <?= date('l, d M Y', strtotime($nextApt['appointment_date'])) ?> at <?= date('h:i A', strtotime($nextApt['start_time'])) ?></p>
                <p><strong>Status:</strong> <span class="badge badge-<?= $nextApt['status'] == 'confirmed' ? 'blue' : 'yellow' ?>"><?= ucfirst($nextApt['status']) ?></span></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-container">
            <h3>📅 Recent Appointments</h3>
            <?php if (empty($appointments)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <p>No appointments yet.</p>
                    <a href="doctors.php" class="btn btn-primary" style="margin-top:16px">Book Your First Appointment</a>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Doctor</th><th>Specialty</th><th>Date</th>
                        <th>Time</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($appointments, 0, 5) as $apt): ?>
                    <tr>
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

</body>
</html>