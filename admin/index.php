<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

// Stats
$totalUsers   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='user'"))['c'];
$totalDoctors = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM doctors"))['c'];
$pendingDocs  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM doctors WHERE status='pending'"))['c'];
$totalApts    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM appointments"))['c'];
$pendingApts  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM appointments WHERE status='pending'"))['c'];
$totalSpecs   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM specializations"))['c'];

// Pending doctors waiting for approval
$pendingDoctors = mysqli_fetch_all(mysqli_query($conn,
    "SELECT d.*, u.name, u.email, s.name AS specialty, s.icon
     FROM doctors d
     JOIN users u ON d.user_id = u.id
     JOIN specializations s ON d.specialty_id = s.id
     WHERE d.status = 'pending'
     ORDER BY d.id DESC"),
    MYSQLI_ASSOC);

// Recent appointments
$recentApts = mysqli_fetch_all(mysqli_query($conn,
    "SELECT a.*, u.name AS patient_name, du.name AS doctor_name,
            s.name AS specialty
     FROM appointments a
     JOIN users u   ON a.user_id    = u.id
     JOIN doctors d ON a.doctor_id  = d.id
     JOIN users du  ON d.user_id    = du.id
     JOIN specializations s ON d.specialty_id = s.id
     ORDER BY a.created_at DESC LIMIT 8"),
    MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — MediBook</title>
    <link rel="stylesheet" href="http://localhost/medibook1/style.css">
</head>
<body>
<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-logo">🏥 Admin Panel</div>
        <nav class="sidebar-nav">
            <a href="index.php" class="active">📊 Dashboard</a>
            <a href="doctors.php">
                👨‍⚕️ Doctors
                <?php if ($pendingDocs > 0): ?>
                    <span class="badge badge-yellow"><?= $pendingDocs ?></span>
                <?php endif; ?>
            </a>
            <a href="users.php">👥 Users</a>
            <a href="time-slots.php">🕐 Time Slots</a>
            <a href="appointments.php">📅 Appointments</a>
            <a href="specializations.php">🏷️ Specializations</a>
            <a href="reports.php">📈 Reports</a>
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
            <h1 class="page-title">📊 Admin Dashboard</h1>
            <span class="text-gray"><?= date('l, d M Y') ?></span>
        </div>

        <!-- STAT CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalUsers ?></div>
                <div class="stat-label">👥 Patients</div>
            </div>
            <div class="stat-card stat-blue">
                <div class="stat-number"><?= $totalDoctors ?></div>
                <div class="stat-label">👨‍⚕️ Doctors</div>
            </div>
            <div class="stat-card stat-yellow">
                <div class="stat-number"><?= $pendingDocs ?></div>
                <div class="stat-label">⏳ Pending Doctors</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-number"><?= $totalApts ?></div>
                <div class="stat-label">📅 Appointments</div>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-number"><?= $pendingApts ?></div>
                <div class="stat-label">⏳ Pending Apts</div>
            </div>
            <div class="stat-card stat-purple">
                <div class="stat-number"><?= $totalSpecs ?></div>
                <div class="stat-label">🏷️ Specializations</div>
            </div>
        </div>

        <!-- PENDING DOCTORS — needs approval -->
        <?php if (!empty($pendingDoctors)): ?>
        <div class="table-container" style="margin-bottom:24px">
            <h3>
                ⏳ Doctors Awaiting Approval
                <span class="badge badge-yellow"><?= count($pendingDoctors) ?></span>
            </h3>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Specialty</th>
                        <th>Experience</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pendingDoctors as $i => $doc): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong>Dr. <?= clean($doc['name']) ?></strong></td>
                        <td style="font-size:0.82rem"><?= clean($doc['email']) ?></td>
                        <td><?= $doc['icon'] ?> <?= clean($doc['specialty']) ?></td>
                        <td><?= $doc['experience'] ?> yrs</td>
                        <td>
                            <div class="action-buttons">
                                <a href="doctors.php?approve=<?= $doc['id'] ?>"
                                   onclick="return confirm('Approve Dr. <?= clean($doc['name']) ?>?')"
                                   class="btn btn-success btn-sm">✅ Approve</a>
                                <a href="doctors.php?reject=<?= $doc['id'] ?>"
                                   onclick="return confirm('Reject Dr. <?= clean($doc['name']) ?>?')"
                                   class="btn btn-danger btn-sm">❌ Reject</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- RECENT APPOINTMENTS -->
        <div class="table-container">
            <h3>📅 Recent Appointments</h3>
            <?php if (empty($recentApts)): ?>
                <div class="empty-state">
                    <span class="empty-icon">📭</span>
                    <p>No appointments yet.</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Specialty</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recentApts as $i => $apt): ?>
                    <?php
                        $badge = 'badge-yellow';
                        if ($apt['status']==='confirmed') $badge='badge-blue';
                        if ($apt['status']==='completed') $badge='badge-green';
                        if ($apt['status']==='cancelled') $badge='badge-red';
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= clean($apt['patient_name']) ?></td>
                        <td>Dr. <?= clean($apt['doctor_name']) ?></td>
                        <td style="font-size:0.82rem"><?= clean($apt['specialty']) ?></td>
                        <td>📅 <?= date('d M Y', strtotime($apt['appointment_date'])) ?></td>
                        <td><span class="badge <?= $badge ?>"><?= ucfirst($apt['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

    </div>
</div>
</body>
</html>