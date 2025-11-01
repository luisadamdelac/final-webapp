<?php
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'read';
$id = $_GET['id'] ?? null;

$orderController = new OrderController();

switch ($method) {
    case 'GET':
        if ($action === 'read') {
            if ($id) {
                $order = $orderController->getOrder($id);
                if ($order) {
                    echo json_encode(['success' => true, 'data' => $order]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Order not found']);
                }
            } else {
                $orders = $orderController->getOrders();
                echo json_encode(['success' => true, 'data' => $orders]);
            }
        }
        break;

    case 'POST':
        if ($action === 'create') {
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $_POST;
            }

            $result = $orderController->createOrder($data);
            echo json_encode($result);
        } elseif ($action === 'update_status' && $id) {
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $_POST;
            }

            $status = $data['status'] ?? '';
            $result = $orderController->updateOrderStatus($id, $status);
            echo json_encode($result);
        } elseif ($action === 'add_item' && $id) {
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $_POST;
            }

            $itemId = $data['item_id'] ?? '';
            $quantity = (int)($data['quantity'] ?? 1);
            $result = $orderController->addOrderItem($id, $itemId, $quantity);
            echo json_encode($result);
        }
        break;

    case 'PUT':
        if ($action === 'update' && $id) {
            parse_str(file_get_contents('php://input'), $putData);
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $putData;
            }

            // For now, only status updates via PUT
            if (isset($data['status'])) {
                $result = $orderController->updateOrderStatus($id, $data['status']);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid update data']);
            }
        } elseif ($action === 'update_item') {
            $orderItemId = $_GET['item_id'] ?? null;
            if (!$orderItemId) {
                echo json_encode(['success' => false, 'message' => 'Order item ID required']);
                exit;
            }

            parse_str(file_get_contents('php://input'), $putData);
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $putData;
            }

            $quantity = (int)($data['quantity'] ?? 0);
            $result = $orderController->updateOrderItem($orderItemId, $quantity);
            echo json_encode($result);
        }
        break;

    case 'DELETE':
        if ($action === 'delete' && $id) {
            // For orders, this might be soft delete or status change
            $result = $orderController->updateOrderStatus($id, 'cancelled');
            echo json_encode($result);
        } elseif ($action === 'remove_item') {
            $orderItemId = $_GET['item_id'] ?? null;
            if (!$orderItemId) {
                echo json_encode(['success' => false, 'message' => 'Order item ID required']);
                exit;
            }

            $result = $orderController->removeOrderItem($orderItemId);
            echo json_encode($result);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
