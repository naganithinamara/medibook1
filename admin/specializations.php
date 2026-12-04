<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

$message = '';

// ADD
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_spec'])) {
    $name = clean($_POST['name'] ?? '');
    $icon = clean($_POST['icon'] ?? '🏥');
    $desc = clean($_POST['description'] ?? '');
    if ($name) {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO specializations (name, icon, description) VALUES (?,?,?)");
        mysqli_stmt_bind_param($stmt, 'sss', $name, $icon, $desc);
        mysqli_stmt_execute($stmt);
        $message = ['type'=>'success', 'text'=>"Specialization '$name' added."];
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id   = intval($_GET['delete']);
    $stmt = mysqli_prepare($conn, "DELETE FROM specializations WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'Specialization deleted.'];
}

$specs = mysqli_fetch_all(mysqli_query($conn,
    "SELECT s.*, COUNT(d.id) AS doctor_count
     FROM specializations s
     LEFT JOIN doctors d ON d.specialty_id = s.id
     GROUP BY s.id
     ORDER BY s.name ASC"),
    MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Specializations — Admin</title>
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
            <a href="appointments.php">📅 Appointments</a>
            <a href="specializations.php" class="active">🏷️ Specializations</a>
            <a href="../logout.php">🚪 Logout</a>
        </nav>
        <div class="sidebar-footer">
            Logged in as<br>
            <strong><?= clean($_SESSION['user_name']) ?></strong><br>
            <span>Administrator</span>
        </div>
    </div>

    <div class="main-content">
        <h1 class="page-title">🏷️ Manage Specializations</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type']==='success'?'success':'error' ?>">
                <?= $message['text'] ?>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <!-- ADD FORM -->
            <div class="card card-teal">
                <div class="card-title">➕ Add New Specialization</div>
                <form method="POST">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" placeholder="e.g. Cardiology" required>
                    </div>
                    <div class="form-group">
                        <label>Icon (emoji)</label>
                        <input type="text" name="icon" placeholder="e.g. ❤️" value="🏥">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"
                                  placeholder="Brief description..."></textarea>
                    </div>
                    <button type="submit" name="add_spec"
                            class="btn btn-primary btn-full">Add Specialization</button>
                </form>
            </div>

            <!-- LIST -->
            <div class="table-container" style="margin-bottom:0">
                <h3>All Specializations
                    <span class="badge badge-teal"><?= count($specs) ?></span>
                </h3>
                <?php if (empty($specs)): ?>
                    <div class="empty-state">
                        <span class="empty-icon">🏷️</span>
                        <p>No specializations added yet.</p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Icon</th>
                            <th>Name</th>
                            <th>Doctors</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($specs as $i => $s): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td style="font-size:1.5rem"><?= $s['icon'] ?></td>
                            <td><strong><?= clean($s['name']) ?></strong></td>
                            <td>
                                <span class="badge badge-blue"><?= $s['doctor_count'] ?> doctors</span>
                            </td>
                            <td>
                                <?php if ($s['doctor_count'] == 0): ?>
                                    <a href="specializations.php?delete=<?= $s['id'] ?>"
                                       onclick="return confirm('Delete <?= clean($s['name']) ?>?')"
                                       class="btn btn-danger btn-sm">🗑️ Delete</a>
                                <?php else: ?>
                                    <span class="text-gray" style="font-size:0.8rem">
                                        Has doctors
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>