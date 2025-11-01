<?php
session_start();
$pageTitle = 'Staff Reservations - Platia Restaurant';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../helpers/functions.php';

$authController = new AuthController();
$authController->requireRole('staff');

$user = getCurrentUser();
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
    <link rel="stylesheet" href="../../css/reservations.css">
</head>
<body>
    <?php include __DIR__ . '/../../views/header.php'; ?>

    <?php
    require_once __DIR__ . '/../../controllers/ReservationController.php';
    require_once __DIR__ . '/../../models/RestaurantTable.php';

    $reservationController = new ReservationController();
    $tableModel = new RestaurantTable();

    $message = '';
    $messageType = '';

    // Handle reservation status updates
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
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

    // Handle reservation deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_reservation'])) {
        $reservationId = (int)$_POST['reservation_id'];

        $result = $reservationController->deleteReservation($reservationId);
        if ($result['success']) {
            $message = $result['message'];
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    }

    // Get reservations with filters
    $filters = [];
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $filters['status'] = sanitizeInput($_GET['status']);
    }
    if (isset($_GET['date']) && $_GET['date'] !== '') {
        $filters['date'] = sanitizeInput($_GET['date']);
    }
    if (isset($_GET['customer']) && $_GET['customer'] !== '') {
        $filters['customer'] = sanitizeInput($_GET['customer']);
    }

    $reservations = $reservationController->getReservations($filters);
    ?>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-calendar-alt"></i> Reservations</h1>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo (isset($_GET['status']) && $_GET['status'] === 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] === 'completed') ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="date" class="form-label">Date</label>
                                <input type="date" class="form-control" id="date" name="date" value="<?php echo $_GET['date'] ?? ''; ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="customer" class="form-label">Customer Name</label>
                                <input type="text" class="form-control" id="customer" name="customer" value="<?php echo $_GET['customer'] ?? ''; ?>" placeholder="Search by name">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="reservations.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reservations Table -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Reservations (<?php echo count($reservations); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reservations)): ?>
                            <p class="text-muted">No reservations found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Customer</th>
                                            <th>Contact</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Party Size</th>
                                            <th>Table</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservations as $reservation): ?>
                                            <tr>
                                                <td>#<?php echo $reservation['reservation_id']; ?></td>
                                                <td><?php echo htmlspecialchars($reservation['first_name'] . ' ' . $reservation['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['email']); ?><br><small><?php echo htmlspecialchars($reservation['phone']); ?></small></td>
                                                <td><?php echo date('M d, Y', strtotime($reservation['reservation_date'])); ?></td>
                                                <td><?php echo date('H:i', strtotime($reservation['reservation_time'])); ?></td>
                                                <td><?php echo $reservation['party_size']; ?></td>
                                                <td><?php echo $reservation['table_number'] ? 'Table ' . $reservation['table_number'] : 'Not assigned'; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        echo $reservation['status'] === 'confirmed' ? 'success' :
                                                             ($reservation['status'] === 'pending' ? 'warning' :
                                                             ($reservation['status'] === 'completed' ? 'info' : 'secondary'));
                                                    ?>">
                                                        <?php echo ucfirst($reservation['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, H:i', strtotime($reservation['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <?php if ($reservation['status'] === 'pending'): ?>
                                                            <button class="btn btn-sm btn-success me-1" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'confirmed')">
                                                                <i class="fas fa-check"></i> Confirm
                                                            </button>
                                                            <button class="btn btn-sm btn-danger me-1" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'cancelled')">
                                                                <i class="fas fa-times"></i> Cancel
                                                            </button>
                                                        <?php elseif ($reservation['status'] === 'confirmed'): ?>
                                                            <button class="btn btn-sm btn-info me-1" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'completed')">
                                                                <i class="fas fa-check-circle"></i> Complete
                                                            </button>
                                                            <button class="btn btn-sm btn-warning me-1" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'cancelled')">
                                                                <i class="fas fa-times"></i> Cancel
                                                            </button>
                                                        <?php endif; ?>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteReservation(<?php echo $reservation['reservation_id']; ?>)">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </div>
                                                </td>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/main.js"></script>

    <script>
    function updateStatus(reservationId, status) {
        if (confirm('Are you sure you want to ' + status + ' this reservation?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="reservation_id" value="${reservationId}">
                <input type="hidden" name="status" value="${status}">
                <input type="hidden" name="update_status" value="1">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function deleteReservation(reservationId) {
        if (confirm('Are you sure you want to permanently delete this reservation? This action cannot be undone.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="reservation_id" value="${reservationId}">
                <input type="hidden" name="delete_reservation" value="1">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Auto-refresh every 30 seconds
    setInterval(function() {
        location.reload();
    }, 30000);
    </script>

    <?php include __DIR__ . '/../../views/footer.php'; ?>
</body>
</html>
