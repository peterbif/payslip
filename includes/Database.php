<?php
// includes/Database.php

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "patientrecords";
    public $conn;

    public function __construct() {
        // Set the default timezone
        date_default_timezone_set('Africa/Lagos');

        // Initialize the database connection
        $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
    }

    // Expose the MySQLi connection object
    public function getConnection() {
        return $this->conn;
    }
}
?>