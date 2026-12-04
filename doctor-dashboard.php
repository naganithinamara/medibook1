<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';

requireDoctor();

$user_id = $_SESSION['user_id'];

// Get doctor profile
$stmt = mysqli_prepare($conn,
    "SELECT d.*, u.name, u.email, u.phone, s.name AS specialty, s.icon
     FROM doctors d
     JOIN users u ON d.user_id = u.id
     JOIN specializations s ON d.specialty_id = s.id
     WHERE d.user_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$doctor = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$doctor) {
    die("<div style='text-align:center;padding:80px;font-family:Poppins,sans-serif'>
         <h2>❌ Doctor profile not found</h2>
         <p style='color:#64748b;margin-top:10px'>Please contact the administrator.</p>
         <a href='logout.php' style='color:#0d9488;font-weight:600;margin-top:20px;display:inline-block'>← Logout</a>
         </div>");
}

$doctor_id = $doctor['id'];

// Appointment counts
$cntStmt = mysqli_prepare($conn,
    "SELECT
        COUNT(*)                        AS total,
        SUM(status = 'pending')         AS pending,
        SUM(status = 'confirmed')       AS confirmed,
        SUM(status = 'completed')       AS completed,
        SUM(status = 'cancelled')       AS cancelled,
        COUNT(DISTINCT user_id)         AS unique_patients
     FROM appointments WHERE doctor_id = ?");
mysqli_stmt_bind_param($cntStmt, 'i', $doctor_id);
mysqli_stmt_execute($cntStmt);
$counts = mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt));

// Filter
$filter  = $_GET['filter'] ?? 'all';
$allowed = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($filter, $allowed)) $filter = 'all';

if ($filter === 'all') {
    $aptStmt = mysqli_prepare($conn,
        "SELECT a.*, u.name AS patient_name, u.phone AS patient_phone,
                t.start_time, t.end_time
         FROM appointments a
         JOIN users u       ON a.user_id  = u.id
         JOIN time_slots t  ON a.slot_id  = t.id
         WHERE a.doctor_id = ?
         ORDER BY a.appointment_date DESC, t.start_time ASC");
    mysqli_stmt_bind_param($aptStmt, 'i', $doctor_id);
} else {
    $aptStmt = mysqli_prepare($conn,
        "SELECT a.*, u.name AS patient_name, u.phone AS patient_phone,
                t.start_time, t.end_time
         FROM appointments a
         JOIN users u       ON a.user_id  = u.id
         JOIN time_slots t  ON a.slot_id  = t.id
         WHERE a.doctor_id = ? AND a.status = ?
         ORDER BY a.appointment_date DESC, t.start_time ASC");
    mysqli_stmt_bind_param($aptStmt, 'is', $doctor_id, $filter);
}
mysqli_stmt_execute($aptStmt);
$appointments = mysqli_fetch_all(mysqli_stmt_get_result($aptStmt), MYSQLI_ASSOC);

$today      = date('Y-m-d');
$ratingData   = getDoctorRating($conn, $doctor_id);
$avgRating    = $ratingData['avg_rating'] ?? 0;
$totalRatings = $ratingData['total']      ?? 0;

// Fetch all reviews for this doctor
$revStmt = mysqli_prepare($conn,
    "SELECT r.*, u.name AS patient_name, u.phone AS patient_phone
     FROM reviews r
     JOIN users u ON r.user_id = u.id
     WHERE r.doctor_id = ?
     ORDER BY r.created_at DESC");
mysqli_stmt_bind_param($revStmt, 'i', $doctor_id);
mysqli_stmt_execute($revStmt);
$reviews = mysqli_fetch_all(mysqli_stmt_get_result($revStmt), MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard — MediBook</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="dashboard-layout">

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar">
        <div class="sidebar-logo">🏥 MediBook</div>
        <nav class="sidebar-nav">
            <a href="doctor-dashboard.php"
               class="<?= $filter==='all'       ? 'active':'' ?>">
                📊 Dashboard
            </a>
            <a href="doctor-dashboard.php?filter=pending"
               class="<?= $filter==='pending'   ? 'active':'' ?>">
                ⏳ Pending
                <span class="badge badge-yellow"><?= $counts['pending'] ?></span>
            </a>
            <a href="doctor-dashboard.php?filter=confirmed"
               class="<?= $filter==='confirmed' ? 'active':'' ?>">
                ✅ Confirmed
                <span class="badge badge-blue"><?= $counts['confirmed'] ?></span>
            </a>
            <a href="doctor-dashboard.php?filter=completed"
               class="<?= $filter==='completed' ? 'active':'' ?>">
                🏁 Completed
                <span class="badge badge-green"><?= $counts['completed'] ?></span>
            </a>
            <a href="doctor-dashboard.php?filter=cancelled"
               class="<?= $filter==='cancelled' ? 'active':'' ?>">
                ❌ Cancelled
                <span class="badge badge-red"><?= $counts['cancelled'] ?></span>
            </a>
            <a href="doctor-dashboard.php#reviews">⭐ My Reviews</a>
            <a href="doctor-edit-profile.php">👤 Edit Profile</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
        <div class="sidebar-footer">
            Logged in as<br>
            <strong><?= clean($_SESSION['user_name']) ?></strong><br>
            <span>👨‍⚕️ Doctor</span>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title" style="margin-bottom:4px">👨‍⚕️ Doctor Dashboard</h1>
                <p class="text-gray" style="font-size:0.875rem">
                    Welcome, <strong><?= clean($doctor['name']) ?></strong> —
                    <?= date('l, d M Y') ?>
                </p>
            </div>
            <span class="badge badge-teal" style="font-size:0.9rem; padding:10px 18px">
                <?= $doctor['icon'] ?> <?= clean($doctor['specialty']) ?>
            </span>
            <a href="doctor-dashboard.php?filter=pending" class="notification-bell" title="View pending appointments">
                <span class="bell-icon">🔔</span>
                <?php if ($counts['pending'] > 0): ?>
                    <span class="badge badge-yellow notification-count"><?= $counts['pending'] ?></span>
                <?php endif; ?>
            </a>
        </div>

        <!-- ===== DOCTOR PROFILE CARD ===== -->
        <div class="card card-teal" style="margin-bottom:24px">
            <div class="card-title">👤 My Profile</div>
            <div class="doctor-profile-card">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($doctor['name']) ?>&background=0d9488&color=fff&size=100"
                     style="width:90px; height:90px; border-radius:50%; border:3px solid #ccfbf1; flex-shrink:0">
                <div style="flex:1">
                    <div style="font-size:1.25rem; font-weight:800; color:#1e293b; margin-bottom:5px">
                        Dr. <?= clean($doctor['name']) ?>
                    </div>
                    <div class="doctor-specialty">
                        <?= $doctor['icon'] ?> <?= clean($doctor['specialty']) ?>
                    </div>
                    <div class="doctor-meta">
                        <span>📧 <?= clean($doctor['email']) ?></span>
                        <span>🎓 <?= $doctor['experience'] ?> yrs experience</span>
                        <?php if ($doctor['fees'] > 0): ?>
                            <span>💰 ₹<?= number_format((float)$doctor['fees']) ?> per visit</span>
                        <?php else: ?>
                            <span class="badge badge-yellow">💰 Fees not set — contact admin</span>
                        <?php endif; ?>
                        <?php if ($avgRating > 0): ?>
                            <span>⭐ <?= number_format((float)$avgRating, 1) ?>/5
                                (<?= $totalRatings ?> reviews)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== STAT CARDS ===== -->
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
            <div class="stat-card stat-purple">
                <div class="stat-number"><?= $counts['unique_patients'] ?></div>
                <div class="stat-label">👥 Patients</div>
            </div>
        </div>

        <!-- ===== APPOINTMENTS TABLE ===== -->
        <div class="table-container">
            <h3>
                📋 Appointments
                <span class="badge badge-teal"><?= count($appointments) ?> records</span>
            </h3>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="doctor-dashboard.php"
                   class="btn btn-sm <?= $filter==='all'       ? 'btn-dark'   : 'btn-light' ?>">
                   All (<?= $counts['total'] ?>)
                </a>
                <a href="doctor-dashboard.php?filter=pending"
                   class="btn btn-sm <?= $filter==='pending'   ? 'btn-yellow' : 'btn-light' ?>">
                   ⏳ Pending (<?= $counts['pending'] ?>)
                </a>
                <a href="doctor-dashboard.php?filter=confirmed"
                   class="btn btn-sm <?= $filter==='confirmed' ? 'btn-blue'   : 'btn-light' ?>">
                   ✅ Confirmed (<?= $counts['confirmed'] ?>)
                </a>
                <a href="doctor-dashboard.php?filter=completed"
                   class="btn btn-sm <?= $filter==='completed' ? 'btn-green'  : 'btn-light' ?>">
                   🏁 Completed (<?= $counts['completed'] ?>)
                </a>
                <a href="doctor-dashboard.php?filter=cancelled"
                   class="btn btn-sm <?= $filter==='cancelled' ? 'btn-danger' : 'btn-light' ?>">
                   ❌ Cancelled (<?= $counts['cancelled'] ?>)
                </a>
            </div>

            <?php if (empty($appointments)): ?>
                <div class="empty-state">
                    <span class="empty-icon">📭</span>
                    <p>No <?= $filter !== 'all' ? $filter : '' ?> appointments found.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Patient Name</th>
                            <th>Phone</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $i => $apt): ?>
                            <?php
                                $badge = 'badge-yellow';
                                if ($apt['status'] === 'confirmed') $badge = 'badge-blue';
                                if ($apt['status'] === 'completed') $badge = 'badge-green';
                                if ($apt['status'] === 'cancelled') $badge = 'badge-red';
                                $isToday = ($apt['appointment_date'] === $today);
                            ?>
                            <tr <?= $isToday ? 'style="background:#f0fdf4"' : '' ?>>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= clean($apt['patient_name']) ?></strong>
                                    <?php if ($isToday): ?>
                                        <span class="badge badge-teal" style="font-size:0.68rem; margin-left:5px">Today</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= clean($apt['patient_phone'] ?? '—') ?></td>
                                <td>📅 <?= date('d M Y', strtotime($apt['appointment_date'])) ?></td>
                                <td>🕐 <?= date('h:i A', strtotime($apt['start_time'])) ?></td>
                                <td class="text-gray" style="font-size:0.82rem; max-width:150px">
                                    <?= $apt['notes'] ? clean($apt['notes']) : '—' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $badge ?>">
                                        <?= ucfirst($apt['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- ===== PATIENT REVIEWS ===== -->
        <div id="reviews" class="review-panel" style="margin-top:24px">
            <div class="table-container">
                <h3>
                    ⭐ Patient Reviews & Ratings
                    <span class="badge badge-teal"><?= count($reviews) ?></span>
                    <?php if ($avgRating > 0): ?>
                        <span class="badge badge-yellow" style="margin-left:8px">
                            ⭐ <?= number_format((float)$avgRating, 1) ?> / 5 avg
                        </span>
                    <?php endif; ?>
                </h3>

            <?php if (empty($reviews)): ?>
                <div class="empty-state">
                    <span class="empty-icon">⭐</span>
                    <p>No reviews yet.</p>
                    <p style="font-size:0.82rem; color:#94a3b8; margin-top:6px">
                        Reviews will appear here after patients rate their completed appointments.
                    </p>
                </div>
            <?php else: ?>

            <!-- RATING SUMMARY -->
            <div class="card card-teal" style="margin-bottom:16px; padding:16px">
                <div style="display:flex; gap:18px; align-items:center; flex-wrap:wrap">
                    <!-- Average Score -->
                    <div style="text-align:center; min-width:120px">
                        <div style="font-size:2.2rem; font-weight:800; color:#0d9488; line-height:1">
                            <?= number_format((float)$avgRating, 1) ?>
                        </div>
                        <div style="font-size:1rem; margin:4px 0">
                            <?php
                                $stars = '';
                                for ($i=1; $i<=5; $i++) {
                                    $stars .= $i <= round($avgRating) ? '⭐' : '☆';
                                }
                                echo $stars;
                            ?>
                        </div>
                        <div style="color:#64748b; font-size:0.78rem">
                            <?= $totalRatings ?> review<?= $totalRatings != 1 ? 's' : '' ?>
                        </div>
                    </div>

                    <!-- Star breakdown -->
                    <div style="flex:1; min-width:180px">
                        <?php
                        $starCounts = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
                        foreach ($reviews as $r) {
                            if (isset($starCounts[$r['rating']])) $starCounts[$r['rating']]++;
                        }
                        foreach ([5,4,3,2,1] as $star):
                            $count   = $starCounts[$star];
                            $percent = $totalRatings > 0 ? round(($count / $totalRatings) * 100) : 0;
                        ?>
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:5px; font-size:0.78rem">
                            <span style="min-width:20px; color:#f59e0b"><?= $star ?>⭐</span>
                            <div style="flex:1; background:#e2e8f0; border-radius:16px; height:6px; overflow:hidden">
                                <div style="width:<?= $percent ?>%; background:linear-gradient(90deg,#f59e0b,#fde68a); height:100%; border-radius:16px; transition:width 0.5s"></div>
                            </div>
                            <span style="min-width:28px; color:#64748b"><?= $count ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- REVIEWS LIST -->
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reviews as $i => $rev): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <strong><?= clean($rev['patient_name']) ?></strong>
                        </td>
                        <td>
                            <span style="color:#f59e0b; font-size:1rem">
                                <?php
                                    for ($s=1; $s<=5; $s++) {
                                        echo $s <= $rev['rating'] ? '⭐' : '☆';
                                    }
                                ?>
                            </span>
                            <span class="badge badge-yellow" style="margin-left:4px">
                                <?= $rev['rating'] ?>/5
                            </span>
                        </td>
                        <td style="max-width:300px; color:#374151; font-size:0.875rem">
                            "<?= clean($rev['comment']) ?>"
                        </td>
                        <td style="color:#94a3b8; font-size:0.8rem">
                            <?= date('d M Y', strtotime($rev['created_at'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php endif; ?>
            </div>
        </div>

    </div><!-- end main-content -->
</div><!-- end dashboard-layout -->

</body>
</html>