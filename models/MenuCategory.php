<?php
require_once dirname(__DIR__) . '/config/database.php';

class MenuCategory {
    private $conn;
    private $table_name = "menu_categories";

    public $category_id;
    public $category_name;
    public $description;
    public $display_order;
    public $is_active;
    public $created_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($data = null) {
        if ($data) {
            $this->category_name = $data['category_name'] ?? '';
            $this->description = $data['description'] ?? '';
            $this->display_order = $data['display_order'] ?? 0;
            $this->is_active = $data['is_active'] ?? 1;
        }

        $query = "INSERT INTO " . $this->table_name . " SET category_name=:category_name, description=:description, display_order=:display_order, is_active=:is_active";

        $stmt = $this->conn->prepare($query);

        $this->category_name = htmlspecialchars(strip_tags($this->category_name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->display_order = htmlspecialchars(strip_tags($this->display_order));
        $this->is_active = htmlspecialchars(strip_tags($this->is_active));

        $stmt->bindParam(":category_name", $this->category_name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":display_order", $this->display_order);
        $stmt->bindParam(":is_active", $this->is_active);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function read($id = null) {
        $query = "SELECT * FROM " . $this->table_name;

        if($id) {
            $query .= " WHERE category_id = ?";
        }

        $query .= " ORDER BY display_order, category_name";

        $stmt = $this->conn->prepare($query);

        if($id) {
            $stmt->bindParam(1, $id);
        }

        $stmt->execute();
        return $stmt;
    }

    public function update($id, $data = null) {
        if ($data) {
            $this->category_name = $data['category_name'] ?? '';
            $this->description = $data['description'] ?? '';
            $this->display_order = $data['display_order'] ?? 0;
            $this->is_active = $data['is_active'] ?? 1;
        }

        $query = "UPDATE " . $this->table_name . " SET category_name=:category_name, description=:description, display_order=:display_order, is_active=:is_active WHERE category_id=:category_id";

        $stmt = $this->conn->prepare($query);

        $this->category_name = htmlspecialchars(strip_tags($this->category_name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->display_order = htmlspecialchars(strip_tags($this->display_order));
        $this->is_active = htmlspecialchars(strip_tags($this->is_active));

        $stmt->bindParam(":category_name", $this->category_name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":display_order", $this->display_order);
        $stmt->bindParam(":is_active", $this->is_active);
        $stmt->bindParam(":category_id", $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function delete($id) {
        // First, delete all menu items in this category to avoid foreign key constraint
        $deleteItemsQuery = "DELETE FROM menu_items WHERE category_id = ?";
        $stmtItems = $this->conn->prepare($deleteItemsQuery);
        $stmtItems->bindParam(1, $id);
        $stmtItems->execute();

        // Then delete the category
        $query = "DELETE FROM " . $this->table_name . " WHERE category_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }
}
?>
