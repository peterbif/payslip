<?php
session_start();

// Directory setup - CRITICAL FIX
define('APP_ROOT', dirname(__DIR__, 2));  // Goes up 2 levels to payslip-app
define('ADMIN_ROOT', dirname(__DIR__));   // Goes up 1 level to admin


// Debug paths (temporary - remove in production)
// echo "APP_ROOT: " . APP_ROOT . "<br>";
// echo "ADMIN_ROOT: " . ADMIN_ROOT . "<br>";
// echo "Current DIR: " . __DIR__ . "<br>";

// Load Composer autoloader
$autoloadPath = APP_ROOT . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    die("❌ Composer autoloader not found at: $autoloadPath");
}
require_once $autoloadPath;

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'uchibada_payslip_db');
define('DB_USER', 'uchibada_payslip_admin');
define('DB_PASS', 'rt)F&6RC+@N,');

// Base URL
define('BASE_URL', 'https://payslip.uch-ibadan.org.ng');
define('ADMIN_URL', BASE_URL . '/admin');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Custom autoloader for project classes
spl_autoload_register(function ($className) {
    // Convert namespace separators to directory separators
    $classPath = str_replace('\\', DIRECTORY_SEPARATOR, $className);
    
    // Possible locations
    $locations = [
        APP_ROOT . '/classes/' . $classPath . '.php',
        APP_ROOT . '/admin/includes/' . $classPath . '.php',
        APP_ROOT . '/includes/' . $classPath . '.php'
    ];
    
    foreach ($locations as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
    
    // Uncomment for debugging
    // error_log("Class $className not found in: " . print_r($locations, true));
});

// Database class (improved)
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn;

    public function connect() {
        if ($this->conn === null) {
            try {
                $this->conn = new PDO(
                    "mysql:host={$this->host};dbname={$this->db_name}", 
                    $this->username, 
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
                    ]
                );
            } catch(PDOException $e) {
                throw new Exception("Database connection failed: " . $e->getMessage());
            }
        }
        return $this->conn;
    }
      // Prepare a query
      public function prepare($query) {
        return $this->connect()->prepare($query);
    }

    // Execute a query with parameters
    public function execute($stmt) {
        return $stmt->execute();
    }

    // Execute a simple query (e.g., SELECT)
    public function query($query) {
        return $this->connect()->query($query);
    }

    // Fetch all results as an array of objects
    public function resultSet($stmt) {
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Fetch a single result
    public function single($stmt) {
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    // Get the number of affected rows
    public function rowCount($stmt) {
        return $stmt->rowCount();
    }
}

// Helper functions
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Create database connection instance
$database = new Database();
$db = $database->connect();  // This creates the PDO connection