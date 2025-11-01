<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    sendJsonResponse(['success' => false, 'message' => 'Method not allowed']);
}

// Support JSON payloads for DELETE as well as form-encoded bodies
$deleteData = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $deleteData = $decoded;
    }
} else {
    parse_str(file_get_contents("php://input"), $deleteData);
}

$id = $deleteData['user_id'] ?? null;

if (!$id) {
    sendJsonResponse(['success' => false, 'message' => 'User ID is required']);
}

$user = new User();

if ($user->delete($id)) {
    sendJsonResponse(['success' => true, 'message' => 'User deleted successfully']);
} else {
    sendJsonResponse(['success' => false, 'message' => 'Failed to delete user']);
}
?>
