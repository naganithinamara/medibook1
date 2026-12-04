<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isDoctor() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'doctor';
}

function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: http://localhost/medibook1/login.php");
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header("Location: http://localhost/medibook1/index.php");
        exit;
    }
}

function requireDoctor() {
    if (!isDoctor()) {
        header("Location: http://localhost/medibook1/index.php");
        exit;
    }
}

function loginUser($conn, $email, $password) {

    // Step 1 — find user by email
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // Step 2 — user not found
    if (!$user) return false;

    // Step 3 — wrong password
    if (!password_verify($password, $user['password'])) return false;

    // Step 4 — if doctor, check approval status
    if ($user['role'] === 'doctor') {
        $stmt2 = mysqli_prepare($conn,
            "SELECT status FROM doctors WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt2, 'i', $user['id']);
        mysqli_stmt_execute($stmt2);
        $doc = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));

        if (!$doc)                          return 'pending';  // no profile yet
        if ($doc['status'] === 'pending')   return 'pending';  // waiting for approval
        if ($doc['status'] === 'rejected')  return 'rejected'; // admin rejected
        if ($doc['status'] === 'blocked')   return 'blocked';  // admin blocked
    }

    // Step 5 — blocked user
    if ($user['status'] !== 'active') return false;

    // Step 6 — success, set session
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['role']      = $user['role'];
    return $user['role'];
}

function logoutUser() {
    session_unset();
    session_destroy();
    header("Location: http://localhost/medibook1/index.php");
    exit;
}
?>