<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

$message = '';

// APPROVE — doctor can now login
if (isset($_GET['approve'])) {
    $id   = intval($_GET['approve']);
    $stmt = mysqli_prepare($conn, "UPDATE doctors SET status='active' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'success',
                'text'=>'✅ Doctor approved! Their account status is now approved. They can login.'];
}

// REJECT
if (isset($_GET['reject'])) {
    $id   = intval($_GET['reject']);
    $stmt = mysqli_prepare($conn, "UPDATE doctors SET status='rejected' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'error',
                'text'=>'❌ Doctor rejected. They will see a rejected message on login.'];
}

// BLOCK
if (isset($_GET['block'])) {
    $id   = intval($_GET['block']);
    $stmt = mysqli_prepare($conn, "UPDATE doctors SET status='blocked' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'error', 'text'=>'🚫 Doctor has been blocked.'];
}

// UNBLOCK
if (isset($_GET['unblock'])) {
    $id   = intval($_GET['unblock']);
    $stmt = mysqli_prepare($conn, "UPDATE doctors SET status='active' WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'✅ Doctor unblocked successfully.'];
}

// SET FEES — admin decides fees
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['set_fees'])) {
    $id   = intval($_POST['doc_id']);
    $fees = floatval($_POST['fees']);
    if ($fees < 0) {
        $message = ['type'=>'error', 'text'=>'Fees cannot be negative.'];
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE doctors SET fees=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'di', $fees, $id);
        mysqli_stmt_execute($stmt);
        $message = ['type'=>'success',
                    'text'=>'💰 Consultation fees set to ₹'.number_format($fees).' successfully.'];
    }
}

// Filter
$filter  = $_GET['filter'] ?? 'all';
$allowed = ['all','pending','active','rejected','blocked'];
if (!in_array($filter, $allowed)) $filter = 'all';

// Counts per status
$counts = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
        COUNT(*)                      AS total,
        SUM(status='pending')         AS pending,
        SUM(status='active')          AS active,
        SUM(status='rejected')        AS rejected,
        SUM(status='blocked')         AS blocked
     FROM doctors"));

// Fetch doctors based on filter
if ($filter === 'all') {
    $doctors = mysqli_fetch_all(mysqli_query($conn,
        "SELECT d.*, u.name, u.email, u.phone, s.name AS specialty, s.icon
         FROM doctors d
         JOIN users u ON d.user_id = u.id
         JOIN specializations s ON d.specialty_id = s.id
         ORDER BY FIELD(d.status,'pending','rejected','blocked','active'), d.id DESC"),
        MYSQLI_ASSOC);
} else {
    $stmt = mysqli_prepare($conn,
        "SELECT d.*, u.name, u.email, u.phone, s.name AS specialty, s.icon
         FROM doctors d
         JOIN users u ON d.user_id = u.id
         JOIN specializations s ON d.specialty_id = s.id
         WHERE d.status = ?
         ORDER BY d.id DESC");
    mysqli_stmt_bind_param($stmt, 's', $filter);
    mysqli_stmt_execute($stmt);
    $doctors = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors — Admin</title>
    <link rel="stylesheet" href="http://localhost/medibook1/style.css">
</head>
<body>
<div class="dashboard-layout">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-logo">🏥 Admin Panel</div>
        <nav class="sidebar-nav">
            <a href="index.php">📊 Dashboard</a>
            <a href="doctors.php" class="active">
                👨‍⚕️ Doctors
                <?php if ($counts['pending'] > 0): ?>
                    <span class="badge badge-yellow"><?= $counts['pending'] ?></span>
                <?php endif; ?>
            </a>
            <a href="users.php">👥 Users</a>
            <a href="time-slots.php">🕐 Time Slots</a>
            <a href="appointments.php">📅 Appointments</a>
            <a href="specializations.php">🏷️ Specializations</a>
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
        <h1 class="page-title">👨‍⚕️ Manage Doctors</h1>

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
            <div class="stat-card stat-green">
                <div class="stat-number"><?= $counts['active'] ?></div>
                <div class="stat-label">✅ Active</div>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-number"><?= $counts['rejected'] ?></div>
                <div class="stat-label">❌ Rejected</div>
            </div>
            <div class="stat-card stat-red">
                <div class="stat-number"><?= $counts['blocked'] ?></div>
                <div class="stat-label">🚫 Blocked</div>
            </div>
        </div>

        <!-- FILTER TABS -->
        <div class="filter-tabs" style="margin-bottom:20px">
            <a href="doctors.php"
               class="btn btn-sm <?= $filter==='all'      ?'btn-dark'   :'btn-light'?>">
               All (<?= $counts['total'] ?>)
            </a>
            <a href="doctors.php?filter=pending"
               class="btn btn-sm <?= $filter==='pending'  ?'btn-yellow' :'btn-light'?>">
               ⏳ Pending (<?= $counts['pending'] ?>)
            </a>
            <a href="doctors.php?filter=active"
               class="btn btn-sm <?= $filter==='active'   ?'btn-green'  :'btn-light'?>">
               ✅ Active (<?= $counts['active'] ?>)
            </a>
            <a href="doctors.php?filter=rejected"
               class="btn btn-sm <?= $filter==='rejected' ?'btn-danger' :'btn-light'?>">
               ❌ Rejected (<?= $counts['rejected'] ?>)
            </a>
            <a href="doctors.php?filter=blocked"
               class="btn btn-sm <?= $filter==='blocked'  ?'btn-danger' :'btn-light'?>">
               🚫 Blocked (<?= $counts['blocked'] ?>)
            </a>
        </div>

        <!-- DOCTORS TABLE -->
        <div class="table-container">
            <h3>
                <?= ucfirst($filter) ?> Doctors
                <span class="badge badge-teal"><?= count($doctors) ?></span>
            </h3>

            <?php if (empty($doctors)): ?>
                <div class="empty-state">
                    <span class="empty-icon">👨‍⚕️</span>
                    <p>No <?= $filter !== 'all' ? $filter : '' ?> doctors found.</p>
                    <p style="font-size:0.875rem; color:#94a3b8; margin-top:8px">
                        Doctors register themselves via the register page.
                    </p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Specialty</th>
                        <th>Exp</th>
                        <th>Fees (₹)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($doctors as $i => $doc): ?>
                    <?php
                        $sbadge = 'badge-yellow';
                        if ($doc['status']==='active')   $sbadge = 'badge-green';
                        if ($doc['status']==='rejected')  $sbadge = 'badge-red';
                        if ($doc['status']==='blocked')   $sbadge = 'badge-red';
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <strong>Dr. <?= clean($doc['name']) ?></strong><br>
                            <span style="font-size:0.78rem; color:#94a3b8">
                                <?= clean($doc['phone'] ?? '') ?>
                            </span>
                        </td>
                        <td style="font-size:0.82rem"><?= clean($doc['email']) ?></td>
                        <td><?= $doc['icon'] ?> <?= clean($doc['specialty']) ?></td>
                        <td><?= $doc['experience'] ?> yrs</td>
                        <td>
                            <!-- Admin sets fees -->
                            <form method="POST"
                                  style="display:flex; gap:5px; align-items:center"
                                  onsubmit="return confirm('Set fees to ₹'+this.fees.value+' for Dr. <?= clean($doc['name']) ?>?')">
                                <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                                <input type="number" name="fees"
                                       value="<?= (int)$doc['fees'] ?>"
                                       min="0" step="50"
                                       style="width:80px; padding:5px 8px;
                                              border:1px solid #e2e8f0;
                                              border-radius:6px;
                                              font-family:Poppins,sans-serif;
                                              font-size:0.8rem">
                                <button type="submit" name="set_fees"
                                        class="btn btn-yellow btn-sm">Set</button>
                            </form>
                        </td>
                        <td>
                            <span class="badge <?= $sbadge ?>">
                                <?= ucfirst($doc['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">

                                <!-- PENDING: show Approve + Reject -->
                                <?php if ($doc['status']==='pending'): ?>
                                    <a href="doctors.php?approve=<?= $doc['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Approve Dr. <?= clean($doc['name']) ?>? They will be able to login.')"
                                       class="btn btn-success btn-sm">✅ Approve</a>
                                    <a href="doctors.php?reject=<?= $doc['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Reject Dr. <?= clean($doc['name']) ?>?')"
                                       class="btn btn-danger btn-sm">❌ Reject</a>

                                <!-- ACTIVE: show Block -->
                                <?php elseif ($doc['status']==='active'): ?>
                                    <a href="doctors.php?block=<?= $doc['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Block Dr. <?= clean($doc['name']) ?>? They will not be able to login.')"
                                       class="btn btn-yellow btn-sm">🚫 Block</a>

                                <!-- BLOCKED: show Unblock -->
                                <?php elseif ($doc['status']==='blocked'): ?>
                                    <a href="doctors.php?unblock=<?= $doc['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Unblock Dr. <?= clean($doc['name']) ?>?')"
                                       class="btn btn-success btn-sm">✅ Unblock</a>

                                <!-- REJECTED: show Approve option -->
                                <?php elseif ($doc['status']==='rejected'): ?>
                                    <a href="doctors.php?approve=<?= $doc['id'] ?>&filter=<?= $filter ?>"
                                       onclick="return confirm('Approve this previously rejected doctor?')"
                                       class="btn btn-success btn-sm">✅ Approve Now</a>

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