<?php
session_start();
$pageTitle = 'System Settings - Platia Restaurant';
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
require_once '../../controllers/UserController.php';
require_once '../../controllers/MenuController.php';
require_once '../../models/SystemConfig.php';
require_once '../../helpers/functions.php';

// Check if user is admin
$user = getCurrentUser();
if (!$user || $user['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$userController = new UserController();
$menuController = new MenuController();
$systemConfig = new SystemConfig();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        // Update system settings
        $settings = [
            'restaurant_name' => sanitizeInput($_POST['restaurant_name']),
            'restaurant_address' => sanitizeInput($_POST['restaurant_address']),
            'restaurant_phone' => sanitizeInput($_POST['restaurant_phone']),
            'restaurant_email' => sanitizeInput($_POST['restaurant_email']),
            'opening_hours' => sanitizeInput($_POST['opening_hours']),
            'max_party_size' => (int)$_POST['max_party_size'],
            'reservation_advance_days' => (int)$_POST['reservation_advance_days']
        ];

        $result = $systemConfig->updateSettings($settings);
        if ($result) {
            $message = 'Settings updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Failed to update settings.';
            $messageType = 'danger';
        }
    } elseif (isset($_POST['create_user'])) {
        // Create new user
        $userData = [
            'first_name' => sanitizeInput($_POST['first_name']),
            'last_name' => sanitizeInput($_POST['last_name']),
            'email' => sanitizeInput($_POST['email']),
            'phone' => sanitizeInput($_POST['phone']),
            'role' => sanitizeInput($_POST['role']),
            'password' => $_POST['password']
        ];

        $result = $userController->createUser($userData);
        if ($result['success']) {
            $message = 'User created successfully!';
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    } elseif (isset($_POST['update_user_status'])) {
        // Update user status
        $userId = (int)$_POST['user_id'];
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $result = $userController->updateUserStatus($userId, $isActive);
        if ($result['success']) {
            $message = 'User status updated successfully!';
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    } elseif (isset($_POST['create_menu_category'])) {
        // Create menu category
        $categoryData = [
            'category_name' => sanitizeInput($_POST['category_name']),
            'description' => sanitizeInput($_POST['description']),
            'display_order' => (int)$_POST['display_order']
        ];

        $result = $menuController->createCategory($categoryData);
        if ($result['success']) {
            $message = 'Menu category created successfully!';
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    }
}

// Get current settings
$currentSettings = $systemConfig->getSettings();

// Get all users
$users = $userController->getAll();

// Get menu categories
$menuCategories = $menuController->getAllCategories();
?>

<div class="row">
    <div class="col-12">
        <h1><i class="fas fa-cog"></i> System Settings</h1>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- System Settings -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5>Restaurant Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="restaurant_name" class="form-label">Restaurant Name</label>
                            <input type="text" class="form-control" id="restaurant_name" name="restaurant_name"
                                   value="<?php echo htmlspecialchars($currentSettings['restaurant_name'] ?? 'Platia Restaurant'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="restaurant_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="restaurant_email" name="restaurant_email"
                                   value="<?php echo htmlspecialchars($currentSettings['restaurant_email'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="restaurant_phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="restaurant_phone" name="restaurant_phone"
                                   value="<?php echo htmlspecialchars($currentSettings['restaurant_phone'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="max_party_size" class="form-label">Max Party Size</label>
                            <input type="number" class="form-control" id="max_party_size" name="max_party_size"
                                   value="<?php echo $currentSettings['max_party_size'] ?? 20; ?>" min="1" max="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="reservation_advance_days" class="form-label">Reservation Advance Days</label>
                            <input type="number" class="form-control" id="reservation_advance_days" name="reservation_advance_days"
                                   value="<?php echo $currentSettings['reservation_advance_days'] ?? 30; ?>" min="1" max="365">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="opening_hours" class="form-label">Opening Hours</label>
                            <textarea class="form-control" id="opening_hours" name="opening_hours" rows="3"><?php echo htmlspecialchars($currentSettings['opening_hours'] ?? 'Mon-Sun: 6:00 AM - 12:00 AM'); ?></textarea>
                        </div>
                        <div class="col-12 mb-3">
                            <label for="restaurant_address" class="form-label">Address</label>
                            <textarea class="form-control" id="restaurant_address" name="restaurant_address" rows="2"><?php echo htmlspecialchars($currentSettings['restaurant_address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- User Management -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>User Management</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newUserModal">
                    <i class="fas fa-plus"></i> Add User
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php
                                            echo $user['role'] === 'admin' ? 'danger' :
                                                 ($user['role'] === 'staff' ? 'primary' : 'secondary');
                                        ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="is_active"
                                                       value="1" <?php echo $user['is_active'] ? 'checked' : ''; ?>
                                                       onchange="this.form.submit()">
                                                <input type="hidden" name="update_user_status" value="1">
                                            </div>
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

<!-- Menu Categories -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Menu Categories</h5>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newCategoryModal">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menuCategories as $category): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                    <td><?php echo htmlspecialchars($category['description']); ?></td>
                                    <td><?php echo $category['display_order']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $category['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($category['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- New User Modal -->
<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="customer">Customer</option>
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_user" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- New Category Modal -->
<div class="modal fade" id="newCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Menu Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="category_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="display_order" class="form-label">Display Order</label>
                        <input type="number" class="form-control" id="display_order" name="display_order" value="0" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_menu_category" class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../views/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../../js/main.js"></script>
</body>
</html>
