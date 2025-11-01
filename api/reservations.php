<?php
require_once __DIR__ . '/../controllers/ReservationController.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'read';
$id = $_GET['id'] ?? null;

$reservationController = new ReservationController();

switch ($method) {
    case 'GET':
        if ($action === 'read') {
            if ($id) {
                $reservation = $reservationController->getReservation($id);
                if ($reservation) {
                    echo json_encode(['success' => true, 'data' => $reservation]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Reservation not found']);
                }
            } else {
                $reservations = $reservationController->getReservations();
                echo json_encode(['success' => true, 'data' => $reservations]);
            }
        } elseif ($action === 'available_tables') {
            $date = $_GET['date'] ?? '';
            $time = $_GET['time'] ?? '';
            $partySize = (int)($_GET['party_size'] ?? 1);

            if (empty($date) || empty($time)) {
                echo json_encode(['success' => false, 'message' => 'Date and time are required']);
                exit;
            }

            $tables = $reservationController->getAvailableTables($date, $time, $partySize);
            echo json_encode(['success' => true, 'data' => $tables]);
        }
        break;

    case 'POST':
        if ($action === 'create') {
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $_POST;
            }

            $result = $reservationController->createReservation($data);
            echo json_encode($result);
        } elseif ($action === 'update_status' && $id) {
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                $data = $_POST;
            }

            $status = $data['status'] ?? '';
            $result = $reservationController->updateReservationStatus($id, $status);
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

            $result = $reservationController->updateReservation($id, $data);
            echo json_encode($result);
        }
        break;

    case 'DELETE':
        if ($action === 'delete' && $id) {
            $result = $reservationController->deleteReservation($id);
            echo json_encode($result);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
