<?php
session_start();
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/PaymentController.php';
require_once __DIR__ . '/../helpers/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    redirect('menu.php');
}

$paymentMethod = $_POST['payment_method'] ?? '';
if (!in_array($paymentMethod, ['cash', 'gcash', 'maya'])) {
    $error = 'Invalid payment method.';
}

$orderController = new OrderController();
$paymentController = new PaymentController();

// Prepare order items from cart
$orderItems = [];
$totalAmount = 0;
foreach ($_SESSION['cart'] as $itemId => $item) {
    $orderItems[] = [
        'item_id' => $itemId,
        'quantity' => $item['quantity'],
        'price' => $item['price'],
        'item_name' => $item['item_name']
    ];
    $totalAmount += $item['price'] * $item['quantity'];
}

// Create order
$orderData = [
    'customer_id' => $_SESSION['user_id'],
    'order_items' => $orderItems,
    'order_type' => 'takeout'
];

$result = $orderController->createOrder($orderData);

if (!$result['success']) {
    $error = $result['message'] ?? 'Failed to create order.';
}

if (empty($error)) {
    $orderId = $result['order_id'];
    $totalAmount = $result['total'];

    // Process payment
    $paymentData = [
        'order_id' => $orderId,
        'amount' => $totalAmount,
        'payment_method' => $paymentMethod
    ];

    $paymentResult = $paymentController->processPayment($paymentData);

    if ($paymentResult['success']) {
        // Clear cart
        unset($_SESSION['cart']);
        // Show success page below
        $success = true;
    } else {
        $error = $paymentResult['message'] ?? 'Failed to process payment.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Platia Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../views/header.php'; ?>

    <div class="container mt-5">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <h4 class="alert-heading">Payment Successful</h4>
                <p>Your order has been placed and payment was processed successfully.</p>
                <hr>
                <p class="mb-0">Order #<?php echo htmlspecialchars($orderId); ?> — Total: <?php echo formatPrice($totalAmount); ?></p>
            </div>
            <a href="index.php" class="btn btn-primary">Continue Shopping</a>
        <?php else: ?>
            <div class="alert alert-danger">
                <h4 class="alert-heading">Payment Error</h4>
                <p><?php echo htmlspecialchars($error ?? 'An error occurred during checkout.'); ?></p>
            </div>
            <a href="menu.php" class="btn btn-secondary">Back to Menu</a>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../views/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
