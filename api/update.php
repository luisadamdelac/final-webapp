<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    sendJsonResponse(['success' => false, 'message' => 'Method not allowed']);
}


// Support JSON payloads for PUT as well as form-encoded bodies
$putData = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $putData = $decoded;
    }
} else {
    parse_str(file_get_contents("php://input"), $putData);
}

$id = $putData['user_id'] ?? null;

if (!$id) {
    sendJsonResponse(['success' => false, 'message' => 'User ID is required']);
}

$user = new User();
$user->username = sanitizeInput($putData['username'] ?? '');
$user->email = sanitizeInput($putData['email'] ?? '');
$user->first_name = sanitizeInput($putData['first_name'] ?? '');
$user->last_name = sanitizeInput($putData['last_name'] ?? '');
$user->role = sanitizeInput($putData['role'] ?? '');
$user->phone = sanitizeInput($putData['phone'] ?? '');
$user->is_active = isset($putData['is_active']) ? 1 : 0;

if ($user->update($id)) {
    sendJsonResponse(['success' => true, 'message' => 'User updated successfully']);
} else {
    sendJsonResponse(['success' => false, 'message' => 'Failed to update user']);
}
?>
