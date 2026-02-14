<?php
// upload_chunked.php - ROBUST VERSION
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Increase limits for large files
ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '60M');
ini_set('max_execution_time', 600);
ini_set('memory_limit', '512M');
ini_set('max_input_time', 600);

// Create log directory if it doesn't exist
$log_dir = dirname(__DIR__, 2) . '/logs';
if (!file_exists($log_dir)) {
    @mkdir($log_dir, 0755, true);
}

$log_file = $log_dir . '/chunk_upload_' . date('Y-m-d') . '.log';

function log_message($msg) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $msg\n", FILE_APPEND);
}

// ==================== SESSION HANDLING ====================
// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

log_message("Session status: " . session_status() . ", Session ID: " . session_id());

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    log_message("Unauthorized - Session data: " . print_r($_SESSION, true));
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized - Please login again']);
    exit;
}

log_message("User authenticated: " . $_SESSION['admin_id'] . " - " . ($_SESSION['username'] ?? 'Unknown'));

// Handle chunk upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['chunk'])) {
    handle_chunk_upload();
    exit;
}

// Handle finalization
if (isset($_POST['action']) && $_POST['action'] === 'finalize') {
    handle_finalization();
    exit;
}

// Invalid request
http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
exit;

// ==================== CHUNK UPLOAD HANDLER ====================
function handle_chunk_upload() {
    log_message("Chunk upload request");
    
    // Validate required parameters
    $required = ['chunkIndex', 'totalChunks', 'uploadId', 'originalName'];
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            log_message("Missing parameter: $field");
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => "Missing parameter: $field"]);
            exit;
        }
    }
    
    if ($_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
        $error_msg = get_upload_error($_FILES['chunk']['error']);
        log_message("File upload error: $error_msg");
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $error_msg]);
        exit;
    }
    
    $chunk_index = (int)$_POST['chunkIndex'];
    $upload_id = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['uploadId']);
    
    // Create chunk directory
    $chunk_dir = dirname(__DIR__, 2) . '/admin/uploads/chunks/' . $upload_id . '/';
    if (!file_exists($chunk_dir)) {
        if (!@mkdir($chunk_dir, 0755, true)) {
            log_message("Failed to create chunk directory: $chunk_dir");
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Server error: cannot create directory']);
            exit;
        }
    }
    
    // Save chunk
    $chunk_filename = sprintf('chunk_%05d.tmp', $chunk_index);
    $chunk_path = $chunk_dir . $chunk_filename;
    
    if (move_uploaded_file($_FILES['chunk']['tmp_name'], $chunk_path)) {
        log_message("Chunk $chunk_index saved: " . basename($chunk_path));
        echo json_encode([
            'status' => 'success',
            'chunk_index' => $chunk_index,
            'message' => 'Chunk uploaded successfully'
        ]);
    } else {
        log_message("Failed to save chunk $chunk_index");
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to save chunk']);
    }
    exit;
}

// ==================== FINALIZATION HANDLER ====================
function handle_finalization() {
    log_message("Finalization request started");
    
    try {
        // Validate required parameters
        $required = ['uploadId', 'totalChunks', 'originalName', 'year', 'month', 'category', 'subCategory'];
        foreach ($required as $field) {
            if (!isset($_POST[$field]) || $_POST[$field] === '') {
                throw new Exception("Missing required field: $field");
            }
        }
        
        $upload_id = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['uploadId']);
        $total_chunks = (int)$_POST['totalChunks'];
        $original_name = $_POST['originalName'];
        
        log_message("Processing upload ID: $upload_id, Total chunks: $total_chunks");
        
        // Find and assemble chunks
        $chunk_dir = dirname(__DIR__, 2) . '/admin/uploads/chunks/' . $upload_id . '/';
        if (!is_dir($chunk_dir)) {
            throw new Exception("Upload session expired or not found");
        }
        
        // Get all chunk files
        $chunk_files = glob($chunk_dir . 'chunk_*.tmp');
        if (count($chunk_files) === 0) {
            throw new Exception("No chunk files found");
        }
        
        // Sort chunks numerically
        natsort($chunk_files);
        $chunk_files = array_values($chunk_files);
        
        log_message("Found " . count($chunk_files) . " chunk files");
        
        // Verify we have all chunks
        if (count($chunk_files) !== $total_chunks) {
            throw new Exception("Chunk count mismatch. Expected: $total_chunks, Found: " . count($chunk_files));
        }
        
        // Create final filename
        $safe_name = preg_replace('/[^a-zA-Z0-9\._-]/', '_', $original_name);
        $timestamp = date('Ymd_His');
        $final_filename = 'payslip_' . $timestamp . '_' . $safe_name;
        $final_dir = dirname(__DIR__, 2) . '/admin/uploads/payslips/';
        
        // Create payslips directory if it doesn't exist
        if (!is_dir($final_dir)) {
            if (!@mkdir($final_dir, 0755, true)) {
                throw new Exception("Cannot create payslips directory");
            }
        }
        
        $final_path = $final_dir . $final_filename;
        
        log_message("Assembling file to: $final_path");
        
        // Assemble chunks
        $final_handle = fopen($final_path, 'wb');
        if (!$final_handle) {
            throw new Exception("Cannot create final file");
        }
        
        $total_size = 0;
        foreach ($chunk_files as $index => $chunk_path) {
            $chunk_handle = fopen($chunk_path, 'rb');
            if (!$chunk_handle) {
                fclose($final_handle);
                throw new Exception("Cannot read chunk file: " . basename($chunk_path));
            }
            
            stream_copy_to_stream($chunk_handle, $final_handle);
            fclose($chunk_handle);
            
            $total_size += filesize($chunk_path);
            
            // Delete chunk
            unlink($chunk_path);
        }
        fclose($final_handle);
        
        // Remove empty chunk directory
        @rmdir($chunk_dir);
        
        log_message("File assembled successfully. Size: " . round($total_size/1024/1024, 2) . " MB");
        
        // Insert into database
        $db_result = insert_into_database($_POST, $final_path);
        
        if ($db_result === false) {
            // Database failed, but file was saved
            log_message("Database insert failed, but file was saved: $final_path");
            $message = "File uploaded but database insert failed. File saved as backup.";
            $doc_name = 'ERROR_' . $timestamp;
        } else {
            log_message("Database insert successful");
            $message = "Payslip uploaded successfully!";
            $doc_name = $db_result;
        }
        
        // Return success response
        echo json_encode([
            'status' => 'success',
            'message' => $message,
            'doc_name' => $doc_name,
            'file_name' => $final_filename,
            'file_size' => round($total_size/1024/1024, 2) . ' MB',
            'file_path' => $final_path
        ]);
        
    } catch (Exception $e) {
        log_message("Finalization error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Upload failed: ' . $e->getMessage()
        ]);
    }
    exit;
}

// ==================== DATABASE INSERT FUNCTION ====================
function insert_into_database($post_data, $file_path) {
    log_message("Attempting database insert...");
    
    try {
        // Load config without session_start
        $config_path = '/home4/uchibada/public_html/payslip/includes/config.php';
        if (!file_exists($config_path)) {
            // Try alternative path
            $config_path = dirname(__DIR__, 2) . '/includes/config.php';
            if (!file_exists($config_path)) {
                log_message("Config file not found");
                return false;
            }
        }
        
        // Temporarily disable session autostart
        $original_session_auto_start = ini_get('session.auto_start');
        ini_set('session.auto_start', '0');
        
        require_once $config_path;
        log_message("Config file loaded");
        
        // Restore original setting
        ini_set('session.auto_start', $original_session_auto_start);
        
        // Check if Database class exists
        if (!class_exists('Database')) {
            log_message("Database class not found in config");
            return false;
        }
        
        // Create database connection
        $database = new Database();
        $db = $database->connect();
        log_message("Database connection established");
        
        // Generate document name (simplified version)
        $month_short = strtoupper(substr($post_data['month'], 0, 3));
        $doc_name = $month_short . $post_data['year'] . '_' . date('dmY_His');
        log_message("Generated doc name: $doc_name");
        
        // Check for duplicates
        $check_query = "SELECT COUNT(*) as count FROM upload_payslip 
                       WHERE Doc_Name = :doc_name 
                       AND Year = :year 
                       AND Month = :month
                       AND Cat_Id = :cat_id
                       AND Sub_Cat_Id = :sub_cat_id";
        
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([
            ':doc_name' => $doc_name,
            ':year' => (int)$post_data['year'],
            ':month' => $post_data['month'],
            ':cat_id' => (int)$post_data['category'],
            ':sub_cat_id' => (int)$post_data['subCategory']
        ]);
        
        $result = $check_stmt->fetch(PDO::FETCH_OBJ);
        
        if ($result->count > 0) {
            log_message("Duplicate payslip found, skipping insert");
            return $doc_name; // Return doc_name but don't insert
        }
        
        // Insert new record
        $insert_query = "INSERT INTO upload_payslip 
                        (Cat_Id, Sub_Cat_Id, Year, Month, Doc_Upload, Doc_Name, Upload_Date) 
                        VALUES (:cat_id, :sub_cat_id, :year, :month, :doc_upload, :doc_name, NOW())";
        
        $insert_stmt = $db->prepare($insert_query);
        $success = $insert_stmt->execute([
            ':cat_id' => (int)$post_data['category'],
            ':sub_cat_id' => (int)$post_data['subCategory'],
            ':year' => (int)$post_data['year'],
            ':month' => $post_data['month'],
            ':doc_upload' => $file_path,
            ':doc_name' => $doc_name
        ]);
        
        if ($success) {
            $insert_id = $db->lastInsertId();
            log_message("Database insert successful, ID: $insert_id");
            
            return $doc_name;
        } else {
            log_message("Database insert failed");
            return false;
        }
        
    } catch (Exception $e) {
        log_message("Database error: " . $e->getMessage());
        return false;
    }
}

// ==================== HELPER FUNCTIONS ====================
function get_upload_error($error_code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File size exceeds server limit',
        UPLOAD_ERR_FORM_SIZE => 'File size exceeds form limit',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'PHP extension stopped the file upload'
    ];
    
    return isset($errors[$error_code]) ? $errors[$error_code] : 'Unknown upload error';
}

// ==================== ERROR HANDLER ====================
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        global $log_file;
        $timestamp = date('Y-m-d H:i:s');
        $error_msg = "[$timestamp] FATAL ERROR: {$error['message']} in {$error['file']} on line {$error['line']}\n";
        
        if ($log_file) {
            file_put_contents($log_file, $error_msg, FILE_APPEND);
        }
        
        // Send JSON response even on fatal error
        if (!headers_sent()) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error occurred. Please try again.'
            ]);
        }
    }
});
?>