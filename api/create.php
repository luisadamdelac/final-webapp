<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(['success' => false, 'message' => 'Method not allowed']);
}

$user = new User();

// Support JSON payloads as well as form-encoded POSTs
$inputData = [];
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $inputData = $decoded;
    }
} else {
    $inputData = $_POST;
}

$user->username = sanitizeInput($inputData['username'] ?? '');
$user->email = sanitizeInput($inputData['email'] ?? '');
$user->password = $inputData['password'] ?? '';
$user->first_name = sanitizeInput($inputData['first_name'] ?? '');
$user->last_name = sanitizeInput($inputData['last_name'] ?? '');
$user->role = 'customer';
$user->phone = sanitizeInput($_POST['phone'] ?? '');

// Validate input
if (empty($user->username) || empty($user->email) || empty($user->password)) {
    sendJsonResponse(['success' => false, 'message' => 'Username, email, and password are required']);
}

// Check if user already exists
if ($user->getByUsername($user->username)) {
    sendJsonResponse(['success' => false, 'message' => 'Username already exists']);
}

if ($user->getByEmail($user->email)) {
    sendJsonResponse(['success' => false, 'message' => 'Email already exists']);
}

if ($user->create()) {
    sendJsonResponse(['success' => true, 'message' => 'User created successfully']);
} else {
    sendJsonResponse(['success' => false, 'message' => 'Failed to create user']);
}
?>
