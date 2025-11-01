<?php
session_start();
require_once '../helpers/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || getUserRole() !== 'staff') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check for recent cart activity notifications
$hasNewActivity = false;

if (isset($_SESSION['staff_notifications'])) {
    // Check if there are any notifications from the last 5 minutes
    $fiveMinutesAgo = time() - 300; // 5 minutes in seconds

    foreach ($_SESSION['staff_notifications'] as $notification) {
        if ($notification['timestamp'] > $fiveMinutesAgo) {
            $hasNewActivity = true;
            break;
        }
    }
}

echo json_encode([
    'success' => true,
    'has_new_activity' => $hasNewActivity
]);
?>
