<?php
require_once dirname(__DIR__) . '/config/database.php';

class Reservation {
    private $conn;
    private $table = 'reservations';

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table . "
                 (customer_id, table_id, reservation_date, reservation_time, party_size, special_requests)
                 VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['customer_id']);
        $stmt->bindParam(2, $data['table_id']);
        $stmt->bindParam(3, $data['reservation_date']);
        $stmt->bindParam(4, $data['reservation_time']);
        $stmt->bindParam(5, $data['party_size']);
        $stmt->bindParam(6, $data['special_requests']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getAll($filters = []) {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email, u.phone, t.table_number, t.capacity
                 FROM " . $this->table . " r
                 LEFT JOIN users u ON r.customer_id = u.user_id
                 LEFT JOIN restaurant_tables t ON r.table_id = t.table_id";

        $conditions = [];
        $params = [];

        if (!empty($filters['status'])) {
            $conditions[] = "r.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['date'])) {
            $conditions[] = "r.reservation_date = ?";
            $params[] = $filters['date'];
        }

        if (!empty($filters['customer_id'])) {
            $conditions[] = "r.customer_id = ?";
            $params[] = $filters['customer_id'];
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY r.reservation_date DESC, r.reservation_time DESC";

        $stmt = $this->conn->prepare($query);

        if (!empty($params)) {
            foreach ($params as $key => $value) {
                $stmt->bindParam($key + 1, $params[$key]);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email, u.phone, t.table_number, t.capacity
                 FROM " . $this->table . " r
                 LEFT JOIN users u ON r.customer_id = u.user_id
                 LEFT JOIN restaurant_tables t ON r.table_id = t.table_id
                 WHERE r.reservation_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        $query = "UPDATE " . $this->table . "
                 SET table_id = ?, reservation_date = ?, reservation_time = ?,
                     party_size = ?, special_requests = ?, status = ?
                 WHERE reservation_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['table_id']);
        $stmt->bindParam(2, $data['reservation_date']);
        $stmt->bindParam(3, $data['reservation_time']);
        $stmt->bindParam(4, $data['party_size']);
        $stmt->bindParam(5, $data['special_requests']);
        $stmt->bindParam(6, $data['status']);
        $stmt->bindParam(7, $id);

        return $stmt->execute();
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table . " SET status = ? WHERE reservation_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $status);
        $stmt->bindParam(2, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE reservation_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    public function getAvailableTables($date, $time, $partySize) {
        $query = "SELECT t.*
                 FROM restaurant_tables t
                 WHERE t.capacity >= ?
                 AND t.is_available = 1
                 AND t.table_id NOT IN (
                     SELECT r.table_id
                     FROM reservations r
                     WHERE r.reservation_date = ?
                     AND r.reservation_time = ?
                     AND r.status IN ('pending', 'confirmed')
                 )";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $partySize);
        $stmt->bindParam(2, $date);
        $stmt->bindParam(3, $time);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUpcomingReservations($limit = 10) {
        $query = "SELECT r.*, u.first_name, u.last_name, t.table_number
                 FROM " . $this->table . " r
                 LEFT JOIN users u ON r.customer_id = u.user_id
                 LEFT JOIN restaurant_tables t ON r.table_id = t.table_id
                 WHERE r.reservation_date >= CURDATE()
                 AND r.status IN ('pending', 'confirmed')
                 ORDER BY r.reservation_date ASC, r.reservation_time ASC
                 LIMIT " . (int)$limit;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
