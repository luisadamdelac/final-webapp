<?php
session_start();
require_once '../helpers/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view cart']);
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$cartItems = [];
$total = 0;

foreach ($cart as $item) {
    $itemTotal = $item['price'] * $item['quantity'];
    $total += $itemTotal;

    $cartItems[] = [
        'item_id' => $item['item_id'],
        'item_name' => $item['item_name'],
        'price' => $item['price'],
        'quantity' => $item['quantity'],
        'total' => $itemTotal
    ];
}

echo json_encode([
    'success' => true,
    'cart' => $cartItems,
    'total' => $total,
    'count' => array_sum(array_column($cart, 'quantity'))
]);
?>
