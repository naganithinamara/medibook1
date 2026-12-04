<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

// Revenue from completed appointments
$revenue = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT SUM(d.fees) AS total FROM appointments a
     JOIN doctors d ON a.doctor_id = d.id
     WHERE a.status = 'completed'"))['total'] ?? 0;

// Appointments by status
$aptStats = mysqli_fetch_all(mysqli_query($conn,
    "SELECT status, COUNT(*) AS count FROM appointments GROUP BY status"), MYSQLI_ASSOC);

// Doctors by status
$docStats = mysqli_fetch_all(mysqli_query($conn,
    "SELECT status, COUNT(*) AS count FROM doctors GROUP BY status"), MYSQLI_ASSOC);

// Specializations with doctor count
$specStats = mysqli_fetch_all(mysqli_query($conn,
    "SELECT s.name, s.icon, COUNT(d.id) AS doctors
     FROM specializations s
     LEFT JOIN doctors d ON s.id = d.specialty_id AND d.status = 'active'
     GROUP BY s.id ORDER BY doctors DESC"), MYSQLI_ASSOC);

// Monthly appointments (last 6 months)
$monthlyApts = mysqli_fetch_all(mysqli_query($conn,
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS count
     FROM appointments
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY month ORDER BY month"), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — MediBook Admin</title>
    <link rel="stylesheet" href="http://localhost/medibook1/style.css">
</head>
<body>
<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-logo">🏥 Admin Panel</div>
        <nav class="sidebar-nav">
            <a href="index.php">📊 Dashboard</a>
            <a href="doctors.php">👨‍⚕️ Doctors</a>
            <a href="users.php">👥 Users</a>
            <a href="time-slots.php">🕐 Time Slots</a>
            <a href="appointments.php">📅 Appointments</a>
            <a href="specializations.php">🏷️ Specializations</a>
            <a href="reports.php" class="active">📈 Reports</a>
            <a href="../logout.php">🚪 Logout</a>
        </nav>
        <div class="sidebar-footer">
            Logged in as<br>
            <strong><?= clean($_SESSION['user_name']) ?></strong><br>
            <span>Administrator</span>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">📈 Reports & Analytics</h1>
        </div>

        <!-- REVENUE CARD -->
        <div class="stats-grid">
            <div class="stat-card stat-revenue">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-value">₹<?= number_format($revenue) ?></div>
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-desc">From completed appointments</div>
                </div>
            </div>
        </div>

        <!-- APPOINTMENTS STATS -->
        <div class="card">
            <div class="card-header">
                <h3>📅 Appointments by Status</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aptStats as $stat): ?>
                        <tr>
                            <td><span class="badge badge-<?= $stat['status'] == 'completed' ? 'success' : ($stat['status'] == 'pending' ? 'warning' : 'info') ?>"><?= ucfirst($stat['status']) ?></span></td>
                            <td><?= $stat['count'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DOCTORS STATS -->
        <div class="card">
            <div class="card-header">
                <h3>👨‍⚕️ Doctors by Status</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($docStats as $stat): ?>
                        <tr>
                            <td><span class="badge badge-<?= $stat['status'] == 'active' ? 'success' : ($stat['status'] == 'pending' ? 'warning' : 'danger') ?>"><?= ucfirst($stat['status']) ?></span></td>
                            <td><?= $stat['count'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SPECIALIZATIONS STATS -->
        <div class="card">
            <div class="card-header">
                <h3>🏷️ Specializations</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Specialty</th>
                            <th>Active Doctors</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($specStats as $stat): ?>
                        <tr>
                            <td><?= $stat['icon'] ?> <?= $stat['name'] ?></td>
                            <td><?= $stat['doctors'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MONTHLY APPOINTMENTS -->
        <div class="card">
            <div class="card-header">
                <h3>📈 Monthly Appointments (Last 6 Months)</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Appointments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthlyApts as $month): ?>
                        <tr>
                            <td><?= date('M Y', strtotime($month['month'] . '-01')) ?></td>
                            <td><?= $month['count'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</body>
</html>