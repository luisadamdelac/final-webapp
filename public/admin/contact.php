<?php
session_start();
$pageTitle = 'Admin Contact - Platia Restaurant';

// Check if user is logged in and is an admin
require_once __DIR__ . '/../../helpers/functions.php';
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/SystemConfig.php';

$config = new SystemConfig();
$contactInfo = $config->getContactInfo();
$restaurantName = $config->getRestaurantName();
$businessHours = $config->getBusinessHours();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_contact'])) {
        // Validate CSRF token
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $message = 'Invalid request, please try again.';
            $messageType = 'danger';
        } else {
            // Validate and sanitize input
            $newContactInfo = [
                'address' => sanitizeInput($_POST['address'] ?? ''),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
            ];
            
            $newBusinessHours = sanitizeInput($_POST['business_hours'] ?? '');
            
            // Update contact information
            $result = $config->updateContactInfo($newContactInfo);
            $result2 = $config->updateBusinessHours($newBusinessHours);
            
            if ($result && $result2) {
                $message = 'Contact information updated successfully!';
                $messageType = 'success';
                // Refresh the data
                $contactInfo = $config->getContactInfo();
                $businessHours = $config->getBusinessHours();
            } else {
                $message = 'Failed to update contact information.';
                $messageType = 'danger';
            }
        }
    }
}

// Generate new CSRF token
$csrfToken = generateCSRFToken();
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
    <?php include __DIR__ . '/../../views/header.php'; ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="mb-0">Manage Contact Information</h2>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <form method="POST" id="contactForm">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Restaurant Address</label>
                                <textarea class="form-control" id="address" name="address" rows="2" required><?php echo htmlspecialchars($contactInfo['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($contactInfo['phone'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($contactInfo['email'] ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="business_hours" class="form-label">Business Hours</label>
                                <textarea class="form-control" id="business_hours" name="business_hours" rows="3" required><?php echo htmlspecialchars($businessHours ?? ''); ?></textarea>
                                <small class="text-muted">Example: Mon-Fri: 9:00 AM - 10:00 PM, Sat-Sun: 10:00 AM - 11:00 PM</small>
                            </div>

                            <button type="submit" name="update_contact" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Contact Information
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Information Preview -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h4 class="mb-0">Contact Information Preview</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5><?php echo htmlspecialchars($restaurantName); ?></h5>
                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($contactInfo['address'] ?? 'Address not available'); ?></p>
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($contactInfo['phone'] ?? 'Phone not available'); ?></p>
                                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($contactInfo['email'] ?? 'Email not available'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h5>Business Hours</h5>
                                <p><?php echo nl2br(htmlspecialchars($businessHours ?? 'Hours not available')); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../../views/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/main.js"></script>

    <script>
    $(document).ready(function() {
        // Form validation
        $('#contactForm').on('submit', function(e) {
            let isValid = true;
            
            // Validate email
            const email = $('#email').val();
            if (!isValidEmail(email)) {
                showFieldError('email', 'Please enter a valid email address');
                isValid = false;
            }

            // Validate phone
            const phone = $('#phone').val();
            if (!isValidPhone(phone)) {
                showFieldError('phone', 'Please enter a valid phone number');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        function isValidEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        function isValidPhone(phone) {
            return /^[\d\s\-\+\(\)]{10,}$/.test(phone);
        }

        function showFieldError(fieldId, message) {
            const field = $('#' + fieldId);
            field.addClass('is-invalid');
            if (!field.next('.invalid-feedback').length) {
                field.after(`<div class="invalid-feedback">${message}</div>`);
            }
        }

        // Clear validation on input
        $('input, textarea').on('input', function() {
            $(this).removeClass('is-invalid');
            $(this).next('.invalid-feedback').remove();
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    });
    </script>
</body>
</html>