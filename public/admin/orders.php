<?php
session_start();
$pageTitle = 'Order Management - Platia Restaurant';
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
    require_once '../../controllers/OrderController.php';
    require_once '../../helpers/functions.php';

    // Check if user is admin or staff
    $user = getCurrentUser();
    if (!$user || !in_array($user['role'], ['admin', 'staff'])) {
        header('Location: ../login.php');
        exit;
    }

    $orderController = new OrderController();
    $message = '';
    $messageType = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['update_status'])) {
            $result = $orderController->updateOrderStatus((int)$_POST['order_id'], sanitizeInput($_POST['status']));
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        } elseif (isset($_POST['add_item'])) {
            $result = $orderController->addOrderItem((int)$_POST['order_id'], (int)$_POST['item_id'], (int)$_POST['quantity']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        } elseif (isset($_POST['remove_item'])) {
            $result = $orderController->removeOrderItem((int)$_POST['order_item_id']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        }
    }

    // Get orders with filters
    $statusFilter = $_GET['status'] ?? '';
    $dateFilter = $_GET['date'] ?? '';
    $typeFilter = $_GET['type'] ?? '';

    $filters = [];
    if ($statusFilter) $filters['status'] = $statusFilter;
    if ($dateFilter) $filters['date'] = $dateFilter;
    if ($typeFilter) $filters['order_type'] = $typeFilter;

    $orders = $orderController->getOrders($filters);

    // Get order statistics
    $totalOrders = count($orders);
    $pendingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'pending'));
    $preparingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'preparing'));
    $completedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'completed'));
    $cancelledOrders = count(array_filter($orders, fn($o) => $o['status'] === 'cancelled'));

    $totalRevenue = array_sum(array_column(array_filter($orders, fn($o) => $o['status'] === 'completed'), 'total_amount'));
    ?>

    <div class="container-fluid">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-shopping-cart"></i> Order Management</h1>
                    <p class="text-muted mb-0">Manage restaurant orders and their status</p>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-primary"><?php echo $totalOrders; ?></h4>
                        <p class="text-muted mb-0">Total Orders</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-warning"><?php echo $pendingOrders; ?></h4>
                        <p class="text-muted mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-info"><?php echo $preparingOrders; ?></h4>
                        <p class="text-muted mb-0">Preparing</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-success"><?php echo $completedOrders; ?></h4>
                        <p class="text-muted mb-0">Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-danger"><?php echo $cancelledOrders; ?></h4>
                        <p class="text-muted mb-0">Cancelled</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card">
                    <div class="card-body text-center">
                        <h4 class="text-success">₱<?php echo number_format($totalRevenue, 2); ?></h4>
                        <p class="text-muted mb-0">Total Revenue</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="preparing" <?php echo $statusFilter === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                            <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="type" class="form-label">Order Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">All Types</option>
                            <option value="dine-in" <?php echo $typeFilter === 'dine-in' ? 'selected' : ''; ?>>Dine-in</option>
                            <option value="takeout" <?php echo $typeFilter === 'takeout' ? 'selected' : ''; ?>>Takeout</option>
                            <option value="delivery" <?php echo $typeFilter === 'delivery' ? 'selected' : ''; ?>>Delivery</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" value="<?php echo $dateFilter; ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-outline-primary me-2">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="orders.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card">
            <div class="card-header">
                <h5>Orders (<?php echo count($orders); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($order['customer_first_name'] . ' ' . $order['customer_last_name']); ?>
                                        <?php if ($order['table_id']): ?>
                                            <br><small class="text-muted">Table <?php echo $order['table_number']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo ucfirst($order['order_type'] ?? 'dine-in'); ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $orderItems = $orderController->getOrderItems($order['order_id']);
                                        echo count($orderItems) . ' item' . (count($orderItems) !== 1 ? 's' : '');
                                        ?>
                                    </td>
                                    <td>
                                        <strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php
                                            echo $order['status'] === 'completed' ? 'success' :
                                                 ($order['status'] === 'preparing' ? 'info' :
                                                 ($order['status'] === 'pending' ? 'warning' : 'danger'));
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo date('M d, H:i', strtotime($order['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewOrder(<?php echo $order['order_id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($order['status'] !== 'completed' && $order['status'] !== 'cancelled'): ?>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <?php if ($order['status'] === 'pending'): ?>
                                                    <li><a class="dropdown-item" href="#" onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, 'preparing')">Mark as Preparing</a></li>
                                                    <?php elseif ($order['status'] === 'preparing'): ?>
                                                    <li><a class="dropdown-item" href="#" onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, 'completed')">Mark as Completed</a></li>
                                                    <?php endif; ?>
                                                    <li><a class="dropdown-item text-danger" href="#" onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, 'cancelled')">Cancel Order</a></li>
                                                </ul>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailsContent">
                    <!-- Order details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="order_id" id="status_order_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="status" class="form-label">New Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="preparing">Preparing</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php require_once '../../views/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/main.js"></script>

    <script>
    function viewOrder(orderId) {
        fetch(`../../api/read.php?type=order&id=${orderId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const order = data.data;
                    let content = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Order Information</h6>
                                <p><strong>Order #:</strong> #${String(order.order_id).padStart(4, '0')}</p>
                                <p><strong>Customer:</strong> ${order.customer_first_name} ${order.customer_last_name}</p>
                                <p><strong>Type:</strong> ${order.order_type || 'Dine-in'}</p>
                                <p><strong>Status:</strong> <span class="badge bg-${getStatusColor(order.status)}">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span></p>
                                <p><strong>Time:</strong> ${new Date(order.created_at).toLocaleString()}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Order Items</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Qty</th>
                                                <th>Price</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>`;

                    order.items.forEach(item => {
                        content += `
                            <tr>
                                <td>${item.item_name}</td>
                                <td>${item.quantity}</td>
                                <td>₱${parseFloat(item.unit_price).toFixed(2)}</td>
                                <td>₱${(item.quantity * item.unit_price).toFixed(2)}</td>
                            </tr>`;
                    });

                    content += `
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="3">Total</th>
                                                <th>₱${parseFloat(order.total_amount).toFixed(2)}</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>`;

                    if (order.notes) {
                        content += `<div class="mt-3"><strong>Notes:</strong> ${order.notes}</div>`;
                    }

                    document.getElementById('orderDetailsContent').innerHTML = content;
                    new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function updateOrderStatus(orderId, status) {
        document.getElementById('status_order_id').value = orderId;
        document.getElementById('status').value = status;
        new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
    }

    function getStatusColor(status) {
        const colors = {
            'pending': 'warning',
            'preparing': 'info',
            'completed': 'success',
            'cancelled': 'danger'
        };
        return colors[status] || 'secondary';
    }
    </script>
</body>
</html>
