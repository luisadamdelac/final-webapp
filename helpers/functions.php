<?php
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && getUserRole() === 'admin';
}

function isStaff() {
    return isLoggedIn() && getUserRole() === 'staff';
}

// CSRF helpers
function generateCSRFToken() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            // Fallback if random_bytes isn't available
            $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
        }
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function getUserRole() {
    return $_SESSION['role'] ?? 'customer';
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    // If we have full user data in session, use it
    if (isset($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    // Otherwise, create a user array from session data
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'first_name' => $_SESSION['first_name'] ?? '',
        'last_name' => $_SESSION['last_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'phone' => $_SESSION['phone'] ?? '',
        'role' => $_SESSION['role'] ?? 'customer'
    ];
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireRole($role) {
    if (!isLoggedIn() || getUserRole() !== $role) {
        redirect('login.php');
    }
}

function formatPrice($price) {
    return '₱' . number_format($price, 2);
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
}

function sendJsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function getStaffEmails() {
    require_once __DIR__ . '/../models/User.php';
    $userModel = new User();
    $staff = $userModel->getByRole('staff');
    $emails = [];
    foreach ($staff as $member) {
        if (!empty($member['email'])) {
            $emails[] = $member['email'];
        }
    }
    return $emails;
}
?>
