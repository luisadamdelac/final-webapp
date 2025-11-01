<?php
session_start();
$pageTitle = 'Orders - Platia Restaurant';
require_once __DIR__ . '/../views/header.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/MenuController.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../helpers/functions.php';

$orderController = new OrderController();
$menuController = new MenuController();

$message = '';
$messageType = '';

$user = getCurrentUser();
$userRole = $user['role'];

// Handle order creation (staff only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_order'])) {
    if ($userRole !== 'staff') {
        $message = 'Only staff can create orders';
        $messageType = 'danger';
    } else {
        $data = [
            'customer_id' => (int)$_POST['customer_id'],
            'staff_id' => $user['user_id'],
            'table_id' => isset($_POST['table_id']) && $_POST['table_id'] ? (int)$_POST['table_id'] : null,
            'order_items' => $_POST['order_items'] ?? []
        ];

        $result = $orderController->createOrder($data);
        if ($result['success']) {
            $message = $result['message'];
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    }
}

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (in_array($userRole, ['staff', 'admin'])) {
        $orderId = (int)$_POST['order_id'];
        $status = sanitizeInput($_POST['status']);

        $result = $orderController->updateOrderStatus($orderId, $status);
        if ($result['success']) {
            $message = $result['message'];
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    }
}

// Get orders based on role
if ($userRole === 'customer') {
    $orders = $orderController->getCustomerOrders($user['user_id']);
} else {
    $filters = [];
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $filters['status'] = sanitizeInput($_GET['status']);
    }
    if (isset($_GET['date']) && $_GET['date'] !== '') {
        $filters['date'] = sanitizeInput($_GET['date']);
    }
    $orders = $orderController->getOrders($filters);
}

// Get menu items for order creation
$menuItems = $menuController->getAllMenuItems();

// Get customers for order creation (staff only)
$customers = [];
if ($userRole === 'staff') {
    $userController = new UserController();
    $customers = $userController->getUsersByRole('customer');
}

// Get tables for order creation
$tables = [];
if ($userRole === 'staff') {
    require_once __DIR__ . '/../models/RestaurantTable.php';
    $tableModel = new RestaurantTable();
    $tables = $tableModel->getAll();
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-shopping-cart"></i> Orders</h1>
            <?php if ($userRole === 'staff'): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newOrderModal">
                    <i class="fas fa-plus"></i> New Order
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($userRole !== 'customer'): ?>
<!-- Filters for staff/admin -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="preparing" <?php echo (isset($_GET['status']) && $_GET['status'] === 'preparing') ? 'selected' : ''; ?>>Preparing</option>
                            <option value="ready" <?php echo (isset($_GET['status']) && $_GET['status'] === 'ready') ? 'selected' : ''; ?>>Ready</option>
                            <option value="served" <?php echo (isset($_GET['status']) && $_GET['status'] === 'served') ? 'selected' : ''; ?>>Served</option>
                            <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" value="<?php echo $_GET['date'] ?? ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="orders.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Orders Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><?php echo $userRole === 'customer' ? 'My Orders' : 'All Orders'; ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($orders)): ?>
                    <p class="text-muted">No orders found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <?php if ($userRole !== 'customer'): ?>
                                        <th>Customer</th>
                                    <?php endif; ?>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <?php if (in_array($userRole, ['staff', 'admin'])): ?>
                                        <th>Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['order_id']; ?></td>
                                        <?php if ($userRole !== 'customer'): ?>
                                            <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                        <?php endif; ?>
                                        <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <?php
                                            $orderItems = $orderController->getOrderItems($order['order_id']);
                                            $itemCount = count($orderItems);
                                            echo $itemCount . ' item' . ($itemCount > 1 ? 's' : '');
                                            ?>
                                        </td>
                                        <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $order['status'] === 'served' ? 'success' :
                                                     ($order['status'] === 'preparing' ? 'warning' :
                                                     ($order['status'] === 'ready' ? 'info' :
                                                     ($order['status'] === 'pending' ? 'secondary' : 'danger')));
                                            ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <?php if (in_array($userRole, ['staff', 'admin'])): ?>
                                            <td>
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-warning me-1" onclick="updateStatus(<?php echo $order['order_id']; ?>, 'preparing')">
                                                        <i class="fas fa-clock"></i> Start
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="updateStatus(<?php echo $order['order_id']; ?>, 'cancelled')">
                                                        <i class="fas fa-times"></i> Cancel
                                                    </button>
                                                <?php elseif ($order['status'] === 'preparing'): ?>
                                                    <button class="btn btn-sm btn-info me-1" onclick="updateStatus(<?php echo $order['order_id']; ?>, 'ready')">
                                                        <i class="fas fa-check"></i> Ready
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="updateStatus(<?php echo $order['order_id']; ?>, 'cancelled')">
                                                        <i class="fas fa-times"></i> Cancel
                                                    </button>
                                                <?php elseif ($order['status'] === 'ready'): ?>
                                                    <button class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $order['order_id']; ?>, 'served')">
                                                        <i class="fas fa-utensils"></i> Served
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- New Order Modal (Staff Only) -->
<?php if ($userRole === 'staff'): ?>
<div class="modal fade" id="newOrderModal" tabindex="-1" aria-labelledby="newOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="newOrderModalLabel">Create New Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="orderForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer</label>
                                <select class="form-select" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo $customer['user_id']; ?>">
                                            <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="table_id" class="form-label">Table (Optional)</label>
                                <select class="form-select" id="table_id" name="table_id">
                                    <option value="">Select Table</option>
                                    <?php foreach ($tables as $table): ?>
                                        <option value="<?php echo $table['table_id']; ?>">
                                            Table <?php echo $table['table_number']; ?> (<?php echo $table['capacity']; ?> seats)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Order Items</label>
                        <div id="orderItems">
                            <div class="order-item mb-2">
                                <div class="row">
                                    <div class="col-md-6">
                                        <select class="form-select menu-item" name="order_items[0][item_id]" required>
                                            <option value="">Select Menu Item</option>
                                            <?php foreach ($menuItems as $item): ?>
                                                <option value="<?php echo $item['item_id']; ?>" data-price="<?php echo $item['price']; ?>">
                                                    <?php echo htmlspecialchars($item['item_name']); ?> - ₱<?php echo number_format($item['price'], 2); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="number" class="form-control quantity" name="order_items[0][quantity]" placeholder="Qty" min="1" value="1" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="text" class="form-control item-total" readonly placeholder="Total">
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="btn btn-danger btn-sm remove-item" style="display: none;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" id="addItem">
                            <i class="fas fa-plus"></i> Add Item
                        </button>
                    </div>

                    <div class="mb-3">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Total: ₱<span id="orderTotal">0.00</span></strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_order" class="btn btn-primary">Create Order</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
let itemIndex = 1;

function updateStatus(orderId, status) {
    if (confirm('Are you sure you want to ' + status + ' this order?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="order_id" value="${orderId}">
            <input type="hidden" name="status" value="${status}">
            <input type="hidden" name="update_status" value="1">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Order form functionality
<?php if ($userRole === 'staff'): ?>
document.getElementById('addItem').addEventListener('click', function() {
    const orderItems = document.getElementById('orderItems');
    const newItem = document.createElement('div');
    newItem.className = 'order-item mb-2';
    newItem.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <select class="form-select menu-item" name="order_items[${itemIndex}][item_id]" required>
                    <option value="">Select Menu Item</option>
                    <?php foreach ($menuItems as $item): ?>
                        <option value="<?php echo $item['item_id']; ?>" data-price="<?php echo $item['price']; ?>">
                            <?php echo htmlspecialchars($item['item_name']); ?> - ₱<?php echo number_format($item['price'], 2); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" class="form-control quantity" name="order_items[${itemIndex}][quantity]" placeholder="Qty" min="1" value="1" required>
            </div>
            <div class="col-md-2">
                <input type="text" class="form-control item-total" readonly placeholder="Total">
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-danger btn-sm remove-item">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `;
    orderItems.appendChild(newItem);
    itemIndex++;
    updateTotals();
});

document.addEventListener('change', function(e) {
    if (e.target.classList.contains('menu-item') || e.target.classList.contains('quantity')) {
        updateTotals();
    }
});

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-item') || e.target.closest('.remove-item')) {
        e.target.closest('.order-item').remove();
        updateTotals();
    }
});

function updateTotals() {
    const orderItems = document.querySelectorAll('.order-item');
    let total = 0;

    orderItems.forEach(item => {
        const select = item.querySelector('.menu-item');
        const quantity = item.querySelector('.quantity');
        const itemTotal = item.querySelector('.item-total');

        if (select.value && quantity.value) {
            const price = parseFloat(select.selectedOptions[0].getAttribute('data-price'));
            const qty = parseInt(quantity.value);
            const itemTotalPrice = price * qty;
            itemTotal.value = '₱' + itemTotalPrice.toFixed(2);
            total += itemTotalPrice;
        }
    });

    document.getElementById('orderTotal').textContent = total.toFixed(2);
}

// Initialize totals on page load
updateTotals();
<?php endif; ?>

// Auto-refresh for staff/admin
<?php if (in_array($userRole, ['staff', 'admin'])): ?>
setInterval(function() {
    location.reload();
}, 30000); // Refresh every 30 seconds
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../views/footer.php'; ?>
