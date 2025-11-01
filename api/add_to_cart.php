<?php
session_start();
require_once '../controllers/MenuController.php';
require_once '../helpers/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$itemId = (int)($_POST['item_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 1);

if ($itemId <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item or quantity']);
    exit;
}

// Validate menu item exists and is available
$menuController = new MenuController();
$item = $menuController->getMenuItemById($itemId);

if (!$item || !$item['is_available']) {
    echo json_encode(['success' => false, 'message' => 'Menu item not available']);
    exit;
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add or update item in cart
if (isset($_SESSION['cart'][$itemId])) {
    $_SESSION['cart'][$itemId]['quantity'] += $quantity;
} else {
    $_SESSION['cart'][$itemId] = [
        'item_id' => $itemId,
        'item_name' => $item['item_name'],
        'price' => $item['price'],
        'quantity' => $quantity
    ];
}

$cartCount = array_sum(array_column($_SESSION['cart'], 'quantity'));

// Notify staff about new cart activity
$staffEmails = getStaffEmails();
$customerName = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
$subject = "New Cart Activity - Customer Added Item";
$message = "Customer $customerName has added an item to their cart.\n\nItem: " . $item['item_name'] . "\nQuantity: $quantity\n\nPlease check the staff dashboard for cart updates.";

// Store notification in session for staff to see
if (!isset($_SESSION['staff_notifications'])) {
    $_SESSION['staff_notifications'] = [];
}
$_SESSION['staff_notifications'][] = [
    'type' => 'cart_activity',
    'customer_name' => $customerName,
    'item_name' => $item['item_name'],
    'quantity' => $quantity,
    'timestamp' => time()
];

foreach ($staffEmails as $email) {
    // For now, just log the notification. In production, send actual email
    error_log("Staff notification: $subject - $message to $email");
}

echo json_encode([
    'success' => true,
    'message' => 'Item added to cart successfully',
    'cart_count' => $cartCount
]);
?>
