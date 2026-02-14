<?php
 session_start();

// Directory setup - CRITICAL FIX
define('APP_ROOT', dirname(__DIR__, 2));  // Goes up 2 levels to payslip-app
define('ADMIN_ROOT', dirname(__DIR__));   // Goes up 1 level to admin

define('ADMIN_BASE_URL', '/payslip/admin/');
// Debug paths (temporary - remove in production)
// echo "APP_ROOT: " . APP_ROOT . "<br>";
// echo "ADMIN_ROOT: " . ADMIN_ROOT . "<br>";
// echo "Current DIR: " . __DIR__ . "<br>";

// Load Composer autoloader
$autoloadPath = APP_ROOT . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    die("Composer autoloader not found at: $autoloadPath");
}
require_once $autoloadPath;

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'payslip');
define('DB_USER', 'peterbif');
define('DB_PASS', 'Pe12te34@r');

// ==================================================================
// ERROR LOGGING CONFIGURATION - Add this after database connection
// ==================================================================

// Define a custom error log path for the subdomain
$log_dir = APP_ROOT . '/logs';
if (!file_exists($log_dir)) {
    mkdir($log_dir, 0755, true);
}

$error_log_file = $log_dir . '/php_errors.log';

// Configure PHP error logging
ini_set('log_errors', 1);
ini_set('error_log', $error_log_file);
ini_set('display_errors', 0); // Set to 0 for production, 1 for debugging
error_reporting(E_ALL);

// Custom error handler for better logging
set_error_handler(function($errno, $errstr, $errfile, $errline) use ($error_log_file) {
    $error_types = [
        E_ERROR => 'ERROR',
        E_WARNING => 'WARNING',
        E_PARSE => 'PARSE ERROR',
        E_NOTICE => 'NOTICE',
        E_USER_ERROR => 'USER ERROR',
        E_USER_WARNING => 'USER WARNING',
        E_USER_NOTICE => 'USER NOTICE',
        E_STRICT => 'STRICT',
        E_RECOVERABLE_ERROR => 'RECOVERABLE ERROR',
        E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER DEPRECATED',
        E_ALL => 'ALL'
    ];
    
    $error_type = isset($error_types[$errno]) ? $error_types[$errno] : "UNKNOWN ($errno)";
    
    $message = sprintf("[%s] %s: %s in %s on line %d\n",
        date('Y-m-d H:i:s'),
        $error_type,
        $errstr,
        $errfile,
        $errline
    );
    
    error_log($message, 3, $error_log_file);
    
    // Also log to default error log
    error_log($message);
    
    // Return false to continue with normal error handling
    return false;
});

// Shutdown function to catch fatal errors
register_shutdown_function(function() use ($error_log_file) {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $message = sprintf("[%s] FATAL ERROR: %s in %s on line %d\n",
            date('Y-m-d H:i:s'),
            $error['message'],
            $error['file'],
            $error['line']
        );
        error_log($message, 3, $error_log_file);
    }
});

// Log startup information
error_log("\n" . str_repeat("=", 80) . "\n", 3, $error_log_file);
error_log("[".date('Y-m-d H:i:s')."] Application started - Subdomain: payslip.uch-ibadan.org.ng\n", 3, $error_log_file);
error_log("PHP Version: " . phpversion() . "\n", 3, $error_log_file);
error_log("Memory Limit: " . ini_get('memory_limit') . "\n", 3, $error_log_file);
error_log("Post Max Size: " . ini_get('post_max_size') . "\n", 3, $error_log_file);
error_log("Upload Max Filesize: " . ini_get('upload_max_filesize') . "\n", 3, $error_log_file);
error_log("Max Input Time: " . ini_get('max_input_time') . "\n", 3, $error_log_file);
error_log("Max Execution Time: " . ini_get('max_execution_time') . "\n", 3, $error_log_file);
error_log("Upload Tmp Dir: " . ini_get('upload_tmp_dir') . "\n", 3, $error_log_file);
error_log(str_repeat("=", 80) . "\n", 3, $error_log_file);

// Base URL
define('BASE_URL', 'localhost/payslip');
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