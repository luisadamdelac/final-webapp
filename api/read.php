<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/MenuCategory.php';
require_once __DIR__ . '/../models/MenuItem.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJsonResponse(['success' => false, 'message' => 'Method not allowed']);
}

$type = $_GET['type'] ?? 'users';
$id = $_GET['id'] ?? null;

switch ($type) {
    case 'users':
        $user = new User();
        if ($id) {
            // Get single user
            $userData = $user->getById($id);
            if ($userData) {
                sendJsonResponse(['success' => true, 'data' => $userData]);
            } else {
                sendJsonResponse(['success' => false, 'message' => 'User not found']);
            }
        } else {
            // Get all users
            $stmt = $user->read();
            $users = [];

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $users[] = [
                    'user_id' => $row['user_id'],
                    'username' => $row['username'],
                    'email' => $row['email'],
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'role' => $row['role'],
                    'phone' => $row['phone'],
                    'is_active' => $row['is_active'],
                    'created_at' => $row['created_at']
                ];
            }

            sendJsonResponse(['success' => true, 'data' => $users]);
        }
        break;

    case 'category':
        if (!$id) {
            sendJsonResponse(['success' => false, 'message' => 'Category ID required']);
        }

        $category = new MenuCategory();
        $stmt = $category->read($id);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            sendJsonResponse(['success' => true, 'data' => $data]);
        } else {
            sendJsonResponse(['success' => false, 'message' => 'Category not found']);
        }
        break;

    case 'menu_item':
        if (!$id) {
            sendJsonResponse(['success' => false, 'message' => 'Menu item ID required']);
        }

        $item = new MenuItem();
        $stmt = $item->read($id);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            sendJsonResponse(['success' => true, 'data' => $data]);
        } else {
            sendJsonResponse(['success' => false, 'message' => 'Menu item not found']);
        }
        break;

    default:
        sendJsonResponse(['success' => false, 'message' => 'Invalid type']);
}
