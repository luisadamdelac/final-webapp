<?php
class Database {
    private $host = "localhost";
    private $db_name = "platia_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            // First try to connect to MySQL server without specifying database
            try {
                $this->conn = new PDO("mysql:host={$this->host}", $this->username, $this->password);
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Check if database exists
                $stmt = $this->conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '{$this->db_name}'");
                if (!$stmt->fetch()) {
                    // Database doesn't exist, try to create it
                    $this->conn->exec("CREATE DATABASE IF NOT EXISTS {$this->db_name}");
                    error_log("Created new database: {$this->db_name}");
                }
                
                // Now connect to the specific database
                $this->conn = null; // Reset connection
            } catch(PDOException $e) {
                throw new PDOException("Could not connect to MySQL server. Please check if MySQL is running in XAMPP Control Panel.");
            }

            // Connect to the specific database
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            // Test if tables exist by checking users table
            $tables = $this->conn->query("SHOW TABLES LIKE 'users'")->fetchAll();
            if (empty($tables)) {
                // Tables don't exist, try to import SQL file
                $sql = file_get_contents(__DIR__ . '/../platia_db.sql');
                if ($sql) {
                    $this->conn->exec($sql);
                    error_log("Imported database structure from platia_db.sql");
                } else {
                    throw new PDOException("Database tables are missing and could not read platia_db.sql file.");
                }
            }
            
        } catch(PDOException $exception) {
            error_log("Database connection error: " . $exception->getMessage());
            throw new PDOException($exception->getMessage());
        }

        return $this->conn;
    }
}

function getDBConnection() {
    $database = new Database();
    return $database->getConnection();
}
?>
