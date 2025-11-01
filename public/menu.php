<?php
session_start();
require_once '../controllers/MenuController.php';
require_once '../helpers/functions.php';

$menuController = new MenuController();
$menuItems = $menuController->getAllMenuItems();
$categories = $menuController->getAllCategories();

$userRole = $_SESSION['role'] ?? 'customer';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Platia Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../views/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="text-center mb-4">Our Menu</h1>

                <!-- Category Filter -->
                <div class="mb-4">
                    <div class="btn-group flex-wrap" role="group">
                        <input type="radio" class="btn-check" name="category" id="all" autocomplete="off" checked>
                        <label class="btn btn-outline-primary" for="all">All Categories</label>
                        <?php foreach ($categories as $category): ?>
                            <input type="radio" class="btn-check" name="category" id="cat-<?php echo $category['category_id']; ?>" autocomplete="off">
                            <label class="btn btn-outline-primary" for="cat-<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Search -->
                <div class="mb-4">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search menu items...">
                </div>

                <div class="row" id="menuItems">
                    <?php foreach ($menuItems as $item): ?>
                        <?php if ($item['is_available'] == 0) continue; ?>
                        <div class="col-md-6 col-lg-4 mb-4 searchable-item" data-category="<?php echo $item['category_id']; ?>">
                            <div class="menu-item">
                                <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                                <p><?php echo htmlspecialchars($item['description']); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="price"><?php echo formatPrice($item['price']); ?></span>
                                    <?php if (isLoggedIn()): ?>
                                        <div class="d-flex align-items-center">
                                            <input type="number" class="form-control form-control-sm me-2" style="width: 70px;" min="1" value="1" id="quantity-<?php echo $item['item_id']; ?>">
                                            <button class="btn btn-primary btn-sm add-to-order" data-item-id="<?php echo $item['item_id']; ?>" data-name="<?php echo htmlspecialchars($item['item_name']); ?>" data-price="<?php echo $item['price']; ?>">
                                                <i class="fas fa-plus"></i> Add to Order
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($menuItems)): ?>
                    <div class="text-center">
                        <p class="text-muted">No menu items available at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Cart Modal -->
    <div class="modal fade" id="cartModal" tabindex="-1" aria-labelledby="cartModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cartModalLabel">Your Cart</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="cartItems">
                        <!-- Cart items will be loaded here -->
                    </div>
                    <div class="text-end mt-3">
                        <h5>Total: ₱<span id="cartTotal">0.00</span></h5>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Shopping</button>
                    <button type="button" class="btn btn-primary" id="checkoutBtn">Checkout</button>
                </div>
            </div>
        </div>
    </div>

    <?php include '../views/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../js/main.js"></script>
    <script>
        $(document).ready(function() {
            // Category filtering
            $('input[name="category"]').on('change', function() {
                var categoryId = $(this).attr('id').replace('cat-', '');
                if ($(this).attr('id') === 'all') {
                    $('.searchable-item').show();
                } else {
                    $('.searchable-item').hide();
                    $('.searchable-item[data-category="' + categoryId + '"]').show();
                }
            });

            // Add to order functionality is now handled in main.js
        });
    </script>
</body>
</html>
