<?php
require_once 'auth.php';
require_once 'db.php';
require_once 'functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$appointments = getUserAppointments($conn, $user_id);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="my-appointments.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Write CSV header
fputcsv($output, ['Doctor', 'Specialty', 'Date', 'Time', 'Status', 'Notes']);

// Write data
foreach ($appointments as $apt) {
    fputcsv($output, [
        $apt['doctor_name'],
        $apt['specialty'],
        $apt['appointment_date'],
        $apt['start_time'] . ' - ' . $apt['end_time'],
        ucfirst($apt['status']),
        $apt['notes'] ?? ''
    ]);
}

fclose($output);
exit;
?>