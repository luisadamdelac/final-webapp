<?php
session_start();
$pageTitle = 'Menu Management - Platia Restaurant';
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
    require_once '../../controllers/MenuController.php';
    require_once '../../helpers/functions.php';

    // Check if user is admin
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'admin') {
        header('Location: ../login.php');
        exit;
    }

    $menuController = new MenuController();
    $message = '';
    $messageType = '';

    // Check for URL parameters for success messages
    if (isset($_GET['msg']) && isset($_GET['type'])) {
        $message = urldecode($_GET['msg']);
        $messageType = $_GET['type'];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['create_category'])) {
            $result = $menuController->createCategory([
                'category_name' => sanitizeInput($_POST['category_name']),
                'description' => sanitizeInput($_POST['description']),
                'display_order' => (int)$_POST['display_order']
            ]);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
            if ($result['success']) {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode($message) . '&type=' . $messageType);
                exit;
            }
        } elseif (isset($_POST['update_category'])) {
            $result = $menuController->updateCategory((int)$_POST['category_id'], [
                'category_name' => sanitizeInput($_POST['category_name']),
                'description' => sanitizeInput($_POST['description']),
                'display_order' => (int)$_POST['display_order'],
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ]);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
            if ($result['success']) {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode($message) . '&type=' . $messageType);
                exit;
            }
        } elseif (isset($_POST['delete_category'])) {
            $result = $menuController->deleteCategory((int)$_POST['category_id']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
            if ($result['success']) {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode($message) . '&type=' . $messageType);
                exit;
            }
        } elseif (isset($_POST['create_item'])) {
            $result = $menuController->createItem([
                'category_id' => (int)$_POST['category_id'],
                'item_name' => sanitizeInput($_POST['item_name']),
                'description' => sanitizeInput($_POST['description']),
                'price' => (float)$_POST['price'],
                'is_available' => isset($_POST['is_available']) ? 1 : 0
            ]);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        } elseif (isset($_POST['update_item'])) {
            $result = $menuController->updateItem((int)$_POST['item_id'], [
                'category_id' => (int)$_POST['category_id'],
                'item_name' => sanitizeInput($_POST['item_name']),
                'description' => sanitizeInput($_POST['description']),
                'price' => (float)$_POST['price'],
                'is_available' => isset($_POST['is_available']) ? 1 : 0
            ]);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        } elseif (isset($_POST['delete_item'])) {
            $result = $menuController->deleteItem((int)$_POST['item_id']);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        }
    }

    // Get all categories and items
    $categories = $menuController->getAllCategories();
    $menuItems = $menuController->getAllItems();

    // Group items by category
    $itemsByCategory = [];
    foreach ($menuItems as $item) {
        $itemsByCategory[$item['category_id']][] = $item;
    }
    ?>

    <div class="container-fluid">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-utensils"></i> Menu Management</h1>
                    <p class="text-muted mb-0">Manage menu categories and items</p>
                </div>
                <div>
                    <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#newCategoryModal">
                        <i class="fas fa-folder-plus"></i> Add Category
                    </button>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newItemModal">
                        <i class="fas fa-plus"></i> Add Item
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

        <!-- Menu Categories -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Menu Categories</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($categories as $category): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="card-title"><?php echo htmlspecialchars($category['category_name']); ?></h6>
                                            <p class="card-text small text-muted"><?php echo htmlspecialchars($category['description'] ?? 'No description'); ?></p>
                                            <span class="badge bg-<?php echo $category['is_active'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                            <small class="text-muted ms-2">Order: <?php echo $category['display_order']; ?></small>
                                        </div>
                                        <div class="btn-group-vertical" role="group">
                                            <button class="btn btn-sm btn-outline-primary" onclick="editCategory(<?php echo $category['category_id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(<?php echo $category['category_id']; ?>, '<?php echo htmlspecialchars($category['category_name']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <?php echo isset($itemsByCategory[$category['category_id']]) ? count($itemsByCategory[$category['category_id']]) : 0; ?> items
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Menu Items by Category -->
        <?php foreach ($categories as $category): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><?php echo htmlspecialchars($category['category_name']); ?> Items</h5>
                    <button class="btn btn-sm btn-outline-primary" onclick="addItemToCategory(<?php echo $category['category_id']; ?>)">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
                <div class="card-body">
                    <?php if (isset($itemsByCategory[$category['category_id']]) && !empty($itemsByCategory[$category['category_id']])): ?>
                        <div class="row">
                            <?php foreach ($itemsByCategory[$category['category_id']] as $item): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="card-title"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                                    <p class="card-text small"><?php echo htmlspecialchars($item['description'] ?? 'No description'); ?></p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <strong class="text-primary">₱<?php echo number_format($item['price'], 2); ?></strong>
                                                        <span class="badge bg-<?php echo $item['is_available'] ? 'success' : 'secondary'; ?>">
                                                            <?php echo $item['is_available'] ? 'Available' : 'Unavailable'; ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="btn-group-vertical ms-2" role="group">
                                                    <button class="btn btn-sm btn-outline-primary" onclick="editItem(<?php echo $item['item_id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteItem(<?php echo $item['item_id']; ?>, '<?php echo htmlspecialchars($item['item_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-utensils fa-3x mb-3"></i>
                            <p>No items in this category yet.</p>
                            <button class="btn btn-outline-primary" onclick="addItemToCategory(<?php echo $category['category_id']; ?>)">
                                Add First Item
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- New Category Modal -->
    <div class="modal fade" id="newCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="category_name" class="form-label">Category Name *</label>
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
                        <button type="submit" name="create_category" class="btn btn-primary">Create Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="category_id" id="edit_category_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_category_name" class="form-label">Category Name *</label>
                            <input type="text" class="form-control" id="edit_category_name" name="category_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit_display_order" class="form-label">Display Order</label>
                            <input type="number" class="form-control" id="edit_display_order" name="display_order" min="0">
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" checked>
                                <label class="form-check-label" for="edit_is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_category" class="btn btn-primary">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Category Modal -->
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete category <strong id="delete_category_name"></strong>?</p>
                    <p class="text-danger">This will also delete all menu items in this category. This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="category_id" id="delete_category_id">
                        <button type="submit" name="delete_category" class="btn btn-danger">Delete Category</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- New Item Modal -->
    <div class="modal fade" id="newItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="item_category_id" class="form-label">Category *</label>
                                <select class="form-select" id="item_category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="item_name" class="form-label">Item Name *</label>
                                <input type="text" class="form-control" id="item_name" name="item_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">Price *</label>
                                <div class="input-group">
                                    <span class="input-group-text">₱</span>
                                    <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="item_is_available" name="is_available" checked>
                                    <label class="form-check-label" for="item_is_available">
                                        Available
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="item_description" class="form-label">Description</label>
                                <textarea class="form-control" id="item_description" name="description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_item" class="btn btn-primary">Create Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Item Modal -->
    <div class="modal fade" id="editItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="item_id" id="edit_item_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_item_category_id" class="form-label">Category *</label>
                                <select class="form-select" id="edit_item_category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_item_name" class="form-label">Item Name *</label>
                                <input type="text" class="form-control" id="edit_item_name" name="item_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_price" class="form-label">Price *</label>
                                <div class="input-group">
                                    <span class="input-group-text">₱</span>
                                    <input type="number" class="form-control" id="edit_price" name="price" step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="edit_item_is_available" name="is_available">
                                    <label class="form-check-label" for="edit_item_is_available">
                                        Available
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_item_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_item_description" name="description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_item" class="btn btn-primary">Update Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Item Modal -->
    <div class="modal fade" id="deleteItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete menu item <strong id="delete_item_name"></strong>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="item_id" id="delete_item_id">
                        <button type="submit" name="delete_item" class="btn btn-danger">Delete Item</button>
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
    function editCategory(categoryId) {
        fetch(`../../api/read.php?type=category&id=${categoryId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const category = data.data;
                    document.getElementById('edit_category_id').value = category.category_id;
                    document.getElementById('edit_category_name').value = category.category_name;
                    document.getElementById('edit_description').value = category.description || '';
                    document.getElementById('edit_display_order').value = category.display_order;
                    document.getElementById('edit_is_active').checked = category.is_active == 1;
                    new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function deleteCategory(categoryId, categoryName) {
        document.getElementById('delete_category_id').value = categoryId;
        document.getElementById('delete_category_name').textContent = categoryName;
        new bootstrap.Modal(document.getElementById('deleteCategoryModal')).show();
    }

    function addItemToCategory(categoryId) {
        document.getElementById('item_category_id').value = categoryId;
        new bootstrap.Modal(document.getElementById('newItemModal')).show();
    }

    function editItem(itemId) {
        fetch(`../../api/read.php?type=menu_item&id=${itemId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = data.data;
                    document.getElementById('edit_item_id').value = item.item_id;
                    document.getElementById('edit_item_category_id').value = item.category_id;
                    document.getElementById('edit_item_name').value = item.item_name;
                    document.getElementById('edit_price').value = item.price;
                    document.getElementById('edit_item_is_available').checked = item.is_available == 1;
                    document.getElementById('edit_item_description').value = item.description || '';
                    new bootstrap.Modal(document.getElementById('editItemModal')).show();
                }
            })
            .catch(error => console.error('Error:', error));
    }

    function deleteItem(itemId, itemName) {
        document.getElementById('delete_item_id').value = itemId;
        document.getElementById('delete_item_name').textContent = itemName;
        new bootstrap.Modal(document.getElementById('deleteItemModal')).show();
    }
    </script>
</body>
</html>
