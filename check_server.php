<?php
// check_server.php
echo "<h2>Server Configuration Check for Large File Uploads</h2>";
echo "<pre>";

// Check PHP configuration
$checks = [
    'memory_limit' => '512M',
    'post_max_size' => '350M',
    'upload_max_filesize' => '350M',
    'max_execution_time' => 600,
    'max_input_time' => 600,
];

foreach ($checks as $key => $required) {
    $current = ini_get($key);
    $status = ($current == $required || (intval($current) >= intval($required))) ? '✓ OK' : '✗ NEEDS FIX';
    echo str_pad($key, 25) . ": " . str_pad($current, 10) . " [$status]\n";
}

// Check upload directory
echo "\nDirectory Checks:\n";
$uploadDir = __DIR__ . '/uploads/payslips/';
echo "Upload Directory: " . $uploadDir . "\n";
echo "Exists: " . (file_exists($uploadDir) ? 'Yes' : 'No') . "\n";
echo "Writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "\n";

// Check disk space
echo "\nDisk Space:\n";
$free = disk_free_space(__DIR__);
$total = disk_total_space(__DIR__);
echo "Free Space: " . round($free / 1024 / 1024 / 1024, 2) . " GB\n";
echo "Total Space: " . round($total / 1024 / 1024 / 1024, 2) . " GB\n";

// Check PHP error log
echo "\nError Log:\n";
echo "Error Log: " . ini_get('error_log') . "\n";
echo "Display Errors: " . ini_get('display_errors') . "\n";

// Test file upload capabilities
echo "\n--- Test Form ---\n";
echo '</pre>';
?>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="testfile">
    <input type="submit" value="Test Upload">
</form>

<?php
if ($_FILES) {
    echo "<pre>";
    echo "File Upload Test:\n";
    echo "File Name: " . $_FILES['testfile']['name'] . "\n";
    echo "File Size: " . $_FILES['testfile']['size'] . " bytes\n";
    echo "File Type: " . $_FILES['testfile']['type'] . "\n";
    echo "Temp File: " . $_FILES['testfile']['tmp_name'] . "\n";
    echo "Error Code: " . $_FILES['testfile']['error'] . "\n";
    
    // Try to move the file
    $testDir = __DIR__ . '/uploads/test/';
    if (!file_exists($testDir)) mkdir($testDir, 0755, true);
    
    $target = $testDir . 'test_' . time() . '.pdf';
    if (move_uploaded_file($_FILES['testfile']['tmp_name'], $target)) {
        echo "✓ File moved successfully to: " . $target . "\n";
        echo "✓ File size after move: " . filesize($target) . " bytes\n";
        unlink($target); // Clean up
    } else {
        echo "✗ Failed to move file\n";
        print_r(error_get_last());
    }
    echo "</pre>";
}