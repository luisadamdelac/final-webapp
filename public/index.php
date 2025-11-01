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
    <title>Platia Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../views/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="hero-section text-center mb-5">
                    <h1 class="display-4">Welcome to Platia Restaurant</h1>
                    <p class="lead">Experience exceptional dining with our carefully crafted menu</p>
                    <a href="#" class="btn btn-primary btn-lg me-2" id="makeReservationBtn">Make Reservation</a>
                    <a href="#" class="btn btn-outline-primary btn-lg me-2" id="viewFullMenuBtn">View Full Menu</a>
                    <?php if (!isLoggedIn()): ?>
                        <a href="#" class="btn btn-success btn-lg me-2" id="loginBtn">Login</a>
                        <a href="#" class="btn btn-outline-success btn-lg" id="registerBtn">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <h2 class="text-center mb-4">Featured Menu Items</h2>
                <div class="row">
                    <?php
                    $count = 0;
                    foreach ($menuItems as $item):
                        if ($count >= 6) break; // Show only first 6 items
                        if ($item['is_available'] == 0) continue;
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($item['item_name']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($item['description'], 0, 100)); ?>...</p>
                                    <p class="card-text"><strong><?php echo formatPrice($item['price']); ?></strong></p>
                                </div>
                            </div>
                        </div>
                    <?php
                        $count++;
                    endforeach;
                    ?>
                </div>
                <div class="text-center">
                    <a href="menu.php" class="btn btn-primary">View All Menu Items</a>
                </div>
            </div>
        </div>
    </div>

    <?php include '../views/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Set login status for JavaScript
        window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
    </script>
    <script src="../js/main.js"></script>
</body>
</html>
