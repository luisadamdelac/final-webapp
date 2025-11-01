<?php
require_once dirname(__DIR__) . '/config/database.php';

class User {
    public $conn;
    private $table_name = "users";

    public $user_id;
    public $username;
    public $email;
    public $password;
    public $first_name;
    public $last_name;
    public $role;
    public $phone;
    public $is_active;
    public $created_at;

    public function __construct() {
        try {
            // Try to get database connection
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if ($this->conn === null) {
                throw new PDOException("Database connection failed");
            }

            // Verify users table exists and is accessible
            $result = $this->conn->query("SELECT 1 FROM users LIMIT 1");
            if ($result === false) {
                throw new PDOException("Users table is not properly set up");
            }
        } catch (PDOException $e) {
            error_log("Failed to initialize User model: " . $e->getMessage());
            
            if (strpos($e->getMessage(), "Could not connect to MySQL server") !== false) {
                throw new PDOException("MySQL is not running. Please start MySQL in XAMPP Control Panel and try again.");
            } else if (strpos($e->getMessage(), "Unknown database") !== false) {
                throw new PDOException("Database 'platia_db' does not exist. Please create the database and import platia_db.sql.");
            } else if (strpos($e->getMessage(), "table") !== false) {
                throw new PDOException("Database tables are not set up. Please import platia_db.sql to create the required tables.");
            } else {
                throw new PDOException("Database connection failed: " . $e->getMessage());
            }
        }
    }

    public function create($data = null) {
        // If data is passed as array, set properties from array
        if ($data) {
            $this->username = $data['username'] ?? '';
            $this->email = $data['email'] ?? '';
            $this->password = $data['password'] ?? '';
            $this->first_name = $data['first_name'] ?? '';
            $this->last_name = $data['last_name'] ?? '';
            $this->role = $data['role'] ?? 'customer';
            $this->phone = $data['phone'] ?? '';
        }

        // Validate required fields
        if (empty($this->username) || empty($this->email) || empty($this->password)) {
            return false;
        }

        $query = "INSERT INTO " . $this->table_name . " SET username=:username, email=:email, password=:password, first_name=:first_name, last_name=:last_name, role=:role, phone=:phone";

        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->password = password_hash($this->password, PASSWORD_BCRYPT);
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->role = htmlspecialchars(strip_tags($this->role));
        $this->phone = htmlspecialchars(strip_tags($this->phone));

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":phone", $this->phone);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function read($id = null) {
        $query = "SELECT user_id, username, email, first_name, last_name, role, phone, is_active, created_at FROM " . $this->table_name;

        if($id) {
            $query .= " WHERE user_id = ?";
        }

        $stmt = $this->conn->prepare($query);

        if($id) {
            $stmt->bindParam(1, $id);
        }

        $stmt->execute();
        return $stmt;
    }

    public function update($id) {
        $query = "UPDATE " . $this->table_name . " SET username=:username, email=:email, first_name=:first_name, last_name=:last_name, role=:role, phone=:phone, is_active=:is_active WHERE user_id=:user_id";

        $stmt = $this->conn->prepare($query);

        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->first_name = htmlspecialchars(strip_tags($this->first_name));
        $this->last_name = htmlspecialchars(strip_tags($this->last_name));
        $this->role = htmlspecialchars(strip_tags($this->role));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->is_active = htmlspecialchars(strip_tags($this->is_active));

        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":first_name", $this->first_name);
        $stmt->bindParam(":last_name", $this->last_name);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":is_active", $this->is_active);
        $stmt->bindParam(":user_id", $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE user_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function authenticate($username, $password) {
        try {
            $query = "SELECT user_id, username, email, password, first_name, last_name, role, phone, is_active FROM " . $this->table_name . " WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 0,1";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $username);
            $stmt->bindParam(2, $username);
            
            // Add debug logging
            error_log("Authentication query: " . $query);
            error_log("Username parameter: " . $username);
            
            $stmt->execute();
            
            error_log("Query executed, row count: " . $stmt->rowCount());
            
            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // For debugging
                error_log("Login attempt for user: " . $username);
                error_log("Password verification result: " . (password_verify($password, $row['password']) ? 'true' : 'false'));
                error_log("User active status: " . $row['is_active']);
                
                if(password_verify($password, $row['password'])) {
                    return $row;
                }
            }
            return false;
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            return false;
        }
    }

    public function getAll() {
    $query = "SELECT * FROM users ORDER BY created_at DESC";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    public function getById($id) {
        $stmt = $this->read($id);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByUsername($username) {
        $query = "SELECT user_id, username, email, role FROM " . $this->table_name . " WHERE username = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByEmail($email) {
        $query = "SELECT user_id, username, email, role FROM " . $this->table_name . " WHERE email = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table_name . " SET is_active = ? WHERE user_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $status);
        $stmt->bindParam(2, $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function getByRole($role) {
        $query = "SELECT user_id, username, email, first_name, last_name, role, phone, is_active FROM " . $this->table_name . " WHERE role = ? AND is_active = 1 ORDER BY first_name, last_name";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $role);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updatePassword($id, $password) {
        $query = "UPDATE " . $this->table_name . " SET password = ? WHERE user_id = ?";

        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $stmt->bindParam(1, $hashed_password);
        $stmt->bindParam(2, $id);

        if($stmt->execute()) {
            return true;
        }

        return false;
    }

    public function usernameExists($username) {
        $query = "SELECT user_id FROM " . $this->table_name . " WHERE username = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function emailExists($email) {
        $query = "SELECT user_id FROM " . $this->table_name . " WHERE email = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $email);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
?>
