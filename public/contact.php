<?php
session_start();
$pageTitle = 'Contact Us - Platia Restaurant';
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
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../models/SystemConfig.php';
    require_once __DIR__ . '/../helpers/functions.php';

    $config = new SystemConfig();
    $contactInfo = $config->getContactInfo();
    $restaurantName = $config->getRestaurantName();
    $businessHours = $config->getBusinessHours();

    include __DIR__ . '/../views/header.php';
    ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-center">Contact Us</h2>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h4><?php echo htmlspecialchars($restaurantName); ?></h4>
                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($contactInfo['address'] ?? 'Address not available'); ?></p>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($contactInfo['phone'] ?? 'Phone not available'); ?></p>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($contactInfo['email'] ?? 'Email not available'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h4>Business Hours</h4>
                            <p><?php echo htmlspecialchars($businessHours ?? 'Hours not available'); ?></p>
                        </div>
                    </div>

                    <hr>

                    <h4>Send us a message</h4>
                    <form id="contactForm">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    // For now, just show a success message
    alert('Thank you for your message! We will get back to you soon.');
    this.reset();
});
</script>

<?php include __DIR__ . '/../views/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../js/main.js"></script>
</body>
</html>
