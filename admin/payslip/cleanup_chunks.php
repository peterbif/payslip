<?php
// cleanup_chunks.php - Cron job for cleaning old chunks
$log_dir = __DIR__ . '/logs';
if (!file_exists($log_dir)) {
    @mkdir($log_dir, 0755, true);
}

$log_file = $log_dir . '/chunk_cleanup_' . date('Y-m-d') . '.log';

function log_cleanup($msg) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $msg\n", FILE_APPEND);
    echo $msg . "\n";
}

log_cleanup("Starting chunk cleanup...");

// Clean chunks older than 1 hour
$chunks_base_dir = __DIR__ . '/admin/uploads/chunks/';

if (!is_dir($chunks_base_dir)) {
    log_cleanup("Chunks directory does not exist: $chunks_base_dir");
    exit;
}

$deleted_count = 0;
$now = time();
$max_age = 1 * 3600; // 1 hour

// Get all upload directories
$upload_dirs = glob($chunks_base_dir . 'upload_*', GLOB_ONLYDIR);

log_cleanup("Found " . count($upload_dirs) . " upload directories");

foreach ($upload_dirs as $upload_dir) {
    // Check directory modification time
    if (filemtime($upload_dir)) {
        $dir_age = $now - filemtime($upload_dir);
        
        if ($dir_age > $max_age) {
            // Directory is old, delete all chunks inside
            $chunk_files = glob($upload_dir . '/*.tmp');
            
            foreach ($chunk_files as $chunk_file) {
                if (unlink($chunk_file)) {
                    $deleted_count++;
                }
            }
            
            // Remove the empty directory
            @rmdir($upload_dir);
            
            log_cleanup("Cleaned up: " . basename($upload_dir) . " (" . count($chunk_files) . " files)");
        }
    }
}

log_cleanup("Cleanup complete. Deleted $deleted_count chunk files.");