<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// db.php - Database Connection File for CampusPay
// Save this file in your project root or config folder

class Database {
    private $host = "localhost";
    private $username = "root";  // Default XAMPP username
    private $password = "";      // Default XAMPP password (empty)
    private $database = "auth_system"; // Your database name
    private $conn;
    
    // Constructor - Establish connection
    public function __construct() {
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
            
            // Check connection
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            // Set charset to UTF-8
            $this->conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            // Log error and show user-friendly message
            error_log("Database Connection Error: " . $e->getMessage());
            $this->handleError("Database connection error. Please try again later.");
        }
    }
    
    // Get connection instance
    public function getConnection() {
        return $this->conn;
    }
    
    // Execute query (for SELECT statements)
    public function executeQuery($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("SQL Prepare failed: " . $this->conn->error);
            }
            
            if (!empty($params)) {
                $types = str_repeat('s', count($params)); // All strings by default
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            return false;
        }
    }
    
    // Execute update (for INSERT, UPDATE, DELETE)
    public function executeUpdate($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("SQL Prepare failed: " . $this->conn->error);
            }
            
            if (!empty($params)) {
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) $types .= 'i';
                    elseif (is_double($param)) $types .= 'd';
                    else $types .= 's';
                }
                $stmt->bind_param($types, ...$params);
            }
            
            $success = $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            
            return $affectedRows;
            
        } catch (Exception $e) {
            error_log("Update Error: " . $e->getMessage() . " | SQL: " . $sql);
            return false;
        }
    }
    
    // Get last insert ID
    public function getLastInsertId() {
        return $this->conn->insert_id;
    }
    
    // Escape string to prevent SQL injection
    public function escapeString($string) {
        return $this->conn->real_escape_string($string);
    }
    
    // Begin transaction
    public function beginTransaction() {
        $this->conn->begin_transaction();
    }
    
    // Commit transaction
    public function commit() {
        $this->conn->commit();
    }
    
    // Rollback transaction
    public function rollback() {
        $this->conn->rollback();
    }
    
    // Check if connection is alive
    public function ping() {
        return $this->conn->ping();
    }
    
    // Close connection
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    // Error handler
    private function handleError($message) {
        // In development mode, show detailed error
        if ($_SERVER['SERVER_NAME'] == 'localhost' || $_SERVER['SERVER_NAME'] == '127.0.0.1') {
            die("Database Error: " . $message);
        } else {
            // In production, log error and show generic message
            error_log("Database Error: " . $message);
            die("A system error occurred. Please contact administrator.");
        }
    }
}

// Create a global database instance (optional)
$database = new Database();
$db = $database->getConnection();
// Alternative: Simple procedural connection (if you prefer)
function getDBConnection() {
    static $db = null;
    
    if ($db === null) {
        $db = new mysqli("localhost", "root", "", "auth_system");
        if ($db->connect_error) {
            die("Connection failed: " . $db->connect_error);
        }
        
        $db->set_charset("utf8mb4");
    }
    
    return $db;
}

// Test connection (comment out in production)
 try {
     $testConn = getDBConnection();
     if ($testConn) {
         echo "Database connected successfully!";
     }
 } catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage();
 }

?>