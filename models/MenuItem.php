<?php
require_once dirname(__DIR__) . '/config/database.php';

class MenuItem {
    private $conn;
    private $table_name = "menu_items";

    public $item_id;
    public $category_id;
    public $item_name;
    public $description;
    public $price;
    public $is_available;
    public $created_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($data = null) {
        if ($data) {
            $this->category_id = $data['category_id'] ?? null;
            $this->item_name = $data['item_name'] ?? '';
            $this->description = $data['description'] ?? '';
            $this->price = $data['price'] ?? 0;
            $this->is_available = $data['is_available'] ?? 1;
        }

        $query = "INSERT INTO " . $this->table_name . " SET category_id=:category_id, item_name=:item_name, description=:description, price=:price, is_available=:is_available";

        $stmt = $this->conn->prepare($query);

        $this->category_id = htmlspecialchars(strip_tags($this->category_id));
        $this->item_name = htmlspecialchars(strip_tags($this->item_name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->is_available = htmlspecialchars(strip_tags($this->is_available));

        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":item_name", $this->item_name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":is_available", $this->is_available);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function read($id = null) {
        $query = "SELECT * FROM " . $this->table_name;

        if($id) {
            $query .= " WHERE item_id = ?";
        }

        $query .= " ORDER BY item_name";

        $stmt = $this->conn->prepare($query);

        if($id) {
            $stmt->bindParam(1, $id);
        }

        $stmt->execute();
        return $stmt;
    }

    public function update($id, $data = null) {
        if ($data) {
            $this->category_id = $data['category_id'] ?? null;
            $this->item_name = $data['item_name'] ?? '';
            $this->description = $data['description'] ?? '';
            $this->price = $data['price'] ?? 0;
            $this->is_available = $data['is_available'] ?? 1;
        }

        $query = "UPDATE " . $this->table_name . " SET category_id=:category_id, item_name=:item_name, description=:description, price=:price, is_available=:is_available WHERE item_id=:item_id";

        $stmt = $this->conn->prepare($query);

        $this->category_id = htmlspecialchars(strip_tags($this->category_id));
        $this->item_name = htmlspecialchars(strip_tags($this->item_name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->is_available = htmlspecialchars(strip_tags($this->is_available));

        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":item_name", $this->item_name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":is_available", $this->is_available);
        $stmt->bindParam(":item_id", $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE item_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function getByCategory($categoryId) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE category_id = ? AND is_available = 1 ORDER BY item_name";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $categoryId);
        $stmt->execute();

        return $stmt;
    }

    public function search($searchTerm) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE item_name LIKE ? OR description LIKE ? AND is_available = 1 ORDER BY item_name";

        $stmt = $this->conn->prepare($query);
        $searchTerm = "%{$searchTerm}%";
        $stmt->bindParam(1, $searchTerm);
        $stmt->bindParam(2, $searchTerm);
        $stmt->execute();

        return $stmt;
    }

    public function getById($id) {
        $stmt = $this->read($id);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
