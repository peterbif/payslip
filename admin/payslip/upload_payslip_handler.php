<?php
// upload_payslip_handler.php - Main upload handler (normal OR chunked)
set_time_limit(0);
ini_set('memory_limit', '512M');
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Custom error logging
$log_dir = dirname(__DIR__, 2) . '/logs';
if (!file_exists($log_dir)) mkdir($log_dir, 0755, true);
$log_file = $log_dir . '/upload_handler.log';
ini_set('log_errors', 1);
ini_set('error_log', $log_file);

// ==================== SESSION HANDLING FIX ====================
// config.php already started session, so don't start it again
// Just check if we have a session
session_name('PHPSESSID'); // Make sure we're using the correct session name

// Log session status BEFORE including config
error_log("[" . date('Y-m-d H:i:s') . "] BEFORE config include - Session status: " . session_status() . "\n", 3, $log_file);

// Include config (which will start session)
require_once '../includes/config.php';

// Log session status AFTER including config
error_log("[" . date('Y-m-d H:i:s') . "] AFTER config include - Session status: " . session_status() . 
          ", Session ID: " . (session_id() ?: 'none') . 
          ", Admin ID in session: " . ($_SESSION['admin_id'] ?? 'NOT SET') . "\n", 3, $log_file);

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    error_log("[" . date('Y-m-d H:i:s') . "] Unauthorized - Session data: " . print_r($_SESSION, true) . 
              ", Cookies: " . print_r($_COOKIE, true) . "\n", 3, $log_file);
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized - Please login again']);
    exit;
}

/// Handle both normal and chunked uploads
if (isset($_POST['uploadType']) && $_POST['uploadType'] === 'chunked') {
    // Handle chunked upload request - DON'T include config again!
    require_once 'upload_chunked_fixed.php'; // Use a separate fixed version
    exit;
} else {
    // Handle normal upload
    handleNormalUpload();
}

function handleNormalUpload() {
    global $log_file;
    
    error_log("[" . date('Y-m-d H:i:s') . "] ===== NORMAL UPLOAD STARTED =====\n", 3, $log_file);
    
    try {
        // ==================== VALIDATION ====================
        error_log("[" . date('Y-m-d H:i:s') . "] Step 1: Validating inputs\n", 3, $log_file);
        
        $required = ['year', 'month', 'category', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        if (!isset($_FILES['payslipFile'])) {
            throw new Exception("No file uploaded");
        }

        $file = $_FILES['payslipFile'];
        
        // Log file info for debugging
        error_log("[" . date('Y-m-d H:i:s') . "] File info: " . print_r($file, true) . "\n", 3, $log_file);
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'File size exceeds server limit',
                UPLOAD_ERR_FORM_SIZE => 'File size exceeds form limit',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'PHP extension stopped the file upload'
            ];
            
            $error_msg = isset($upload_errors[$file['error']]) 
                ? $upload_errors[$file['error']] 
                : 'Unknown upload error';
            
            throw new Exception("File upload failed: " . $error_msg);
        }

        // Validate file size (300MB limit)
        if ($file['size'] > 700 * 1024 * 1024) {
            throw new Exception("File size exceeds maximum limit of 700MB");
        }

        // Validate file type
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($fileExt !== 'pdf') {
            throw new Exception("Only PDF files are allowed");
        }

        // Sanitize inputs
        $year = (int)$_POST['year'];
        $month = trim($_POST['month']);
        $categoryId = (int)$_POST['category'];
        $subCategoryId = (int)$_POST['subCategory'];
        
        error_log("[" . date('Y-m-d H:i:s') . "] Step 2: Inputs sanitized - Year: $year, Month: $month, Cat: $categoryId, SubCat: $subCategoryId\n", 3, $log_file);

        // ==================== DATABASE SETUP ====================
        error_log("[" . date('Y-m-d H:i:s') . "] Step 3: Setting up database\n", 3, $log_file);

// Check if config constants are already defined to avoid double inclusion
if (!defined('DB_HOST')) {
    // Use absolute path for config to avoid issues
    $config_path = '/home4/uchibada/public_html/payslip/includes/config.php';
    if (!file_exists($config_path)) {
        // Fallback to relative path
        $config_path = dirname(__DIR__, 2) . '/includes/config.php';
    }
    
    if (!file_exists($config_path)) {
        throw new Exception("Configuration file not found");
    }
    
    require_once $config_path;
    error_log("[" . date('Y-m-d H:i:s') . "] Config file loaded\n", 3, $log_file);
} else {
    error_log("[" . date('Y-m-d H:i:s') . "] Config already loaded (DB_HOST is defined)\n", 3, $log_file);
}
        
        // Create database instance
        try {
            $database = new Database();
            error_log("[" . date('Y-m-d H:i:s') . "] Database instance created\n", 3, $log_file);
            
            $db = $database->connect();
            error_log("[" . date('Y-m-d H:i:s') . "] Database connection established\n", 3, $log_file);
            
            // Test the connection
            $test = $db->query("SELECT 1 as test");
            $result = $test->fetch(PDO::FETCH_OBJ);
            error_log("[" . date('Y-m-d H:i:s') . "] Database test query successful: " . $result->test . "\n", 3, $log_file);
            
        } catch (Exception $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }

        // ==================== DOCUMENT NAME GENERATION ====================
error_log("[" . date('Y-m-d H:i:s') . "] Step 4: Generating document name\n", 3, $log_file);

// Get next document number
try {
    $number_query = "SELECT MAX(CAST(SUBSTRING(Doc_Name, 1, 3) AS UNSIGNED)) as max_num 
                    FROM upload_payslip";
    $number_stmt = $db->prepare($number_query);
    $number_stmt->execute();
    $number_result = $number_stmt->fetch(PDO::FETCH_OBJ);
    
    $next_number = ($number_result->max_num ?? 0) + 1;
    $doc_number = str_pad($next_number, 3, '0', STR_PAD_LEFT);
    
    error_log("[" . date('Y-m-d H:i:s') . "] Next document number: $next_number, Padded: $doc_number\n", 3, $log_file);
    
} catch (Exception $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] Error getting next doc number: " . $e->getMessage() . "\n", 3, $log_file);
    $doc_number = '001'; // Fallback
}

// Generate document name in format: 355OCTOBER2025
$docName = $doc_number . strtoupper($month) . $year;

error_log("[" . date('Y-m-d H:i:s') . "] Generated doc name: $docName\n", 3, $log_file);

        // ==================== DUPLICATE CHECK ====================
        error_log("[" . date('Y-m-d H:i:s') . "] Step 5: Checking for duplicates\n", 3, $log_file);
        
        $check_query = "SELECT COUNT(*) as count FROM upload_payslip 
                       WHERE Doc_Name = :doc_name 
                       AND Year = :year 
                       AND Month = :month
                       AND Cat_Id = :cat_id
                       AND Sub_Cat_Id = :sub_cat_id";
        
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([
            ':doc_name' => $docName,
            ':year' => $year,
            ':month' => $month,
            ':cat_id' => $categoryId,
            ':sub_cat_id' => $subCategoryId
        ]);
        
        $duplicate_result = $check_stmt->fetch(PDO::FETCH_OBJ);
        
        if ($duplicate_result->count > 0) {
            throw new Exception("Payslip with the same month and year already exists");
        }
        
        error_log("[" . date('Y-m-d H:i:s') . "] No duplicates found\n", 3, $log_file);

        // ==================== FILE UPLOAD ====================
        error_log("[" . date('Y-m-d H:i:s') . "] Step 6: Preparing file upload\n", 3, $log_file);
        
        $uploadDir = realpath(__DIR__ . '/../uploads/payslips/') . '/';
        error_log("[" . date('Y-m-d H:i:s') . "] Upload directory: $uploadDir\n", 3, $log_file);
        
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception("Cannot create upload directory. Check permissions.");
            }
            error_log("[" . date('Y-m-d H:i:s') . "] Created upload directory\n", 3, $log_file);
        }
        
        // Check if directory is writable
        if (!is_writable($uploadDir)) {
            throw new Exception("Upload directory is not writable. Permissions: " . substr(sprintf('%o', fileperms($uploadDir)), -4));
        }

        $fileName = $docName . '.pdf';
        $targetPath = $uploadDir . $fileName;
        
        error_log("[" . date('Y-m-d H:i:s') . "] Target path: $targetPath\n", 3, $log_file);

        // Move uploaded file
        error_log("[" . date('Y-m-d H:i:s') . "] Moving uploaded file...\n", 3, $log_file);
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $last_error = error_get_last();
            $error_msg = $last_error ? $last_error['message'] : 'Unknown error';
            throw new Exception("Failed to save file. Error: $error_msg");
        }
        
        error_log("[" . date('Y-m-d H:i:s') . "] File moved successfully. Size: " . round($file['size']/1024/1024, 2) . " MB\n", 3, $log_file);

        // ==================== DATABASE INSERT ====================
        error_log("[" . date('Y-m-d H:i:s') . "] Step 7: Inserting into database\n", 3, $log_file);
        
        // Direct database insert (avoid Payslip class issues)
        $insert_query = "INSERT INTO upload_payslip 
                        (Cat_Id, Sub_Cat_Id, Year, Month, Doc_Upload, Doc_Name) 
             VALUES (:cat_id, :sub_cat_id, :year, :month, :doc_upload, :doc_name)";
        
        try {
            $stmt = $db->prepare($insert_query);
            
            $params = [
                ':cat_id' => $categoryId,
                ':sub_cat_id' => $subCategoryId,
                ':year' => $year,
                ':month' => $month,
                ':doc_upload' => $targetPath,
                ':doc_name' => $docName
            ];
            
            error_log("[" . date('Y-m-d H:i:s') . "] Insert parameters: " . print_r($params, true) . "\n", 3, $log_file);
            
            $result = $stmt->execute($params);
            
            if ($result) {
                $insertId = $db->lastInsertId();
                error_log("[" . date('Y-m-d H:i:s') . "] Database insert SUCCESS! ID: $insertId\n", 3, $log_file);
            } else {
                $errorInfo = $stmt->errorInfo();
                error_log("[" . date('Y-m-d H:i:s') . "] Database insert FAILED. Error: " . print_r($errorInfo, true) . "\n", 3, $log_file);
                throw new Exception("Database insert failed: " . ($errorInfo[2] ?? 'Unknown error'));
            }
            
        } catch (PDOException $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] PDO Exception: " . $e->getMessage() . "\n", 3, $log_file);
            error_log("[" . date('Y-m-d H:i:s') . "] Error Code: " . $e->getCode() . "\n", 3, $log_file);
            
            // Clean up file if database insert failed
            if (file_exists($targetPath)) {
                unlink($targetPath);
                error_log("[" . date('Y-m-d H:i:s') . "] Cleaned up file after database failure\n", 3, $log_file);
            }
            
            throw new Exception("Database error: " . $e->getMessage());
        }

        // ==================== ACTIVITY LOGGING ====================
        error_log("[" . date('Y-m-d H:i:s') . "] Step 8: Logging activity\n", 3, $log_file);
        
        try {
            require_once '../includes/ActivityLogger.php';
            $logger = new ActivityLogger();
            $logger->logOperation(
                $_SESSION['admin_id'],
                $_SESSION['username'],
                $_SESSION['admin_level'],
                'upload_payslip',
                [
                    'file_name' => $fileName,
                    'month' => $month,
                    'year' => $year,
                    'category_id' => $categoryId,
                    'subcategory_id' => $subCategoryId,
                    'file_size' => round($file['size'] / 1024 / 1024, 2) . 'MB'
                ]
            );
            error_log("[" . date('Y-m-d H:i:s') . "] Activity logged successfully\n", 3, $log_file);
        } catch (Exception $e) {
            // Don't fail the whole upload if activity logging fails
            error_log("[" . date('Y-m-d H:i:s') . "] Activity logging failed (non-critical): " . $e->getMessage() . "\n", 3, $log_file);
        }

        // ==================== SUCCESS RESPONSE ====================
        error_log("[" . date('Y-m-d H:i:s') . "] ===== UPLOAD COMPLETED SUCCESSFULLY =====\n", 3, $log_file);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Payslip uploaded successfully!',
            'file_name' => $fileName,
            'doc_name' => $docName,
            'file_size' => round($file['size'] / 1024 / 1024, 2) . 'MB',
            'insert_id' => $insertId ?? null
        ]);

    } catch (Exception $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] ===== UPLOAD FAILED =====\n", 3, $log_file);
        error_log("[" . date('Y-m-d H:i:s') . "] Error: " . $e->getMessage() . "\n", 3, $log_file);
        error_log("[" . date('Y-m-d H:i:s') . "] Stack trace: " . $e->getTraceAsString() . "\n", 3, $log_file);
        
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
}
?>