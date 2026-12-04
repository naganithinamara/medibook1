<?php
require_once '../auth.php';
require_once '../db.php';
require_once '../functions.php';
requireAdmin();

$message = '';

// ---- ADD SLOT ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_slot'])) {
    $doctor_id  = intval($_POST['doctor_id']  ?? 0);
    $start_time = clean($_POST['start_time']  ?? '');
    $end_time   = clean($_POST['end_time']    ?? '');

    if (!$doctor_id || !$start_time || !$end_time) {
        $message = ['type'=>'error', 'text'=>'All fields are required.'];
    } elseif ($start_time >= $end_time) {
        $message = ['type'=>'error', 'text'=>'End time must be after start time.'];
    } else {
        // Check duplicate
        $chk = mysqli_prepare($conn,
            "SELECT id FROM time_slots
             WHERE doctor_id=? AND start_time=?");
        mysqli_stmt_bind_param($chk, 'is', $doctor_id, $start_time);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $message = ['type'=>'error', 'text'=>'This slot already exists for this doctor.'];
        } else {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO time_slots (doctor_id, day_of_week, start_time, end_time, is_available)
                 VALUES (?, '', ?, ?, 1)");
            mysqli_stmt_bind_param($stmt, 'iss', $doctor_id, $start_time, $end_time);
            if (mysqli_stmt_execute($stmt)) {
                $message = ['type'=>'success', 'text'=>'Time slot added successfully!'];
            } else {
                $message = ['type'=>'error', 'text'=>'Failed to add slot. Please try again.'];
            }
        }
    }
}

// ---- DELETE SLOT ----
if (isset($_GET['delete'])) {
    $id   = intval($_GET['delete']);
    $stmt = mysqli_prepare($conn, "DELETE FROM time_slots WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'Time slot deleted.'];
}

// ---- TOGGLE AVAILABILITY ----
if (isset($_GET['toggle'])) {
    $id   = intval($_GET['toggle']);
    $stmt = mysqli_prepare($conn,
        "UPDATE time_slots SET is_available = IF(is_available=1, 0, 1) WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $message = ['type'=>'success', 'text'=>'Slot availability updated.'];
}

// ---- FILTER BY DOCTOR ----
$filter_doctor = intval($_GET['doctor_id'] ?? 0);

// Fetch all active doctors
$doctors = mysqli_fetch_all(mysqli_query($conn,
    "SELECT d.id, u.name, s.name AS specialty, s.icon
     FROM doctors d
     JOIN users u ON d.user_id = u.id
     JOIN specializations s ON d.specialty_id = s.id
     WHERE d.status = 'active'
     ORDER BY u.name ASC"),
    MYSQLI_ASSOC);

// Fetch slots
if ($filter_doctor) {
    $slotsStmt = mysqli_prepare($conn,
        "SELECT t.*, u.name AS doctor_name, s.name AS specialty
         FROM time_slots t
         JOIN doctors d ON t.doctor_id = d.id
         JOIN users u ON d.user_id = u.id
         JOIN specializations s ON d.specialty_id = s.id
         WHERE t.doctor_id = ?
         ORDER BY t.start_time ASC");
    mysqli_stmt_bind_param($slotsStmt, 'i', $filter_doctor);
    mysqli_stmt_execute($slotsStmt);
    $slots = mysqli_fetch_all(mysqli_stmt_get_result($slotsStmt), MYSQLI_ASSOC);
} else {
    $slots = mysqli_fetch_all(mysqli_query($conn,
        "SELECT t.*, u.name AS doctor_name, s.name AS specialty
         FROM time_slots t
         JOIN doctors d ON t.doctor_id = d.id
         JOIN users u ON d.user_id = u.id
         JOIN specializations s ON d.specialty_id = s.id
         ORDER BY u.name ASC, t.start_time ASC"),
        MYSQLI_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Time Slots — Admin</title>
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
            <a href="time-slots.php" class="active">🕐 Time Slots</a>
            <a href="users.php">👥 Users</a>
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
        <h1 class="page-title">🕐 Manage Time Slots</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type']==='success'?'success':'error' ?>">
                <?= $message['text'] ?>
            </div>
        <?php endif; ?>

        <?php if (empty($doctors)): ?>
            <div class="alert alert-info">
                ℹ️ No active doctors found. Please add doctors first from the
                <a href="doctors.php" style="color:#0d9488; font-weight:600">Doctors page</a>.
            </div>
        <?php else: ?>

        <div class="grid-2" style="align-items:start">

            <!-- ADD SLOT FORM -->
            <div class="card card-teal">
                <div class="card-title">➕ Add New Time Slot</div>

                <form method="POST" id="addSlotForm" onsubmit="return validateSlot()">

                    <div class="form-group">
                        <label>Select Doctor *</label>
                        <select name="doctor_id" id="sl_doctor" onchange="liveCheck('sl_doctor')">
                            <option value="">-- Select Doctor --</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= $doc['id'] ?>"
                                    <?= $filter_doctor == $doc['id'] ? 'selected' : '' ?>>
                                    Dr. <?= clean($doc['name']) ?>
                                    — <?= $doc['icon'] ?> <?= clean($doc['specialty']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="error-msg" id="sl_doctor-error"></div>
                    </div>

                    <div class="admin-form-grid">
                        <div class="form-group">
                            <label>Start Time *</label>
                            <input type="time" name="start_time" id="sl_start"
                                   oninput="liveCheck('sl_start')">
                            <div class="error-msg" id="sl_start-error"></div>
                        </div>
                        <div class="form-group">
                            <label>End Time *</label>
                            <input type="time" name="end_time" id="sl_end"
                                   oninput="liveCheck('sl_end')">
                            <div class="error-msg" id="sl_end-error"></div>
                        </div>
                    </div>

                    <button type="submit" name="add_slot"
                            class="btn btn-primary btn-full" id="addSlotBtn">
                        ➕ Add Time Slot
                    </button>
                </form>

                <!-- QUICK ADD BUTTONS -->
                <div style="margin-top:20px">
                    <div style="font-size:0.82rem; font-weight:600; color:#64748b; margin-bottom:10px">
                        ⚡ Quick fill time:
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px">
                        <button class="btn btn-light btn-sm" onclick="quickTime('09:00','09:30')">9:00 AM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('10:00','10:30')">10:00 AM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('11:00','11:30')">11:00 AM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('12:00','12:30')">12:00 PM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('14:00','14:30')">2:00 PM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('15:00','15:30')">3:00 PM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('16:00','16:30')">4:00 PM</button>
                        <button class="btn btn-light btn-sm" onclick="quickTime('17:00','17:30')">5:00 PM</button>
                    </div>
                </div>
            </div>

            <!-- FILTER BY DOCTOR -->
            <div>
                <div class="card card-blue" style="margin-bottom:16px">
                    <div class="card-title">🔍 Filter by Doctor</div>
                    <form method="GET">
                        <div class="form-group">
                            <select name="doctor_id" onchange="this.form.submit()">
                                <option value="">-- All Doctors --</option>
                                <?php foreach ($doctors as $doc): ?>
                                    <option value="<?= $doc['id'] ?>"
                                        <?= $filter_doctor == $doc['id'] ? 'selected' : '' ?>>
                                        Dr. <?= clean($doc['name']) ?>
                                        — <?= clean($doc['specialty']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($filter_doctor): ?>
                            <a href="time-slots.php" class="btn btn-light btn-sm">
                                ✕ Clear Filter
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- STATS -->
                <div class="stats-grid" style="grid-template-columns:1fr 1fr; margin-bottom:0">
                    <div class="stat-card stat-green">
                        <div class="stat-number">
                            <?= count(array_filter($slots, fn($s) => $s['is_available']==1)) ?>
                        </div>
                        <div class="stat-label">✅ Available</div>
                    </div>
                    <div class="stat-card stat-red">
                        <div class="stat-number">
                            <?= count(array_filter($slots, fn($s) => $s['is_available']==0)) ?>
                        </div>
                        <div class="stat-label">❌ Unavailable</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLOTS TABLE -->
        <div class="table-container" style="margin-top:24px">
            <h3>
                <?= $filter_doctor ? 'Slots for Dr. '.clean($doctors[array_search($filter_doctor, array_column($doctors,'id'))]['name'] ?? '') : 'All Time Slots' ?>
                <span class="badge badge-teal"><?= count($slots) ?></span>
            </h3>

            <?php if (empty($slots)): ?>
                <div class="empty-state">
                    <span class="empty-icon">🕐</span>
                    <p>No time slots found.</p>
                    <p style="font-size:0.82rem; color:#94a3b8; margin-top:6px">
                        Use the form above to add time slots for doctors.
                    </p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Doctor</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Duration</th>
                        <th>Available</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($slots as $i => $slot): ?>
                    <?php
                        $start    = strtotime($slot['start_time']);
                        $end      = strtotime($slot['end_time']);
                        $duration = round(($end - $start) / 60) . ' min';
                        $keepFilter = $filter_doctor ? '?doctor_id='.$filter_doctor : '';
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <strong>Dr. <?= clean($slot['doctor_name']) ?></strong><br>
                            <span style="font-size:0.78rem; color:#64748b">
                                <?= clean($slot['specialty']) ?>
                            </span>
                        </td>
                        <td>🕐 <?= date('h:i A', strtotime($slot['start_time'])) ?></td>
                        <td>🕐 <?= date('h:i A', strtotime($slot['end_time'])) ?></td>
                        <td>
                            <span class="badge badge-teal"><?= $duration ?></span>
                        </td>
                        <td>
                            <?php if ($slot['is_available']): ?>
                                <span class="badge badge-green">✅ Yes</span>
                            <?php else: ?>
                                <span class="badge badge-red">❌ No</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <!-- Toggle availability -->
                                <a href="time-slots.php?toggle=<?= $slot['id'] ?><?= $filter_doctor ? '&doctor_id='.$filter_doctor : '' ?>"
                                   class="btn btn-sm <?= $slot['is_available'] ? 'btn-yellow' : 'btn-success' ?>">
                                   <?= $slot['is_available'] ? '🚫 Disable' : '✅ Enable' ?>
                                </a>
                                <!-- Delete -->
                                <a href="time-slots.php?delete=<?= $slot['id'] ?><?= $filter_doctor ? '&doctor_id='.$filter_doctor : '' ?>"
                                   onclick="return confirm('Delete this time slot?')"
                                   class="btn btn-danger btn-sm">🗑️ Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <?php endif; ?>
    </div>
</div>

<!-- ===== JS VALIDATION ===== -->
<script>
function validateSlot() {
    var valid = true;

    var doctor = document.getElementById('sl_doctor').value;
    if (!doctor) { showError('sl_doctor', '⚠️ Please select a doctor.'); valid=false; }
    else clearError('sl_doctor');


    var start = document.getElementById('sl_start').value;
    if (!start) { showError('sl_start', '⚠️ Start time is required.'); valid=false; }
    else clearError('sl_start');

    var end = document.getElementById('sl_end').value;
    if (!end) {
        showError('sl_end', '⚠️ End time is required.'); valid=false;
    } else if (start && end <= start) {
        showError('sl_end', '⚠️ End time must be after start time.'); valid=false;
    } else clearError('sl_end');

    if (!valid) {
        var btn = document.getElementById('addSlotBtn');
        btn.classList.add('shake');
        setTimeout(function(){ btn.classList.remove('shake'); }, 500);
        var firstErr = document.querySelector('.input-error');
        if (firstErr) firstErr.scrollIntoView({ behavior:'smooth', block:'center' });
    }
    return valid;
}

function liveCheck(id) {
    var val = document.getElementById(id).value;
    if (id==='sl_doctor') { if(!val) showError(id,'⚠️ Select a doctor.'); else clearError(id); }
    if (id==='sl_start')  { if(!val) showError(id,'⚠️ Required.'); else clearError(id); }
    if (id==='sl_end') {
        var start = document.getElementById('sl_start').value;
        if (!val) showError(id,'⚠️ Required.');
        else if (start && val <= start) showError(id,'⚠️ Must be after start time.');
        else clearError(id);
    }
}

function quickTime(start, end) {
    document.getElementById('sl_start').value = start;
    document.getElementById('sl_end').value   = end;
    clearError('sl_start');
    clearError('sl_end');
}

function showError(id, msg) {
    var el = document.getElementById(id);
    var er = document.getElementById(id+'-error');
    if (!el||!er) return;
    el.classList.add('input-error'); el.classList.remove('input-success');
    er.innerText=msg; er.style.display='block';
}
function clearError(id) {
    var el = document.getElementById(id);
    var er = document.getElementById(id+'-error');
    if (!el||!er) return;
    el.classList.remove('input-error'); el.classList.add('input-success');
    er.style.display='none';
}
</script>

<style>
@keyframes shake {
    0%,100%{transform:translateX(0)} 20%{transform:translateX(-8px)}
    40%{transform:translateX(8px)} 60%{transform:translateX(-5px)} 80%{transform:translateX(5px)}
}
.shake { animation:shake 0.5s ease; }
</style>

</body>
</html>