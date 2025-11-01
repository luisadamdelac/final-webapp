<?php
session_start();
require_once '../controllers/OrderController.php';
require_once '../controllers/PaymentController.php';
require_once '../helpers/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$paymentMethod = $input['payment_method'] ?? '';

if (!in_array($paymentMethod, ['cash', 'gcash', 'maya'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
    exit;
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
    'order_type' => 'takeout' // Since it's customer ordering from menu
];

$result = $orderController->createOrder($orderData);

if (!$result['success']) {
    echo json_encode($result);
    exit;
}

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
    // Clear cart after successful payment
    unset($_SESSION['cart']);

    // Send notification to staff (simple email for now)
    $staffEmails = getStaffEmails();
    $customerName = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
    $subject = "New Order Payment Received - Order #$orderId";
    $message = "A new order has been paid by $customerName.\n\nOrder ID: $orderId\nTotal: ₱" . number_format($totalAmount, 2) . "\nPayment Method: " . ucfirst($paymentMethod) . "\n\nPlease process the order.";

    foreach ($staffEmails as $email) {
        // For now, just log the notification. In production, send actual email
        error_log("Staff notification: $subject - $message to $email");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Order placed and payment processed successfully!',
        'order_id' => $orderId
    ]);
} else {
    echo json_encode($paymentResult);
}
?>
