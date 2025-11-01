<?php
session_start();
$pageTitle = 'Table Management - Platia Restaurant';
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
    require_once '../../models/RestaurantTable.php';
    require_once '../../helpers/functions.php';

    // Check if user is admin
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'admin') {
        header('Location: ../login.php');
        exit;
    }

    $tableModel = new RestaurantTable();
    $message = '';
    $messageType = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['create_table'])) {
            $result = $tableModel->create([
                'table_number' => (int)$_POST['table_number'],
                'capacity' => (int)$_POST['capacity'],
                'is_available' => isset($_POST['is_available']) ? 1 : 0
            ]);
            if ($result) {
                $message = 'Table created successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to create table.';
                $messageType = 'danger';
            }
        } elseif (isset($_POST['update_table'])) {
            $result = $tableModel->update((int)$_POST['table_id'], [
                'table_number' => (int)$_POST['table_number'],
                'capacity' => (int)$_POST['capacity'],
                'is_available' => isset($_POST['is_available']) ? 1 : 0
            ]);
            if ($result) {
                $message = 'Table updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to update table.';
                $messageType = 'danger';
            }
        } elseif (isset($_POST['delete_table'])) {
            $result = $tableModel->delete((int)$_POST['table_id']);
            if ($result) {
                $message = 'Table deleted successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to delete table.';
                $messageType = 'danger';
            }
        } elseif (isset($_POST['toggle_availability'])) {
            $result = $tableModel->toggleAvailability((int)$_POST['table_id']);
            if ($result) {
                $message = 'Table availability updated successfully!';
                $messageType = 'success';
            } else {
                $message = 'Failed to update table availability.';
                $messageType = 'danger';
            }
        }
    }

    // Get all tables
    $tables = $tableModel->getAll();

    // Get table statistics
    $tableStats = $tableModel->getTableStats();
    ?>

    <div class="container-fluid">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-chair"></i> Table Management</h1>
                    <p class="text-muted mb-0">Manage restaurant tables and seating capacity</p>
                </div>
                <div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTableModal">
                        <i class="fas fa-plus"></i> Add New Table
                    </button>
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
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h3 class="text-primary"><?php echo $tableStats['total_tables'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Total Tables</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h3 class="text-success"><?php echo $tableStats['available_tables'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Available</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h3 class="text-warning"><?php echo $tableStats['occupied_tables'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Occupied</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <h3 class="text-info"><?php echo $tableStats['avg_capacity'] ? round($tableStats['avg_capacity'], 1) : 0; ?></h3>
                        <p class="text-muted mb-0">Avg Capacity</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tables Table -->
        <div class="card">
            <div class="card-header">
                <h5>Tables (<?php echo count($tables); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Table Number</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tables as $table): ?>
                                <tr>
                                    <td>
                                        <strong>Table <?php echo $table['table_number']; ?></strong>
                                    </td>
                                    <td>
                                        <i class="fas fa-users"></i> <?php echo $table['capacity']; ?> seats
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $table['is_available'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $table['is_available'] ? 'Available' : 'Unavailable'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary" onclick="editTable(<?php echo $table['table_id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="table_id" value="<?php echo $table['table_id']; ?>">
                                                <button type="submit" name="toggle_availability" class="btn btn-sm btn-outline-<?php echo $table['is_available'] ? 'warning' : 'success'; ?>"
                                                        onclick="return confirm('Are you sure you want to make this table <?php echo $table['is_available'] ? 'unavailable' : 'available'; ?>?')">
                                                    <i class="fas fa-<?php echo $table['is_available'] ? 'ban' : 'check'; ?>"></i>
                                                </button>
                                            </form>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteTable(<?php echo $table['table_id']; ?>, <?php echo $table['table_number']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

    <!-- New Table Modal -->
    <div class="modal fade" id="newTableModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="table_number" class="form-label">Table Number *</label>
                                <input type="number" class="form-control" id="table_number" name="table_number" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="capacity" class="form-label">Capacity (seats) *</label>
                                <input type="number" class="form-control" id="capacity" name="capacity" min="1" max="20" required>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_available" name="is_available" checked>
                                    <label class="form-check-label" for="is_available">
                                        Available for reservations
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_table" class="btn btn-primary">Create Table</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Table Modal -->
    <div class="modal fade" id="editTableModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="table_id" id="edit_table_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_table_number" class="form-label">Table Number *</label>
                                <input type="number" class="form-control" id="edit_table_number" name="table_number" min="1" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_capacity" class="form-label">Capacity (seats) *</label>
                                <input type="number" class="form-control" id="edit_capacity" name="capacity" min="1" max="20" required>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit_is_available" name="is_available">
                                    <label class="form-check-label" for="edit_is_available">
                                        Available for reservations
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_table" class="btn btn-primary">Update Table</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Table Modal -->
    <div class="modal fade" id="deleteTableModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong>Table <span id="delete_table_number"></span></strong>?</p>
                    <p class="text-danger">This action cannot be undone and may affect existing reservations.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="table_id" id="delete_table_id">
                        <button type="submit" name="delete_table" class="btn btn-danger">Delete Table</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once '../../views/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/main.js"></script>

    <script>
    function editTable(tableId) {
        // Fetch table data and populate edit modal
        fetch(`../../api/read.php?type=table&id=${tableId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const table = data.data;
                    document.getElementById('edit_table_id').value = table.table_id;
                    document.getElementById('edit_table_number').value = table.table_number;
                    document.getElementById('edit_capacity').value = table.capacity;
                    document.getElementById('edit_is_available').checked = table.is_available == 1;
                    new bootstrap.Modal(document.getElementById('editTableModal')).show();
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function deleteTable(tableId, tableNumber) {
        document.getElementById('delete_table_id').value = tableId;
        document.getElementById('delete_table_number').textContent = tableNumber;
        new bootstrap.Modal(document.getElementById('deleteTableModal')).show();
    }
    </script>
</body>
</html>
