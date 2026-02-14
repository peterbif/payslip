<?php
// upload_chunked_fixed.php - WITH CLEANUP FUNCTIONALITY
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Increase limits for large files
ini_set('upload_max_filesize', '700M');
ini_set('post_max_size', '700M');
ini_set('max_execution_time', 600);
ini_set('memory_limit', '512M');
ini_set('max_input_time', 600);

// Create log directory if it doesn't exist
$log_dir = dirname(__DIR__, 2) . '/logs';
if (!file_exists($log_dir)) {
    @mkdir($log_dir, 0755, true);
}

$log_file = $log_dir . '/chunk_upload_fixed_' . date('Y-m-d') . '.log';

function log_message($msg) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $msg\n", FILE_APPEND);
}

// ==================== CLEANUP FUNCTIONS ====================
function cleanup_old_chunks($hours = 1) {
    $chunks_base_dir = dirname(__DIR__, 2) . '/admin/uploads/chunks/';
    
    if (!is_dir($chunks_base_dir)) {
        log_message("Cleanup: Chunks directory does not exist");
        return 0;
    }
    
    $deleted_count = 0;
    $now = time();
    $max_age = $hours * 3600; // Convert hours to seconds
    
    log_message("Cleanup: Starting cleanup of chunks older than $hours hour(s)");
    
    // Get all upload directories
    $upload_dirs = glob($chunks_base_dir . 'upload_*', GLOB_ONLYDIR);
    
    foreach ($upload_dirs as $upload_dir) {
        // Check if directory is old
        $dir_mtime = filemtime($upload_dir);
        $dir_age = $now - $dir_mtime;
        
        if ($dir_age > $max_age) {
            // Directory is old, delete all chunks inside
            log_message("Cleanup: Removing old upload directory: " . basename($upload_dir));
            $chunk_files = glob($upload_dir . '/*.tmp');
            
            foreach ($chunk_files as $chunk_file) {
                if (unlink($chunk_file)) {
                    $deleted_count++;
                }
            }
            
            // Remove the empty directory
            @rmdir($upload_dir);
            log_message("Cleanup: Removed directory: " . basename($upload_dir));
        }
    }
    
    // Also clean orphaned chunk files (just in case)
    $orphaned_files = glob($chunks_base_dir . '*.tmp');
    foreach ($orphaned_files as $file) {
        if (is_file($file) && ($now - filemtime($file)) > $max_age) {
            if (unlink($file)) {
                $deleted_count++;
            }
        }
    }
    
    log_message("Cleanup: Deleted $deleted_count old chunk files");
    return $deleted_count;
}

function cleanup_specific_upload($upload_id) {
    $upload_dir = dirname(__DIR__, 2) . '/admin/uploads/chunks/' . $upload_id . '/';
    
    if (!is_dir($upload_dir)) {
        log_message("Cleanup specific: Directory not found for upload ID: $upload_id");
        return 0;
    }
    
    $deleted_count = 0;
    $chunk_files = glob($upload_dir . '/*.tmp');
    
    log_message("Cleanup specific: Removing chunks for upload ID: $upload_id");
    
    foreach ($chunk_files as $chunk_file) {
        if (unlink($chunk_file)) {
            $deleted_count++;
        }
    }
    
    // Remove the empty directory
    @rmdir($upload_dir);
    
    log_message("Cleanup specific: Removed $deleted_count chunks for upload ID: $upload_id");
    return $deleted_count;
}

// Run cleanup on every request for chunks older than 6 hours (optional)
cleanup_old_chunks(6);

// ==================== SESSION HANDLING ====================
session_start();
log_message("Session status: " . session_status() . ", Session ID: " . session_id());

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    log_message("Unauthorized - Session data: " . print_r($_SESSION, true));
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized - Please login again']);
    exit;
}

log_message("User authenticated: " . $_SESSION['admin_id'] . " - " . ($_SESSION['username'] ?? 'Unknown'));

// ==================== HANDLE CLEANUP REQUEST ====================
if (isset($_GET['action']) && $_GET['action'] === 'cleanup') {
    $hours = isset($_GET['hours']) ? (int)$_GET['hours'] : 1;
    $upload_id = $_GET['upload_id'] ?? null;
    
    if ($upload_id) {
        // Cleanup specific upload
        $deleted = cleanup_specific_upload($upload_id);
        echo json_encode([
            'status' => 'success',
            'message' => "Cleaned up $deleted chunks for upload ID: $upload_id"
        ]);
    } else {
        // Cleanup all old chunks
        $deleted = cleanup_old_chunks($hours);
        echo json_encode([
            'status' => 'success', 
            'message' => "Cleaned up $deleted old chunk files (older than $hours hour(s))"
        ]);
    }
    exit;
}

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

// Handle abort request
if (isset($_POST['action']) && $_POST['action'] === 'abort') {
    $upload_id = $_POST['uploadId'] ?? '';
    if ($upload_id) {
        $deleted = cleanup_specific_upload($upload_id);
        echo json_encode([
            'status' => 'success',
            'message' => "Aborted and cleaned up upload ID: $upload_id"
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing upload ID']);
    }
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
        
        // ==================== DOCUMENT NAME GENERATION ====================
        // First, get next document number from database
        $db = connect_to_database_directly();
        
        // Get next document number
        $number_query = "SELECT MAX(CAST(SUBSTRING(Doc_Name, 1, 3) AS UNSIGNED)) as max_num 
                        FROM upload_payslip";
        $number_stmt = $db->prepare($number_query);
        $number_stmt->execute();
        $number_result = $number_stmt->fetch(PDO::FETCH_OBJ);
        
        $next_number = ($number_result->max_num ?? 0) + 1;
        $doc_number = str_pad($next_number, 3, '0', STR_PAD_LEFT);
        
        log_message("Next document number: $next_number, Padded: $doc_number");
        
        // Generate document name: 001OCTOBER2025
        $doc_name = $doc_number . strtoupper($_POST['month']) . $_POST['year'];
        log_message("Generated doc name: $doc_name");
        
        // Create final filename
        $final_filename = $doc_name . '.pdf';  // Changed from timestamp-based name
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
            
            // Delete chunk immediately after merging
            if (!unlink($chunk_path)) {
                log_message("Warning: Could not delete chunk: " . basename($chunk_path));
            }
        }
        fclose($final_handle);
        
        // Remove empty chunk directory
        if (count(glob($chunk_dir . '/*')) === 0) {
            if (!rmdir($chunk_dir)) {
                log_message("Warning: Could not remove empty chunk directory: $chunk_dir");
            }
        }
        
        log_message("File assembled successfully. Size: " . round($total_size/1024/1024, 2) . " MB");
        
        // ==================== DATABASE INSERT ====================
        log_message("Inserting into database...");
        
        // Check for duplicates
        $check_query = "SELECT COUNT(*) as count FROM upload_payslip 
                       WHERE Cat_Id = :cat_id 
                       AND Sub_Cat_Id = :sub_cat_id
                       AND Year = :year 
                       AND Month = :month";
        
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([
            ':cat_id' => (int)$_POST['category'],
            ':sub_cat_id' => (int)$_POST['subCategory'],
            ':year' => (int)$_POST['year'],
            ':month' => $_POST['month']
        ]);
        
        $result = $check_stmt->fetch(PDO::FETCH_OBJ);
        
        if ($result->count > 0) {
            log_message("Duplicate payslip found, but file was saved: $final_path");
            $message = "A payslip for " . $_POST['month'] . " " . $_POST['year'] . " already exists. File saved as backup.";
        } else {
            // Insert new record
            $insert_query = "INSERT INTO upload_payslip 
                            (Cat_Id, Sub_Cat_Id, Year, Month, Doc_Upload, Doc_Name) 
             VALUES (:cat_id, :sub_cat_id, :year, :month, :doc_upload, :doc_name)";
            $insert_stmt = $db->prepare($insert_query);
            $success = $insert_stmt->execute([
                ':cat_id' => (int)$_POST['category'],
                ':sub_cat_id' => (int)$_POST['subCategory'],
                ':year' => (int)$_POST['year'],
                ':month' => $_POST['month'],
                ':doc_upload' => $final_path,
                ':doc_name' => $doc_name
            ]);
            
            if ($success) {
                $insert_id = $db->lastInsertId();
                log_message("Database insert successful, ID: $insert_id");
                $message = "Payslip uploaded successfully!";
            } else {
                $error_info = $insert_stmt->errorInfo();
                log_message("Database insert failed. Error: " . print_r($error_info, true));
                $message = "File uploaded but database insert failed.";
            }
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
        
        // Clean up any partial chunks on error
        if (isset($upload_id)) {
            cleanup_specific_upload($upload_id);
        }
        
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Upload failed: ' . $e->getMessage()
        ]);
    }
    exit;
}

// ==================== DIRECT DATABASE CONNECTION ====================
function connect_to_database_directly() {
    try {
        $host = 'localhost';
        $dbname = 'uchibada_payslip_db';
        $username = 'root';
        $password = '';
        
        $db = new PDO(
            "mysql:host={$host};dbname={$dbname}", 
            $username, 
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
            ]
        );
        
        log_message("Direct database connection established");
        return $db;
        
    } catch (PDOException $e) {
        throw new Exception("Database connection failed: " . $e->getMessage());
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
?>