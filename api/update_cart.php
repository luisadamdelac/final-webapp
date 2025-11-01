<?php
session_start();
require_once '../helpers/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to update cart']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$itemId = (int)($_POST['item_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 1);

if ($itemId <= 0 || $quantity < 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item or quantity']);
    exit;
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($quantity === 0) {
    // Remove item if quantity is 0
    unset($_SESSION['cart'][$itemId]);
} else {
    // Update quantity
    if (isset($_SESSION['cart'][$itemId])) {
        $_SESSION['cart'][$itemId]['quantity'] = $quantity;
    } else {
        echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
        exit;
    }
}

$cartCount = array_sum(array_column($_SESSION['cart'], 'quantity'));

echo json_encode([
    'success' => true,
    'message' => 'Cart updated successfully',
    'cart_count' => $cartCount
]);
?>
