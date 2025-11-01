<?php
require_once dirname(__DIR__) . '/config/database.php';

class RestaurantTable {
    private $conn;
    private $table = 'restaurant_tables';

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function getAll() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY table_number ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE table_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAvailableTables($date = null, $time = null) {
        $query = "SELECT t.* FROM " . $this->table . " t WHERE t.is_available = 1";

        if ($date && $time) {
            $query .= " AND t.table_id NOT IN (
                SELECT r.table_id FROM reservations r
                WHERE r.reservation_date = ?
                AND r.reservation_time = ?
                AND r.status IN ('pending', 'confirmed')
            )";
        }

        $query .= " ORDER BY t.capacity ASC, t.table_number ASC";

        $stmt = $this->conn->prepare($query);

        if ($date && $time) {
            $stmt->bindParam(1, $date);
            $stmt->bindParam(2, $time);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTablesByCapacity($minCapacity) {
        $query = "SELECT * FROM " . $this->table . "
                 WHERE capacity >= ? AND is_available = 1
                 ORDER BY capacity ASC, table_number ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $minCapacity);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table . "
                 (table_number, capacity, is_available)
                 VALUES (?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['table_number']);
        $stmt->bindParam(2, $data['capacity']);
        $stmt->bindParam(3, $data['is_available'] ?? 1);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function update($id, $data) {
        $query = "UPDATE " . $this->table . "
                 SET table_number = ?, capacity = ?, is_available = ?
                 WHERE table_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['table_number']);
        $stmt->bindParam(2, $data['capacity']);
        $stmt->bindParam(3, $data['is_available']);
        $stmt->bindParam(4, $id);

        return $stmt->execute();
    }

    public function toggleAvailability($id) {
        $query = "UPDATE " . $this->table . "
                 SET is_available = CASE WHEN is_available = 1 THEN 0 ELSE 1 END
                 WHERE table_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE table_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    public function isTableAvailable($tableId, $date, $time) {
        $query = "SELECT COUNT(*) as count FROM reservations
                 WHERE table_id = ?
                 AND reservation_date = ?
                 AND reservation_time = ?
                 AND status IN ('pending', 'confirmed')";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $tableId);
        $stmt->bindParam(2, $date);
        $stmt->bindParam(3, $time);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['count'] == 0;
    }

    public function getTableStats() {
        $query = "SELECT
            COUNT(*) as total_tables,
            SUM(CASE WHEN is_available = 1 THEN 1 ELSE 0 END) as available_tables,
            SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END) as occupied_tables,
            AVG(capacity) as avg_capacity
            FROM " . $this->table;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
