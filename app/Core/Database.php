<?php
// app/Core/Database.php

require_once __DIR__ . '/../Config/config.php';

class Database {
    private $connection;
    private static $instance = null;

    // Private constructor zodat we maar 1 connectie hebben (Singleton pattern)
    private function __construct() {
        try {
            $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

            if ($this->connection->connect_error) {
                throw new Exception("Connection failed: " . $this->connection->connect_error);
            }

            $this->connection->set_charset("utf8mb4");

        } catch (Exception $e) {
            die("Database Fout: " . $e->getMessage());
        }
    }

    // Haal de instantie op
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Haal de ruwe mysqli connectie op
    public function getConnection() {
        return $this->connection;
    }

    // Voer een veilige query uit (Prepared Statement)
    // Voorbeeld: $db->query("SELECT * FROM users WHERE id = ?", [1], 'i');
    public function query($sql, $params = [], $types = "") {
        $stmt = $this->connection->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Query preparation failed: " . $this->connection->error);
        }

        if (!empty($params)) {
            // Als types niet zijn opgegeven, gokken we ze (s = string, i = int)
            if (empty($types)) {
                $types = "";
                foreach ($params as $param) {
                    if (is_int($param)) $types .= "i";
                    elseif (is_float($param)) $types .= "d";
                    else $types .= "s";
                }
            }
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            throw new Exception("Query execution failed: " . $stmt->error);
        }

        return $stmt->get_result(); // Geeft false bij INSERT/UPDATE/DELETE
    }
    
    // Voor INSERT queries: geef het laatste ID terug
    public function lastInsertId() {
        return $this->connection->insert_id;
    }
}