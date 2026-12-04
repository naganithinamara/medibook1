<?php
function getSpecializations($conn) {
    $result = mysqli_query($conn, "SELECT * FROM specializations ORDER BY name ASC");
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getDoctors($conn, $specialty_id = null) {
    if ($specialty_id) {
        $sql  = "SELECT d.*, u.name, s.name AS specialty, s.icon
                 FROM doctors d
                 JOIN users u ON d.user_id = u.id
                 JOIN specializations s ON d.specialty_id = s.id
                 WHERE d.specialty_id = ? AND d.status = 'active'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $specialty_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $sql    = "SELECT d.*, u.name, s.name AS specialty, s.icon
                   FROM doctors d
                   JOIN users u ON d.user_id = u.id
                   JOIN specializations s ON d.specialty_id = s.id
                   WHERE d.status = 'active'";
        $result = mysqli_query($conn, $sql);
    }
    return ($result) ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getDoctor($conn, $doctor_id) {
    $sql  = "SELECT d.*, u.name, u.email, u.phone, s.name AS specialty
             FROM doctors d
             JOIN users u ON d.user_id = u.id
             JOIN specializations s ON d.specialty_id = s.id
             WHERE d.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

function getDoctorRating($conn, $doctor_id) {
    $sql  = "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total
             FROM reviews WHERE doctor_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

function getTimeSlots($conn, $doctor_id) {
    $sql  = "SELECT * FROM time_slots WHERE doctor_id = ? AND is_available = 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return ($result) ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getUserAppointments($conn, $user_id) {
    $sql  = "SELECT a.*, u.name AS doctor_name, s.name AS specialty,
             t.start_time, t.end_time
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             JOIN specializations s ON d.specialty_id = s.id
             JOIN time_slots t ON a.slot_id = t.id
             WHERE a.user_id = ?
             ORDER BY a.appointment_date DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return ($result) ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function showStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= $i <= $rating ? '⭐' : '☆';
    }
    return $stars;
}

function ensureSecurityColumns($conn) {
    $required = [
        'security_question1' => 'VARCHAR(255) DEFAULT NULL',
        'security_answer1'   => 'VARCHAR(255) DEFAULT NULL',
        'security_question2' => 'VARCHAR(255) DEFAULT NULL',
        'security_answer2'   => 'VARCHAR(255) DEFAULT NULL',
    ];

    $result = mysqli_query($conn, "SHOW COLUMNS FROM users");
    $existing = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $existing[$row['Field']] = true;
    }

    foreach ($required as $column => $definition) {
        if (!isset($existing[$column])) {
            mysqli_query($conn, "ALTER TABLE users ADD COLUMN $column $definition");
        }
    }
}

function clean($data) {
    return htmlspecialchars(strip_tags(trim($data ?? '')));
}
?>