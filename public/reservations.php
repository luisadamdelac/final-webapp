<?php
session_start();
$pageTitle = 'Reservations - Platia Restaurant';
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
    <link rel="stylesheet" href="../css/reservations.css">
</head>
<body>
    <?php include '../views/header.php'; ?>
<?php
require_once __DIR__ . '/../controllers/ReservationController.php';
require_once __DIR__ . '/../models/RestaurantTable.php';
require_once __DIR__ . '/../helpers/functions.php';

$reservationController = new ReservationController();
$tableModel = new RestaurantTable();

$message = '';
$messageType = '';

$user = getCurrentUser();
$userRole = $user ? $user['role'] : 'customer';

// Handle reservation creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_reservation'])) {
    if ($userRole !== 'customer') {
        $message = 'Only customers can make reservations';
        $messageType = 'danger';
    } else {
        $data = [
            'customer_id' => $user['user_id'],
            'reservation_date' => sanitizeInput($_POST['reservation_date']),
            'reservation_time' => sanitizeInput($_POST['reservation_time']),
            'party_size' => (int)$_POST['party_size'],
            'special_requests' => sanitizeInput($_POST['special_requests'] ?? '')
        ];

        $result = $reservationController->createReservation($data);
        if ($result['success']) {
            $message = $result['message'];
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    }
}

// Handle reservation status updates (staff/admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (in_array($userRole, ['staff', 'admin'])) {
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

// Get reservations based on role
if ($userRole === 'customer' && $user) {
    $reservations = $reservationController->getCustomerReservations($user['user_id']);
} else {
    $filters = [];
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $filters['status'] = sanitizeInput($_GET['status']);
    }
    if (isset($_GET['date']) && $_GET['date'] !== '') {
        $filters['date'] = sanitizeInput($_GET['date']);
    }
    $reservations = $reservationController->getReservations($filters);
}

// Get available tables for new reservation
$availableTables = [];
if ($userRole === 'customer') {
    $availableTables = $tableModel->getAll();
}
?>

<div class="reservations-page">
<div class="container-fluid py-4">
    <div class="page-header">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="fas fa-calendar-alt"></i> Reservations</h1>
                <?php if ($userRole === 'customer'): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newReservationModal">
                        <i class="fas fa-plus"></i> Make Reservation
                    </button>
                <?php endif; ?>
            </div>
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

    <?php if ($userRole !== 'customer'): ?>
    <!-- Filters for staff/admin -->
    <div class="filters-section">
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
                                <option value="confirmed" <?php echo (isset($_GET['status']) && $_GET['status'] === 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] === 'completed') ? 'selected' : ''; ?>>Completed</option>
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
    </div>
    <?php endif; ?>

    <!-- Reservations Table -->
    <div class="reservations-table">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><?php echo $userRole === 'customer' ? 'My Reservations' : 'All Reservations'; ?></h5>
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
                                        <?php if ($userRole !== 'customer'): ?>
                                            <th>Customer</th>
                                        <?php endif; ?>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Party Size</th>
                                        <th>Table</th>
                                        <th>Status</th>
                                        <?php if (in_array($userRole, ['staff', 'admin'])): ?>
                                            <th>Actions</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservations as $reservation): ?>
                                        <tr>
                                            <td>#<?php echo $reservation['reservation_id']; ?></td>
                                            <?php if ($userRole !== 'customer'): ?>
                                                <td><?php echo htmlspecialchars($reservation['first_name'] . ' ' . $reservation['last_name']); ?></td>
                                            <?php endif; ?>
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
                                            <?php if (in_array($userRole, ['staff', 'admin'])): ?>
                                                <td>
                                                    <?php if ($reservation['status'] === 'pending'): ?>
                                                        <button class="btn btn-sm btn-success me-1" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'confirmed')">
                                                            <i class="fas fa-check"></i> Confirm
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'cancelled')">
                                                            <i class="fas fa-times"></i> Cancel
                                                        </button>
                                                    <?php elseif ($reservation['status'] === 'confirmed'): ?>
                                                        <button class="btn btn-sm btn-info me-1" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'completed')">
                                                            <i class="fas fa-check-circle"></i> Complete
                                                        </button>
                                                        <button class="btn btn-sm btn-warning" onclick="updateStatus(<?php echo $reservation['reservation_id']; ?>, 'cancelled')">
                                                            <i class="fas fa-times"></i> Cancel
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
    </div>

<!-- New Reservation Modal (Customer Only) -->
<?php if ($userRole === 'customer'): ?>
<div class="modal fade" id="newReservationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Make a Reservation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="reservation_date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="reservation_date" name="reservation_date" required
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="reservation_time" class="form-label">Time</label>
                        <input type="time" class="form-control" id="reservation_time" name="reservation_time" required>
                    </div>
                    <div class="mb-3">
                        <label for="party_size" class="form-label">Party Size</label>
                        <select class="form-select" id="party_size" name="party_size" required>
                            <option value="">Select party size</option>
                            <?php for ($i = 1; $i <= 20; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> person<?php echo $i > 1 ? 's' : ''; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="special_requests" class="form-label">Special Requests</label>
                        <textarea class="form-control" id="special_requests" name="special_requests" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_reservation" class="btn btn-primary">Make Reservation</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../js/main.js"></script>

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

// Auto-refresh for staff/admin
<?php if (in_array($userRole, ['staff', 'admin'])): ?>
setInterval(function() {
    location.reload();
}, 30000); // Refresh every 30 seconds
<?php endif; ?>
</script>

</body>
</html>

<?php include '../views/footer.php'; ?>
