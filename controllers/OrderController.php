<?php
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/MenuItem.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../helpers/functions.php';

class OrderController {
    private $orderModel;
    private $menuItemModel;
    private $paymentModel;

    public function __construct() {
        $this->orderModel = new Order();
        $this->menuItemModel = new MenuItem();
        $this->paymentModel = new Payment();
    }

    public function createOrder($data) {
        // Validate input
        if (empty($data['customer_id']) || empty($data['order_items'])) {
            return ['success' => false, 'message' => 'Customer and order items are required'];
        }

        // Calculate total
        $total = 0;
        $validItems = [];

        foreach ($data['order_items'] as $item) {
            $menuItem = $this->menuItemModel->getById($item['item_id']);
            if (!$menuItem || !$menuItem['is_available']) {
                return ['success' => false, 'message' => 'Invalid or unavailable menu item: ' . $item['item_name']];
            }

            $itemTotal = $menuItem['price'] * $item['quantity'];
            $total += $itemTotal;

            $validItems[] = [
                'item_id' => $item['item_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $menuItem['price']
            ];
        }

        // Create order
        $orderData = [
            'customer_id' => $data['customer_id'],
            'staff_id' => $data['staff_id'] ?? null,
            'table_id' => $data['table_id'] ?? null,
            'order_type' => $data['order_type'] ?? 'dine-in',
            'total_amount' => $total,
            'notes' => $data['notes'] ?? ''
        ];

        $orderId = $this->orderModel->create($orderData);
        if (!$orderId) {
            return ['success' => false, 'message' => 'Failed to create order'];
        }

        // Add order items
        foreach ($validItems as $item) {
            $this->orderModel->addOrderItem($orderId, $item['item_id'], $item['quantity'], $item['unit_price']);
        }

        return [
            'success' => true,
            'message' => 'Order created successfully',
            'order_id' => $orderId,
            'total' => $total
        ];
    }

    public function getOrders($filters = []) {
        return $this->orderModel->getAll($filters);
    }

    public function getOrder($id) {
        $order = $this->orderModel->getById($id);
        if ($order) {
            $order['items'] = $this->orderModel->getOrderItems($id);
            $order['payments'] = $this->paymentModel->getByOrderId($id);
        }
        return $order;
    }

    public function updateOrderStatus($id, $status) {
        $validStatuses = ['pending', 'preparing', 'completed', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'Invalid status'];
        }

        if ($this->orderModel->updateStatus($id, $status)) {
            return ['success' => true, 'message' => 'Order status updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update order status'];
    }

    public function addOrderItem($orderId, $itemId, $quantity) {
        $menuItem = $this->menuItemModel->getById($itemId);
        if (!$menuItem || !$menuItem['is_available']) {
            return ['success' => false, 'message' => 'Invalid or unavailable menu item'];
        }

        if ($this->orderModel->addOrderItem($orderId, $itemId, $quantity, $menuItem['price'])) {
            // Recalculate total
            $this->recalculateOrderTotal($orderId);
            return ['success' => true, 'message' => 'Item added to order successfully'];
        }
        return ['success' => false, 'message' => 'Failed to add item to order'];
    }

    public function updateOrderItem($orderItemId, $quantity) {
        if ($quantity <= 0) {
            return $this->removeOrderItem($orderItemId);
        }

        if ($this->orderModel->updateOrderItem($orderItemId, $quantity)) {
            // Recalculate total
            $order = $this->getOrderByItemId($orderItemId);
            if ($order) {
                $this->recalculateOrderTotal($order['order_id']);
            }
            return ['success' => true, 'message' => 'Order item updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update order item'];
    }

    public function removeOrderItem($orderItemId) {
        $order = $this->getOrderByItemId($orderItemId);
        if ($this->orderModel->removeOrderItem($orderItemId)) {
            if ($order) {
                $this->recalculateOrderTotal($order['order_id']);
            }
            return ['success' => true, 'message' => 'Item removed from order successfully'];
        }
        return ['success' => false, 'message' => 'Failed to remove item from order'];
    }

    public function processPayment($orderId, $paymentData) {
        // Validate order exists and is not already paid
        $order = $this->orderModel->getById($orderId);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        if ($order['status'] === 'completed') {
            return ['success' => false, 'message' => 'Order is already completed'];
        }

        // Create payment
        $paymentData['order_id'] = $orderId;
        $paymentId = $this->paymentModel->create($paymentData);

        if ($paymentId) {
            // Mark order as completed
            $this->orderModel->updateStatus($orderId, 'completed');
            return ['success' => true, 'message' => 'Payment processed successfully'];
        }

        return ['success' => false, 'message' => 'Failed to process payment'];
    }

    public function getRecentOrders($limit = 10) {
        return $this->orderModel->getRecentOrders($limit);
    }

    public function getCustomerOrders($customerId) {
        return $this->orderModel->getAll(['customer_id' => $customerId]);
    }

    private function recalculateOrderTotal($orderId) {
        $items = $this->orderModel->getOrderItems($orderId);
        $total = 0;

        foreach ($items as $item) {
            $total += $item['unit_price'] * $item['quantity'];
        }

        $this->orderModel->updateTotal($orderId, $total);
    }

    public function getOrderItems($orderId) {
        return $this->orderModel->getOrderItems($orderId);
    }

    private function getOrderByItemId($orderItemId) {
        $query = "SELECT o.* FROM orders o
                 INNER JOIN order_items oi ON o.order_id = oi.order_id
                 WHERE oi.order_item_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $orderItemId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllOrders() {
        return $this->orderModel->getAll();
    }
}
?>
