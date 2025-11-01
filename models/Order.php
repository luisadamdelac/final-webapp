<?php
require_once dirname(__DIR__) . '/config/database.php';

class Order {
    private $conn;
    private $table = 'orders';

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table . "
                 (customer_id, staff_id, table_id, order_type, total_amount, notes)
                 VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['customer_id']);
        $stmt->bindParam(2, $data['staff_id']);
        $stmt->bindParam(3, $data['table_id']);
        $stmt->bindParam(4, $data['order_type']);
        $stmt->bindParam(5, $data['total_amount']);
        $stmt->bindParam(6, $data['notes']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getAll($filters = []) {
        $query = "SELECT o.*, 
                         u.first_name, 
                         u.last_name,
                         CONCAT(u.first_name, ' ', u.last_name) as customer_name,
                         t.table_number,
                         s.first_name as staff_first_name, 
                         s.last_name as staff_last_name,
                         (SELECT GROUP_CONCAT(
                             JSON_OBJECT(
                                 'name', mi.item_name,
                                 'quantity', oi.quantity,
                                 'price', oi.unit_price
                             )
                         )
                         FROM order_items oi
                         LEFT JOIN menu_items mi ON oi.item_id = mi.item_id
                         WHERE oi.order_id = o.order_id
                         ) as order_items
                 FROM " . $this->table . " o
                 LEFT JOIN users u ON o.customer_id = u.user_id
                 LEFT JOIN users s ON o.staff_id = s.user_id
                 LEFT JOIN restaurant_tables t ON o.table_id = t.table_id";

        $conditions = [];
        $params = [];

        if (!empty($filters['status'])) {
            $conditions[] = "o.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['date'])) {
            $conditions[] = "DATE(o.created_at) = ?";
            $params[] = $filters['date'];
        }

        if (!empty($filters['customer_id'])) {
            $conditions[] = "o.customer_id = ?";
            $params[] = $filters['customer_id'];
        }

        if (!empty($filters['staff_id'])) {
            $conditions[] = "o.staff_id = ?";
            $params[] = $filters['staff_id'];
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY o.created_at DESC";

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
        $query = "SELECT o.*, u.first_name, u.last_name, t.table_number,
                         s.first_name as staff_first_name, s.last_name as staff_last_name
                 FROM " . $this->table . " o
                 LEFT JOIN users u ON o.customer_id = u.user_id
                 LEFT JOIN users s ON o.staff_id = s.user_id
                 LEFT JOIN restaurant_tables t ON o.table_id = t.table_id
                 WHERE o.order_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table . " SET status = ? WHERE order_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $status);
        $stmt->bindParam(2, $id);
        return $stmt->execute();
    }

    public function updateTotal($id, $total) {
        $query = "UPDATE " . $this->table . " SET total_amount = ? WHERE order_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $total);
        $stmt->bindParam(2, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        // First delete order items
        $query = "DELETE FROM order_items WHERE order_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();

        // Then delete the order
        $query = "DELETE FROM " . $this->table . " WHERE order_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    public function getOrderItems($orderId) {
        $query = "SELECT oi.*, mi.item_name, mi.price
                 FROM order_items oi
                 LEFT JOIN menu_items mi ON oi.item_id = mi.item_id
                 WHERE oi.order_id = ?
                 ORDER BY oi.order_item_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $orderId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addOrderItem($orderId, $itemId, $quantity, $unitPrice) {
        $query = "INSERT INTO order_items (order_id, item_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $orderId);
        $stmt->bindParam(2, $itemId);
        $stmt->bindParam(3, $quantity);
        $stmt->bindParam(4, $unitPrice);
        return $stmt->execute();
    }

    public function updateOrderItem($orderItemId, $quantity) {
        $query = "UPDATE order_items SET quantity = ? WHERE order_item_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $quantity);
        $stmt->bindParam(2, $orderItemId);
        return $stmt->execute();
    }

    public function removeOrderItem($orderItemId) {
        $query = "DELETE FROM order_items WHERE order_item_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $orderItemId);
        return $stmt->execute();
    }

    public function getRecentOrders($limit = 10) {
        $query = "SELECT o.*, u.first_name, u.last_name, t.table_number, o.created_at as order_date
                 FROM " . $this->table . " o
                 LEFT JOIN users u ON o.customer_id = u.user_id
                 LEFT JOIN restaurant_tables t ON o.table_id = t.table_id
                 ORDER BY o.created_at DESC
                 LIMIT " . (int)$limit;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSalesReport($startDate, $endDate) {
        $query = "SELECT DATE(o.created_at) as date,
                         COUNT(*) as total_orders,
                         SUM(o.total_amount) as total_sales,
                         AVG(o.total_amount) as avg_order_value
                 FROM " . $this->table . " o
                 WHERE DATE(o.created_at) BETWEEN ? AND ?
                 AND o.status = 'completed'
                 GROUP BY DATE(o.created_at)
                 ORDER BY date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $startDate);
        $stmt->bindParam(2, $endDate);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
