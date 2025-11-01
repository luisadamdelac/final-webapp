<?php
session_start();
$pageTitle = 'Payment Management - Platia Restaurant';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
    <?php
    require_once '../../views/header.php';
    require_once '../../controllers/PaymentController.php';
    require_once '../../helpers/functions.php';

    // Check if user is admin or staff
    $user = getCurrentUser();
    if (!$user || !in_array($user['role'], ['admin', 'staff'])) {
        header('Location: ../login.php');
        exit;
    }

    $paymentController = new PaymentController();
    $message = '';
    $messageType = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['process_payment'])) {
            $result = $paymentController->processPayment([
                'order_id' => (int)$_POST['order_id'],
                'staff_id' => $user['user_id'],
                'payment_method' => sanitizeInput($_POST['payment_method']),
                'amount' => (float)$_POST['amount']
            ]);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        } elseif (isset($_POST['refund_payment'])) {
            $result = $paymentController->refundPayment((int)$_POST['payment_id'], isset($_POST['refund_amount']) ? (float)$_POST['refund_amount'] : null);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        }
    }

    // Get payments with filters
    $methodFilter = $_GET['method'] ?? '';
    $dateFilter = $_GET['date'] ?? '';

    $filters = [];
    if ($methodFilter) $filters['payment_method'] = $methodFilter;
    if ($dateFilter) $filters['date'] = $dateFilter;

    $payments = $paymentController->getPayments($filters);

    // Get payment statistics
    $totalPayments = count($payments);
    $totalAmount = array_sum(array_column($payments, 'amount'));
    $cashPayments = count(array_filter($payments, fn($p) => $p['payment_method'] === 'cash'));
    $cardPayments = count(array_filter($payments, fn($p) => $p['payment_method'] === 'card'));
    $gcashPayments = count(array_filter($payments, fn($p) => $p['payment_method'] === 'gcash'));
    $mayaPayments = count(array_filter($payments, fn($p) => $p['payment_method'] === 'maya'));

    // Get recent payments
    $recentPayments = $paymentController->getRecentPayments(10);
