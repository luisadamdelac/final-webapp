<?php
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/RestaurantTable.php';
require_once __DIR__ . '/../models/SystemConfig.php';
require_once __DIR__ . '/../helpers/functions.php';

class ReservationController {
    private $reservationModel;
    private $tableModel;

    public function __construct() {
        $this->reservationModel = new Reservation();
        $this->tableModel = new RestaurantTable();
    }

    public function createReservation($data) {
        // Validate input
        if (empty($data['reservation_date']) || empty($data['reservation_time']) ||
            empty($data['party_size']) || empty($data['customer_id'])) {
            return ['success' => false, 'message' => 'All required fields must be filled'];
        }

        // Check if date is not in the past
        $reservationDateTime = strtotime($data['reservation_date'] . ' ' . $data['reservation_time']);
        if ($reservationDateTime < time()) {
            return ['success' => false, 'message' => 'Cannot make reservation for past date/time'];
        }

        // Check party size limits
        $config = new SystemConfig();
        $settings = $config->getReservationSettings();
        if ($data['party_size'] > $settings['max_party_size']) {
            return ['success' => false, 'message' => 'Party size exceeds maximum limit'];
        }

        // Check advance booking limit
        $maxAdvanceDate = date('Y-m-d', strtotime('+' . $settings['advance_days'] . ' days'));
        if ($data['reservation_date'] > $maxAdvanceDate) {
            return ['success' => false, 'message' => 'Cannot book reservations too far in advance'];
        }

        // Find available table
        $availableTables = $this->reservationModel->getAvailableTables(
            $data['reservation_date'],
            $data['reservation_time'],
            $data['party_size']
        );

        if (empty($availableTables)) {
            return ['success' => false, 'message' => 'No tables available for selected date/time'];
        }

        // Use the first available table
        $data['table_id'] = $availableTables[0]['table_id'];
        $data['special_requests'] = $data['special_requests'] ?? '';

        if ($this->reservationModel->create($data)) {
            return ['success' => true, 'message' => 'Reservation created successfully'];
        }

        return ['success' => false, 'message' => 'Failed to create reservation'];
    }

    public function getReservations($filters = []) {
        return $this->reservationModel->getAll($filters);
    }

    public function getReservation($id) {
        return $this->reservationModel->getById($id);
    }

    public function updateReservation($id, $data) {
        if ($this->reservationModel->update($id, $data)) {
            return ['success' => true, 'message' => 'Reservation updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update reservation'];
    }

    public function updateReservationStatus($id, $status) {
        $validStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'Invalid status'];
        }

        if ($this->reservationModel->updateStatus($id, $status)) {
            return ['success' => true, 'message' => 'Reservation status updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update reservation status'];
    }

    public function cancelReservation($id) {
        return $this->updateReservationStatus($id, 'cancelled');
    }

    public function confirmReservation($id) {
        return $this->updateReservationStatus($id, 'confirmed');
    }

    public function deleteReservation($id) {
        if ($this->reservationModel->delete($id)) {
            return ['success' => true, 'message' => 'Reservation deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete reservation'];
    }

    public function getAvailableTables($date, $time, $partySize) {
        return $this->reservationModel->getAvailableTables($date, $time, $partySize);
    }

    public function getUpcomingReservations($limit = 10) {
        return $this->reservationModel->getUpcomingReservations($limit);
    }

    public function getCustomerReservations($customerId) {
        return $this->reservationModel->getAll(['customer_id' => $customerId]);
    }

    public function getAllReservations() {
        return $this->reservationModel->getAll();
    }
}
?>
