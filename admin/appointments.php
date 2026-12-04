<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

$message = '';

// CONFIRM
if (isset($_GET['confirm'])) {
    $id   = intval($_GET['confirm']);
    $stmt = mysqli_prepare($conn, "UPDATE appointments SET status='confirmed' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'Appointment confirmed.'];
}

// COMPLETE
if (isset($_GET['complete'])) {
    $id   = intval($_GET['complete']);
    $stmt = mysqli_prepare($conn, "UPDATE appointments SET status='completed' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'Appointment marked as completed.'];
}

// CANCEL
if (isset($_GET['cancel'])) {
    $id   = intval($_GET['cancel']);
    $stmt = mysqli_prepare($conn, "UPDATE appointments SET status='cancelled' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
    $message = ['type'=>'error', 'text'=>'Appointment cancelled.'];
}

// Filter
$filter  = $_GET['filter'] ?? 'all';
$allowed = ['all','pending','confirmed','completed','cancelled'];
if (!in_array($filter, $allowed)) $filter = 'all';

// Counts
$counts = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status='pending')   AS pending,
        SUM(status='confirmed') AS confirmed,
        SUM(status='completed') AS completed,
        SUM(status='cancelled') AS cancelled
     FROM appointments"));

// Fetch appointments
if ($filter === 'all') {
    $apts = mysqli_fetch_all(mysqli_query($conn,
        "SELECT a.*, u.name AS patient_name, du.name AS doctor_name,
                s.name AS specialty, t.start_time, t.end_time
         FROM appointments a
         JOIN users u    ON a.user_id   = u.id
         JOIN doctors d  ON a.doctor_id = d.id
         JOIN users du   ON d.user_id   = du.id
         JOIN specializations s ON d.specialty_id = s.id
         JOIN time_slots t ON a.slot_id = t.id
         ORDER BY a.appointment_date DESC, t.start_time ASC"),
        MYSQLI_ASSOC);
} else {
    $stmt = mysqli_prepare($conn,
        "SELECT a.*, u.name AS patient_name, du.name AS doctor_name,
                s.name AS specialty, t.start_time, t.end_time
         FROM appointments a
         JOIN users u    ON a.user_id   = u.id
         JOIN doctors d  ON a.doctor_id = d.id
         JOIN users du   ON d.user_id   = du.id
         JOIN specializations s ON d.specialty_id = s.id
         JOIN time_slots t ON a.slot_id = t.id
         WHERE a.status = ?
         ORDER BY a.appointment_date DESC, t.start_time ASC");
    mysqli_stmt_bind_param($stmt, 's', $filter);
    mysqli_stmt_execute($stmt);
    $apts = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments — Admin</title>
    <link rel="stylesheet" href="http://localhost/medibook1/style.css">
</head>
<body>
<div class="dashboard-layout">

    <div class="sidebar">
        <div class="sidebar-logo">🏥 Admin Panel</div>
        <nav class="sidebar-nav">
            <a href="index.php">📊 Dashboard</a>
            <a href="doctors.php">👨‍⚕️ Doctors</a>
            <a href="users.php">👥 Users</a>
            <a href="time-slots.php">🕐 Time Slots</a>
            <a href="appointments.php" class="active">📅 Appointments</a>
            <a href="specializations.php">🏷️ Specializations</a>
            <a href="../logout.php">🚪 Logout</a>
        </nav>
        <div class="sidebar-footer">
            Logged in as<br>
            <strong><?= clean($_SESSION['user_name']) ?></strong><br>
            <span>Administrator</span>
        </div>
    </div>

    <div class="main-content">
        <h1 class="page-title">📅 Manage Appointments</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type']==='success'?'success':'error' ?>">
                <?= $message['text'] ?>
            </div>
        <?php endif; ?>

        <!-- STAT CARDS -->
        <div class="stats-grid" style="margin-bottom:24px">
            <div class="stat-card">
                <div class="stat-number"><?= $counts['total'] ?></div>
                <div class="stat-label">Total</div>
            </div>
            <div class="stat-card stat-yellow">
                <div class="stat-number"><?= $counts['pending'] ?></div>
                <div class="stat-label">⏳ Pending</div>
            </div>
            <div class="stat-card stat-blue">
                <div class="stat-number"><?= $counts['confirmed'] ?></div>
                <div class="stat-label">✅ Confirmed</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-number"><?= $counts['completed'] ?></div>
                <div class="stat-label">🏁 Completed</div>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-number"><?= $counts['cancelled'] ?></div>
                <div class="stat-label">❌ Cancelled</div>
            </div>
        </div>

        <div class="table-container">
            <h3>All Appointments
                <span class="badge badge-teal"><?= count($apts) ?></span>
            </h3>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="appointments.php"
                   class="btn btn-sm <?= $filter==='all'       ?'btn-dark'   :'btn-light'?>">All (<?= $counts['total'] ?>)</a>
                <a href="appointments.php?filter=pending"
                   class="btn btn-sm <?= $filter==='pending'   ?'btn-yellow' :'btn-light'?>">⏳ Pending (<?= $counts['pending'] ?>)</a>
                <a href="appointments.php?filter=confirmed"
                   class="btn btn-sm <?= $filter==='confirmed' ?'btn-blue'   :'btn-light'?>">✅ Confirmed (<?= $counts['confirmed'] ?>)</a>
                <a href="appointments.php?filter=completed"
                   class="btn btn-sm <?= $filter==='completed' ?'btn-green'  :'btn-light'?>">🏁 Completed (<?= $counts['completed'] ?>)</a>
                <a href="appointments.php?filter=cancelled"
                   class="btn btn-sm <?= $filter==='cancelled' ?'btn-danger' :'btn-light'?>">❌ Cancelled (<?= $counts['cancelled'] ?>)</a>
            </div>

            <?php if (empty($apts)): ?>
                <div class="empty-state">
                    <span class="empty-icon">📭</span>
                    <p>No <?= $filter!=='all' ? $filter:'' ?> appointments found.</p>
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
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($apts as $i => $apt): ?>
                    <?php
                        $badge = 'badge-yellow';
                        if ($apt['status']==='confirmed') $badge='badge-blue';
                        if ($apt['status']==='completed') $badge='badge-green';
                        if ($apt['status']==='cancelled') $badge='badge-red';
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= clean($apt['patient_name']) ?></strong></td>
                        <td>Dr. <?= clean($apt['doctor_name']) ?></td>
                        <td style="font-size:0.82rem"><?= clean($apt['specialty']) ?></td>
                        <td>📅 <?= date('d M Y', strtotime($apt['appointment_date'])) ?></td>
                        <td>🕐 <?= date('h:i A', strtotime($apt['start_time'])) ?></td>
                        <td><span class="badge <?= $badge ?>"><?= ucfirst($apt['status']) ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($apt['status']==='pending'): ?>
                                    <a href="appointments.php?confirm=<?= $apt['id'] ?>&filter=<?= $filter ?>"
                                       class="btn btn-success btn-sm">✅ Confirm</a>
                                    <a href="appointments.php?cancel=<?= $apt['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Cancel this appointment?')"
                                       class="btn btn-danger btn-sm">❌ Cancel</a>
                                <?php elseif ($apt['status']==='confirmed'): ?>
                                    <a href="appointments.php?complete=<?= $apt['id'] ?>&filter=<?= $filter ?>"
                                       class="btn btn-blue btn-sm">🏁 Complete</a>
                                    <a href="appointments.php?cancel=<?= $apt['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Cancel this appointment?')"
                                       class="btn btn-danger btn-sm">❌ Cancel</a>
                                <?php else: ?>
                                    <span class="text-gray" style="font-size:0.82rem">No actions</span>
                                <?php endif; ?>
                            </div>
                        </td>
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