<?php
require_once __DIR__ . '/../config/database.php';

class SystemConfig {
    private $conn;
    private $table = 'system_config';

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function getConfig() {
        $query = "SELECT * FROM " . $this->table . " LIMIT 1";

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // If table doesn't exist, create a minimal system_config table and insert defaults
            if (strpos($e->getMessage(), 'Base table or view not found') !== false || strpos($e->getMessage(), "doesn't exist") !== false) {
                error_log('system_config table missing. Attempting to create it: ' . $e->getMessage());
                $this->ensureSystemConfigTableExists();

                // Try again after creating table
                try {
                    $stmt = $this->conn->prepare($query);
                    $stmt->execute();
                    return $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (PDOException $e2) {
                    error_log('Failed to query system_config after creating table: ' . $e2->getMessage());
                    return false;
                }
            }

            // Unknown DB error
            error_log('Database error in getConfig: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ensure the system_config table exists. If not, create it and insert a default row.
     */
    private function ensureSystemConfigTableExists() {
        $create = "CREATE TABLE IF NOT EXISTS `" . $this->table . "` (
            `config_id` INT NOT NULL AUTO_INCREMENT,
            `restaurant_name` VARCHAR(255) DEFAULT 'Platia Restaurant',
            `business_hours` TEXT,
            `contact_email` VARCHAR(255),
            `contact_phone` VARCHAR(50),
            `address` TEXT,
            `max_party_size` INT DEFAULT 10,
            `reservation_advance_days` INT DEFAULT 30,
            `is_online` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`config_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

        try {
            $this->conn->exec($create);

            // Insert a default config row if table is empty
            $countStmt = $this->conn->query("SELECT COUNT(*) as c FROM " . $this->table);
            $count = $countStmt->fetch(PDO::FETCH_ASSOC);
            if (!$count || intval($count['c']) === 0) {
                $this->createDefaultConfig();
            }
        } catch (PDOException $e) {
            error_log('Failed to create system_config table: ' . $e->getMessage());
            // rethrow so caller can decide how to handle
            throw $e;
        }
    }

    public function updateConfig($data) {
        $query = "UPDATE " . $this->table . " SET
                 restaurant_name = ?,
                 business_hours = ?,
                 contact_email = ?,
                 contact_phone = ?,
                 address = ?,
                 max_party_size = ?,
                 reservation_advance_days = ?,
                 is_online = ?,
                 updated_at = CURRENT_TIMESTAMP
                 WHERE config_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['restaurant_name']);
        $stmt->bindParam(2, $data['business_hours']);
        $stmt->bindParam(3, $data['contact_email']);
        $stmt->bindParam(4, $data['contact_phone']);
        $stmt->bindParam(5, $data['address']);
        $stmt->bindParam(6, $data['max_party_size']);
        $stmt->bindParam(7, $data['reservation_advance_days']);
        $stmt->bindParam(8, $data['is_online']);
        $stmt->bindParam(9, $data['config_id']);

        return $stmt->execute();
    }

    public function getBusinessHours() {
        $config = $this->getConfig();
        return $config ? $config['business_hours'] : null;
    }

    public function getContactInfo() {
        $config = $this->getConfig();
        return $config ? [
            'email' => $config['contact_email'],
            'phone' => $config['contact_phone'],
            'address' => $config['address']
        ] : null;
    }

    public function getReservationSettings() {
        $config = $this->getConfig();
        return $config ? [
            'max_party_size' => $config['max_party_size'],
            'advance_days' => $config['reservation_advance_days']
        ] : null;
    }

    public function isOnline() {
        $config = $this->getConfig();
        return $config ? (bool)$config['is_online'] : false;
    }

    public function getRestaurantName() {
        $config = $this->getConfig();
        return $config ? $config['restaurant_name'] : 'Platia Restaurant';
    }

    public function getSettings() {
        $config = $this->getConfig();
        if (!$config) {
            // Create default config if none exists
            $this->createDefaultConfig();
            $config = $this->getConfig();
        }

        return $config ? [
            'restaurant_name' => $config['restaurant_name'],
            'restaurant_address' => $config['address'],
            'restaurant_phone' => $config['contact_phone'],
            'restaurant_email' => $config['contact_email'],
            'opening_hours' => $config['business_hours'],
            'max_party_size' => $config['max_party_size'],
            'reservation_advance_days' => $config['reservation_advance_days']
        ] : null;
    }

    public function updateSettings($data) {
        $query = "UPDATE " . $this->table . " SET
                 restaurant_name = ?,
                 address = ?,
                 contact_phone = ?,
                 contact_email = ?,
                 business_hours = ?,
                 max_party_size = ?,
                 reservation_advance_days = ?,
                 updated_at = CURRENT_TIMESTAMP
                 WHERE config_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $data['restaurant_name']);
        $stmt->bindParam(2, $data['restaurant_address']);
        $stmt->bindParam(3, $data['restaurant_phone']);
        $stmt->bindParam(4, $data['restaurant_email']);
        $stmt->bindParam(5, $data['opening_hours']);
        $stmt->bindParam(6, $data['max_party_size']);
        $stmt->bindParam(7, $data['reservation_advance_days']);

        // Get the config_id
        $config = $this->getConfig();
        if (!$config) {
            return false;
        }
        $stmt->bindParam(8, $config['config_id']);

        return $stmt->execute();
    }

    public function createDefaultConfig() {
        $query = "INSERT INTO " . $this->table . "
                 (restaurant_name, business_hours, contact_email, contact_phone, address, max_party_size, reservation_advance_days, is_online)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);

        $restaurant_name = 'Platia Restaurant';
        $business_hours = 'Mon-Fri: 11AM-10PM, Sat-Sun: 12PM-11PM';
        $contact_email = 'info@platia.com';
        $contact_phone = '+63 917 123 4567';
        $address = '123 Main Street, City, Philippines';
        $max_party_size = 20;
        $reservation_advance_days = 30;
        $is_online = 1;

        $stmt->bindParam(1, $restaurant_name);
        $stmt->bindParam(2, $business_hours);
        $stmt->bindParam(3, $contact_email);
        $stmt->bindParam(4, $contact_phone);
        $stmt->bindParam(5, $address);
        $stmt->bindParam(6, $max_party_size);
        $stmt->bindParam(7, $reservation_advance_days);
        $stmt->bindParam(8, $is_online);

        return $stmt->execute();
    }
}
?>
