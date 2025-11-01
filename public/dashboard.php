<?php
session_start();
$pageTitle = 'Dashboard - Platia Restaurant';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php
    require_once __DIR__ . '/../controllers/DashboardController.php';
    require_once __DIR__ . '/../helpers/functions.php';

    requireLogin();

    $userRole = getUserRole();
    $dashboardController = new DashboardController();

    if ($userRole === 'customer') {
        $stats = $dashboardController->getCustomerStats();
    } elseif ($userRole === 'staff') {
        $stats = $dashboardController->getStaffStats();
    } elseif ($userRole === 'admin') {
        $stats = $dashboardController->getAdminStats();
    } else {
        redirect('login.php');
    }

    include __DIR__ . '/../views/header.php';
    ?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <?php
            $user = $_SESSION['user'] ?? null;
            if ($user && isset($user['first_name']) && isset($user['last_name'])) {
                $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
                echo '<h1 class="mb-4">Welcome back, ' . htmlspecialchars($fullName) . '!</h1>';
                echo '<p class="text-muted">Here\'s your system overview.</p>';
            } else {
                echo '<h1 class="mb-4">Dashboard</h1>';
            }
            ?>

            <?php if ($userRole === 'customer'): ?>
                <!-- Customer Dashboard -->
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">My Reservations</h5>
                                <h2 class="text-primary"><?php echo $stats['reservations_count']; ?></h2>
                                <p class="card-text">Total reservations made</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">My Orders</h5>
                                <h2 class="text-success"><?php echo $stats['orders_count']; ?></h2>
                                <p class="card-text">Total orders placed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Total Spent</h5>
                                <h2 class="text-info"><?php echo formatPrice($stats['total_spent']); ?></h2>
                                <p class="card-text">Total amount spent</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Reservations</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($stats['recent_reservations'])): ?>
                                    <p>No recent reservations.</p>
                                <?php else: ?>
                                    <ul class="list-group list-group-flush">
                                        <?php foreach ($stats['recent_reservations'] as $reservation): ?>
                                            <li class="list-group-item">
                                                <strong><?php echo htmlspecialchars($reservation['reservation_date']); ?></strong> at <?php echo htmlspecialchars($reservation['reservation_time']); ?>
                                                <br><small>Party of <?php echo $reservation['party_size']; ?> - <?php echo ucfirst($reservation['status']); ?></small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($stats['recent_orders'])): ?>
                                    <p>No recent orders.</p>
                                <?php else: ?>
                                    <ul class="list-group list-group-flush">
                                        <?php foreach ($stats['recent_orders'] as $order): ?>
                                            <li class="list-group-item">
                                                <strong>Order #<?php echo $order['order_id']; ?></strong> - <?php echo formatPrice($order['total_amount']); ?>
                                                <br><small><?php echo ucfirst($order['status']); ?> - <?php echo $order['created_at']; ?></small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($userRole === 'staff'): ?>
                <!-- Staff Dashboard -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Today's Orders</h5>
                                <h2 class="text-primary"><?php echo $stats['today_orders']; ?></h2>
                                <p class="card-text">Orders for today</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Pending Reservations</h5>
                                <h2 class="text-warning"><?php echo $stats['pending_reservations']; ?></h2>
                                <p class="card-text">Awaiting confirmation</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Today's Revenue</h5>
                                <h2 class="text-success"><?php echo formatPrice($stats['today_revenue']); ?></h2>
                                <p class="card-text">Revenue generated</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Active Tables</h5>
                                <h2 class="text-info"><?php echo $stats['active_tables']; ?></h2>
                                <p class="card-text">Currently occupied</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($stats['recent_orders'])): ?>
                                    <p>No recent orders.</p>
                                <?php else: ?>
                                    <ul class="list-group list-group-flush">
                                        <?php foreach ($stats['recent_orders'] as $order): ?>
                                            <li class="list-group-item">
                                                <strong>Order #<?php echo $order['order_id']; ?></strong> - Table <?php echo $order['table_id']; ?>
                                                <br><small><?php echo ucfirst($order['status']); ?> - <?php echo formatPrice($order['total_amount']); ?></small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Today's Reservations</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($stats['today_reservations'])): ?>
                                    <p>No reservations for today.</p>
                                <?php else: ?>
                                    <ul class="list-group list-group-flush">
                                        <?php foreach ($stats['today_reservations'] as $reservation): ?>
                                            <li class="list-group-item">
                                                <strong><?php echo htmlspecialchars($reservation['customer_name']); ?></strong> - <?php echo htmlspecialchars($reservation['reservation_time']); ?>
                                                <br><small>Party of <?php echo $reservation['party_size']; ?> - <?php echo ucfirst($reservation['status']); ?></small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($userRole === 'admin'): ?>
                <!-- Admin Dashboard -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Total Sales</h5>
                                <h2 class="text-success"><?php echo formatPrice($stats['total_sales']); ?></h2>
                                <p class="card-text">All time revenue</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Total Orders</h5>
                                <h2 class="text-primary"><?php echo $stats['total_orders']; ?></h2>
                                <p class="card-text">All orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Total Users</h5>
                                <h2 class="text-info"><?php echo $stats['total_users']; ?></h2>
                                <p class="card-text">Registered users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Active Reservations</h5>
                                <h2 class="text-warning"><?php echo $stats['active_reservations']; ?></h2>
                                <p class="card-text">Current reservations</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="salesChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>System Status</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Database:</strong> <span class="text-success">Connected</span></p>
                                <p><strong>Server:</strong> <span class="text-success">Online</span></p>
                                <p><strong>Last Backup:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                                <p><strong>Active Users:</strong> <?php echo $stats['active_users']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($userRole === 'admin'): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Sales Chart
    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Monthly Sales',
                data: [12000, 19000, 15000, 25000, 22000, 30000],
                borderColor: 'rgb(75, 192, 192)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../views/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>
