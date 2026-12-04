<?php
require_once 'auth.php';
require_once 'db.php';
requireLogin();

$apt_id = intval($_GET['id'] ?? 0);
if ($apt_id) {
    $sql  = "UPDATE appointments SET status = 'cancelled' WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $apt_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
}
header("Location: my-appointments.php");
exit;
?>