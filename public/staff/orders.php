<?php
session_start();
$pageTitle = 'Staff Orders - Platia Restaurant';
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
require_once '../../controllers/ReservationController.php';
require_once '../../helpers/functions.php';

requireLogin();
requireRole('staff');

$orderController = new OrderController();
$reservationController = new ReservationController();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_order_status'])) {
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
    } elseif (isset($_POST['update_reservation_status'])) {
        $reservationId = (int)$_POST['reservation_id'];
        $status = sanitizeInput($_POST['status']);

        $result = $reservationController->updateReservationStatus($reservationId, $status);
        if ($result['success']) {
            $message = $result['message'];
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    }
}

// Get all orders
$orders = $orderController->getAllOrders();

// Get all reservations
$reservations = $reservationController->getAllReservations();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1><i class="fas fa-utensils"></i> Staff Dashboard - Orders & Reservations</h1>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Cart Activity Notification -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info" id="cartNotification" style="display: none;">
                <i class="fas fa-bell"></i> <strong>New Cart Activity!</strong> A customer has added items to their cart. Please check for new orders.
                <button type="button" class="btn-close" onclick="dismissNotification()"></button>
            </div>
        </div>
    </div>

    <!-- Orders Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-shopping-cart"></i> Orders</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Order Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><?php echo $order['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></td>
                                        <td>
                                            <?php
                                            if (!empty($order['order_items'])) {
                                                $items = json_decode('[' . $order['order_items'] . ']', true);
                                                if ($items) {
                                                    foreach ($items as $item) {
                                                        echo htmlspecialchars($item['name']) . ' (x' . $item['quantity'] . ')<br>';
                                                    }
                                                }
                                            } else {
                                                echo 'No items';
                                            }
                                            ?>
                                        </td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $order['status'] === 'completed' ? 'success' :
                                                     ($order['status'] === 'preparing' ? 'warning' :
                                                     ($order['status'] === 'ready' ? 'info' : 'secondary'));
                                            ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="preparing" <?php echo $order['status'] === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                                    <option value="ready" <?php echo $order['status'] === 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                                <input type="hidden" name="update_order_status" value="1">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reservations Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-calendar-alt"></i> Reservations</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Reservation #</th>
                                    <th>Customer</th>
                                    <th>Date & Time</th>
                                    <th>Party Size</th>
                                    <th>Status</th>
                                    <th>Special Requests</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr>
                                        <td><?php echo $reservation['reservation_id']; ?></td>
                                        <td><?php echo htmlspecialchars($reservation['customer_name'] ?? 'Guest'); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($reservation['reservation_date'] . ' ' . $reservation['reservation_time'])); ?></td>
                                        <td><?php echo $reservation['party_size']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $reservation['status'] === 'confirmed' ? 'success' :
                                                     ($reservation['status'] === 'pending' ? 'warning' :
                                                     ($reservation['status'] === 'cancelled' ? 'danger' : 'secondary'));
                                            ?>">
                                                <?php echo ucfirst($reservation['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($reservation['special_requests'] ?? 'None'); ?></td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="reservation_id" value="<?php echo $reservation['reservation_id']; ?>">
                                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $reservation['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $reservation['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="cancelled" <?php echo $reservation['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <input type="hidden" name="update_reservation_status" value="1">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateOrderStatus(orderId, status) {
    if (confirm('Are you sure you want to update this order status to ' + status + '?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="order_id" value="${orderId}">
            <input type="hidden" name="status" value="${status}">
            <input type="hidden" name="update_order_status" value="1">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function updateReservationStatus(reservationId, status) {
    if (confirm('Are you sure you want to update this reservation status to ' + status + '?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="reservation_id" value="${reservationId}">
            <input type="hidden" name="status" value="${status}">
            <input type="hidden" name="update_reservation_status" value="1">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function dismissNotification() {
    document.getElementById('cartNotification').style.display = 'none';
    localStorage.setItem('cartNotificationDismissed', Date.now().toString());
}

// Check for cart notifications on page load
document.addEventListener('DOMContentLoaded', function() {
    // Check if there's a recent cart activity (you might want to implement server-side check)
    fetch('../../api/check_cart_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.has_new_activity && !localStorage.getItem('cartNotificationDismissed')) {
                document.getElementById('cartNotification').style.display = 'block';
            }
        })
        .catch(error => console.log('Notification check failed:', error));
});

// Auto-refresh every 30 seconds
setInterval(function() {
    location.reload();
}, 30000);
</script>

<?php require_once '../../views/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../../js/main.js"></script>
</body>
</html>
