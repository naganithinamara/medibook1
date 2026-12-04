<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

$message = '';

// BLOCK USER
if (isset($_GET['block'])) {
    $id   = intval($_GET['block']);
    $stmt = mysqli_prepare($conn, "UPDATE users SET status='blocked' WHERE id=? AND role='user'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'error', 'text'=>'User blocked.'];
}

// UNBLOCK USER
if (isset($_GET['unblock'])) {
    $id   = intval($_GET['unblock']);
    $stmt = mysqli_prepare($conn, "UPDATE users SET status='active' WHERE id=? AND role='user'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'User unblocked.'];
}

// DELETE USER
if (isset($_GET['delete'])) {
    $id   = intval($_GET['delete']);
    $s1   = mysqli_prepare($conn, "DELETE FROM appointments WHERE user_id=?");
    mysqli_stmt_bind_param($s1, 'i', $id); mysqli_stmt_execute($s1);
    $s2   = mysqli_prepare($conn, "DELETE FROM users WHERE id=? AND role='user'");
    mysqli_stmt_bind_param($s2, 'i', $id); mysqli_stmt_execute($s2);
    $message = ['type'=>'success', 'text'=>'User deleted.'];
}

// Fetch all patients
$users = mysqli_fetch_all(mysqli_query($conn,
    "SELECT u.*, COUNT(a.id) AS total_apts
     FROM users u
     LEFT JOIN appointments a ON a.user_id = u.id
     WHERE u.role = 'user'
     GROUP BY u.id
     ORDER BY u.id DESC"),
    MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — Admin</title>
    <link rel="stylesheet" href="http://localhost/medibook1/style.css">
</head>
<body>
<div class="dashboard-layout">

    <div class="sidebar">
        <div class="sidebar-logo">🏥 Admin Panel</div>
        <nav class="sidebar-nav">
            <a href="index.php">📊 Dashboard</a>
            <a href="doctors.php">👨‍⚕️ Doctors</a>
            <a href="users.php" class="active">👥 Users</a>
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

    <div class="main-content">
        <h1 class="page-title">👥 Manage Users</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type']==='success' ? 'success':'error' ?>">
                <?= $message['text'] ?>
            </div>
        <?php endif; ?>

        <!-- Search -->
        <div class="search-box">
            <input type="text" id="searchInput" class="search-input"
                   placeholder="🔍 Search by name or email..."
                   oninput="searchUsers()">
        </div>

        <div class="table-container">
            <h3>All Patients
                <span class="badge badge-teal"><?= count($users) ?></span>
            </h3>

            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <span class="empty-icon">👥</span>
                    <p>No patients registered yet.</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Appointments</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="usersTable">
                <?php foreach ($users as $i => $u): ?>
                    <tr class="user-row">
                        <td><?= $i+1 ?></td>
                        <td><strong><?= clean($u['name']) ?></strong></td>
                        <td style="font-size:0.82rem"><?= clean($u['email']) ?></td>
                        <td><?= clean($u['phone'] ?? '—') ?></td>
                        <td>
                            <span class="badge badge-teal"><?= $u['total_apts'] ?> apts</span>
                        </td>
                        <td style="font-size:0.82rem; color:#64748b">
                            <?= date('d M Y', strtotime($u['created_at'])) ?>
                        </td>
                        <td>
                            <span class="badge <?= $u['status']==='active' ? 'badge-green':'badge-red' ?>">
                                <?= ucfirst($u['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($u['status']==='active'): ?>
                                    <a href="users.php?block=<?= $u['id'] ?>"
                                       onclick="return confirm('Block <?= clean($u['name']) ?>?')"
                                       class="btn btn-yellow btn-sm">🚫 Block</a>
                                <?php else: ?>
                                    <a href="users.php?unblock=<?= $u['id'] ?>"
                                       onclick="return confirm('Unblock <?= clean($u['name']) ?>?')"
                                       class="btn btn-success btn-sm">✅ Unblock</a>
                                <?php endif; ?>
                                <a href="users.php?delete=<?= $u['id'] ?>"
                                   onclick="return confirm('Delete <?= clean($u['name']) ?>? All their appointments will also be deleted.')"
                                   class="btn btn-danger btn-sm">🗑️ Delete</a>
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

<script>
function searchUsers() {
    var q   = document.getElementById('searchInput').value.toLowerCase();
    var rows = document.querySelectorAll('.user-row');
    rows.forEach(function(row) {
        var text = row.innerText.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>