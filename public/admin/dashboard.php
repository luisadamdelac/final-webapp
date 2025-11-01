<?php
session_start();
$pageTitle = 'Admin Dashboard - Platia Restaurant';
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
    require_once __DIR__ . '/../../views/header.php';
    require_once __DIR__ . '/../../controllers/DashboardController.php';
    require_once __DIR__ . '/../../helpers/functions.php';

$user = getCurrentUser();
if (!$user || $user['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$dashboardController = new DashboardController();
$dashboardData = $dashboardController->getAdminDashboardData();
$salesChartData = $dashboardController->getSalesChartData();
$reservationChartData = $dashboardController->getReservationChartData();
$systemStats = $dashboardController->getSystemStats();
?>

<div class="admin-dashboard">
<div class="container-fluid">
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
                <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>! Here's your system overview.</p>
            </div>
            <div class="text-end">
                <small class="text-muted">Last updated: <?php echo date('M d, Y H:i'); ?></small>
            </div>
        </div>
    </div>

    <!-- Today's Stats -->
    <div class="stats-grid">
        <div class="dashboard-card">
            <div class="card-icon primary">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h3>Today's Orders</h3>
            <div class="stat-number"><?php echo $dashboardData['today']['orders_count']; ?></div>
            <small class="text-muted">Orders placed today</small>
        </div>
        <div class="dashboard-card">
            <div class="card-icon success">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <h3>Today's Revenue</h3>
            <div class="stat-number">$<?php echo number_format($dashboardData['today']['revenue'], 2); ?></div>
            <small class="text-muted">Revenue generated today</small>
        </div>
        <div class="dashboard-card">
            <div class="card-icon warning">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3>Today's Reservations</h3>
            <div class="stat-number"><?php echo $dashboardData['today']['reservations_count']; ?></div>
            <small class="text-muted">Reservations confirmed</small>
        </div>
        <div class="dashboard-card">
            <div class="card-icon danger">
                <i class="fas fa-users"></i>
            </div>
            <h3>Active Tables</h3>
            <div class="stat-number"><?php echo $systemStats['tables']['occupied'] ?? 0; ?></div>
            <small class="text-muted">Tables currently in use</small>
        </div>
    </div>

    <!-- Monthly Stats -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-icon success">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Monthly Revenue</h3>
                <div class="stat-number">$<?php echo number_format($dashboardData['monthly']['revenue'], 2); ?></div>
                <small class="text-muted">Revenue this month</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="dashboard-card">
                <div class="card-icon primary">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3>Monthly Transactions</h3>
                <div class="stat-number"><?php echo $dashboardData['monthly']['transactions']; ?></div>
                <small class="text-muted">Payments processed</small>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="chart-container">
                <h4><i class="fas fa-chart-line"></i> Sales Overview (Last 30 Days)</h4>
                <canvas id="salesChart"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chart-container">
                <h4><i class="fas fa-calendar-alt"></i> Reservations Overview (Last 30 Days)</h4>
                <canvas id="reservationsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-md-4">
            <div class="data-table-container">
                <div class="card-header">
                    <h5><i class="fas fa-shopping-bag"></i> Recent Orders</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($dashboardData['recent_orders'])): ?>
                        <p class="text-muted">No recent orders</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($dashboardData['recent_orders'] as $order): ?>
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong class="text-primary">#<?php echo $order['order_id']; ?></strong>
                                            <br><small><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></small>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold text-success">$<?php echo number_format($order['total_amount'], 2); ?></div>
                                            <small class="text-muted"><?php echo date('M d, H:i', strtotime($order['order_date'])); ?></small>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="data-table-container">
                <div class="card-header">
                    <h5><i class="fas fa-credit-card"></i> Recent Payments</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($dashboardData['recent_payments'])): ?>
                        <p class="text-muted">No recent payments</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($dashboardData['recent_payments'] as $payment): ?>
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong class="text-success">$<?php echo number_format($payment['amount'], 2); ?></strong>
                                            <br><small><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></small>
                                        </div>
                                        <div class="text-end">
                                            <div class="badge bg-primary"><?php echo ucfirst($payment['payment_method']); ?></div>
                                            <br><small class="text-muted"><?php echo date('M d, H:i', strtotime($payment['payment_date'])); ?></small>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="data-table-container">
                <div class="card-header">
                    <h5><i class="fas fa-calendar-alt"></i> Upcoming Reservations</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($dashboardData['upcoming_reservations'])): ?>
                        <p class="text-muted">No upcoming reservations</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($dashboardData['upcoming_reservations'] as $reservation): ?>
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?php echo htmlspecialchars($reservation['first_name'] . ' ' . $reservation['last_name']); ?></strong>
                                            <br><small class="text-muted">Party of <?php echo $reservation['party_size']; ?></small>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold"><?php echo date('M d', strtotime($reservation['reservation_date'])); ?></div>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($reservation['reservation_time'])); ?></small>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- System Stats -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="data-table-container">
                <div class="card-header">
                    <h5><i class="fas fa-chart-bar"></i> System Statistics Overview</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-users"></i> Users</h6>
                            <div class="stats-list">
                                <div class="stat-item">
                                    <span class="stat-label">Total Users:</span>
                                    <span class="stat-value"><?php echo $systemStats['users']['total']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Customers:</span>
                                    <span class="stat-value text-success"><?php echo $systemStats['users']['customers']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Staff:</span>
                                    <span class="stat-value text-warning"><?php echo $systemStats['users']['staff']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Admins:</span>
                                    <span class="stat-value text-danger"><?php echo $systemStats['users']['admins']; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-shopping-cart"></i> Orders</h6>
                            <div class="stats-list">
                                <div class="stat-item">
                                    <span class="stat-label">Total Orders:</span>
                                    <span class="stat-value"><?php echo $systemStats['orders']['total']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Completed:</span>
                                    <span class="stat-value text-success"><?php echo $systemStats['orders']['completed']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Pending:</span>
                                    <span class="stat-value text-warning"><?php echo $systemStats['orders']['pending']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Cancelled:</span>
                                    <span class="stat-value text-danger"><?php echo $systemStats['orders']['cancelled']; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-primary mb-3"><i class="fas fa-calendar-check"></i> Reservations</h6>
                            <div class="stats-list">
                                <div class="stat-item">
                                    <span class="stat-label">Total Reservations:</span>
                                    <span class="stat-value"><?php echo $systemStats['reservations']['total']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Confirmed:</span>
                                    <span class="stat-value text-success"><?php echo $systemStats['reservations']['confirmed']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Pending:</span>
                                    <span class="stat-value text-warning"><?php echo $systemStats['reservations']['pending']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Completed:</span>
                                    <span class="stat-value text-info"><?php echo $systemStats['reservations']['completed']; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sales Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($salesChartData['labels']); ?>,
            datasets: [{
                label: 'Sales ($)',
                data: <?php echo json_encode($salesChartData['data']); ?>,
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

    // Reservations Chart
    const reservationsCtx = document.getElementById('reservationsChart').getContext('2d');
    new Chart(reservationsCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($reservationChartData['labels']); ?>,
            datasets: [{
                label: 'Reservations',
                data: <?php echo json_encode($reservationChartData['data']); ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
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
});
</script>

<?php require_once __DIR__ . '/../../views/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../../js/main.js"></script>
</body>
</html>
