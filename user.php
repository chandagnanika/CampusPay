<?php
// User.php - User class for authentication using MySQLi

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $email;
    public $password;
    public $role;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Signup method
    public function signup() {
        // Check if user exists
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = ? OR username = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $this->email, $this->username);
        $stmt->execute();
        $stmt->store_result();

        if($stmt->num_rows > 0) {
            return false; // User already exists
        }

        // Insert new user
        $query = "INSERT INTO " . $this->table_name . " (username, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);

        $stmt->bind_param("ssss", $this->username, $this->email, $hashed_password, $this->role);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Login method
    public function login() {
        $query = "SELECT id, username, email, password, role FROM " . $this->table_name . " 
                  WHERE username = ? OR email = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ss", $this->username, $this->username);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if(password_verify($this->password, $row['password'])) {
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->email = $row['email'];
                $this->role = $row['role'];
                return true;
            }
        }
        return false;
    }

    // Get student profile
    public function getStudentProfile() {
        $query = "SELECT s.*, u.email FROM students s 
                  JOIN users u ON s.user_id = u.id 
                  WHERE s.user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Check if user has student profile
    public function isStudent() {
        $profile = $this->getStudentProfile();
        return !empty($profile);
    }

    // Check if user is admin
    public function isAdmin() {
        return $this->role === 'admin';
    }
}
?>
