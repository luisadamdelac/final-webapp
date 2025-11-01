<?php
session_start();
$pageTitle = 'Staff Dashboard - Platia Restaurant';

// Check if user is logged in and is staff
require_once __DIR__ . '/../../helpers/functions.php';
if (!isLoggedIn() || !isStaff()) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/ReservationController.php';
require_once __DIR__ . '/../../controllers/MenuController.php';

$orderController = new OrderController();
$reservationController = new ReservationController();
$menuController = new MenuController();

// Get today's orders
$today = date('Y-m-d');
$todayOrders = $orderController->getOrders(['date' => $today]);
$todayRevenue = array_sum(array_column($todayOrders, 'total_amount'));
$pendingOrders = array_filter($todayOrders, function($order) {
    return $order['status'] === 'pending';
});

// Get today's reservations
$todayReservations = $reservationController->getReservations(['date' => $today]);
$pendingReservations = array_filter($todayReservations, function($res) {
    return $res['status'] === 'pending';
});

// Get recent orders for quick access
$recentOrders = $orderController->getRecentOrders(5);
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
    <?php include __DIR__ . '/../../views/header.php'; ?>

    <div class="container-fluid py-4">
        <!-- Dashboard Header -->
        <div class="row mb-4">
            <div class="col-12">
                <h1><i class="fas fa-tachometer-alt"></i> Staff Dashboard</h1>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-primary h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Today's Revenue</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">₱<?php echo number_format($todayRevenue, 2); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-success h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Today's Orders</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($todayOrders); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-warning h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Orders</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($pendingOrders); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clock fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-info h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Today's Reservations</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($todayReservations); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders and Pending Reservations -->
        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="m-0 font-weight-bold"><i class="fas fa-shopping-cart"></i> Recent Orders</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Time</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><?php echo $order['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></td>
                                        <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $order['status'] === 'completed' ? 'success' : 
                                                    ($order['status'] === 'preparing' ? 'warning' : 
                                                    ($order['status'] === 'cancelled' ? 'danger' : 'secondary')); 
                                            ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="orders.php?id=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <a href="orders.php" class="btn btn-primary">View All Orders</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Today's Reservations -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="m-0 font-weight-bold"><i class="fas fa-calendar-alt"></i> Today's Reservations</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($todayReservations)): ?>
                            <p class="text-muted">No reservations for today.</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($todayReservations as $reservation): ?>
                                    <div class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($reservation['customer_name'] ?? 'Guest'); ?></h6>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($reservation['reservation_time'])); ?></small>
                                        </div>
                                        <p class="mb-1">Party of <?php echo $reservation['party_size']; ?></p>
                                        <small class="text-muted">
                                            Status: 
                                            <span class="badge bg-<?php 
                                                echo $reservation['status'] === 'confirmed' ? 'success' : 
                                                    ($reservation['status'] === 'cancelled' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($reservation['status']); ?>
                                            </span>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="text-end mt-3">
                            <a href="reservations.php" class="btn btn-primary">Manage Reservations</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="m-0 font-weight-bold"><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="orders.php" class="btn btn-primary w-100">
                                    <i class="fas fa-list"></i> View All Orders
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="reservations.php" class="btn btn-success w-100">
                                    <i class="fas fa-calendar-check"></i> Manage Reservations
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../menu.php" class="btn btn-info w-100">
                                    <i class="fas fa-utensils"></i> View Menu
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="profile.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-user-cog"></i> Update Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../../views/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/main.js"></script>

    <script>
    $(document).ready(function() {
        // Check for new orders every 30 seconds
        setInterval(function() {
            $.get('check_new_orders.php', function(data) {
                if (data.hasNewOrders) {
                    // Show notification
                    if (!$('#newOrderAlert').length) {
                        const alert = `
                            <div id="newOrderAlert" class="alert alert-info alert-dismissible fade show" role="alert">
                                <strong>New Orders!</strong> You have new orders to process.
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>`;
                        $('.container-fluid').prepend(alert);
                    }
                }
            });
        }, 30000);

        // Auto-refresh dashboard every 2 minutes
        setTimeout(function() {
            location.reload();
        }, 120000);
    });
    </script>
</body>
</html>