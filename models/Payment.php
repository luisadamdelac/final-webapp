<?php
require_once dirname(__DIR__) . '/config/database.php';

class Payment {
    private $conn;
    private $table = 'payments';

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table . "
                 (order_id, staff_id, payment_method, amount)
                 VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['order_id']);
        $stmt->bindParam(2, $data['staff_id']);
        $stmt->bindParam(3, $data['payment_method']);
        $stmt->bindParam(4, $data['amount']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getAll($filters = []) {
        $query = "SELECT p.*, o.order_id, o.total_amount as order_total,
                         u.first_name, u.last_name,
                         s.first_name as staff_first_name, s.last_name as staff_last_name
                 FROM " . $this->table . " p
                 LEFT JOIN orders o ON p.order_id = o.order_id
                 LEFT JOIN users u ON o.customer_id = u.user_id
                 LEFT JOIN users s ON p.staff_id = s.user_id";

        $conditions = [];
        $params = [];

        if (!empty($filters['date'])) {
            $conditions[] = "DATE(p.payment_date) = ?";
            $params[] = $filters['date'];
        }

        if (!empty($filters['staff_id'])) {
            $conditions[] = "p.staff_id = ?";
            $params[] = $filters['staff_id'];
        }

        if (!empty($filters['payment_method'])) {
            $conditions[] = "p.payment_method = ?";
            $params[] = $filters['payment_method'];
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY p.payment_date DESC";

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
        $query = "SELECT p.*, o.order_id, o.total_amount as order_total,
                         u.first_name, u.last_name,
                         s.first_name as staff_first_name, s.last_name as staff_last_name
                 FROM " . $this->table . " p
                 LEFT JOIN orders o ON p.order_id = o.order_id
                 LEFT JOIN users u ON o.customer_id = u.user_id
                 LEFT JOIN users s ON p.staff_id = s.user_id
                 WHERE p.payment_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByOrderId($orderId) {
        $query = "SELECT * FROM " . $this->table . " WHERE order_id = ? ORDER BY payment_date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $orderId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        $query = "UPDATE " . $this->table . "
                 SET payment_method = ?, amount = ?
                 WHERE payment_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['payment_method']);
        $stmt->bindParam(2, $data['amount']);
        $stmt->bindParam(3, $id);

        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE payment_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    public function getPaymentSummary($startDate, $endDate) {
        $query = "SELECT payment_method,
                         COUNT(*) as transaction_count,
                         SUM(amount) as total_amount
                 FROM " . $this->table . "
                 WHERE DATE(payment_date) BETWEEN ? AND ?
                 GROUP BY payment_method
                 ORDER BY total_amount DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $startDate);
        $stmt->bindParam(2, $endDate);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalPayments($startDate, $endDate) {
        $query = "SELECT SUM(amount) as total_payments,
                         COUNT(*) as total_transactions
                 FROM " . $this->table . "
                 WHERE DATE(payment_date) BETWEEN ? AND ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $startDate);
        $stmt->bindParam(2, $endDate);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRecentPayments($limit = 10) {
        $query = "SELECT p.*, o.order_id,
                         u.first_name, u.last_name
                 FROM " . $this->table . " p
                 LEFT JOIN orders o ON p.order_id = o.order_id
                 LEFT JOIN users u ON o.customer_id = u.user_id
                 ORDER BY p.payment_date DESC
                 LIMIT " . (int)$limit;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
