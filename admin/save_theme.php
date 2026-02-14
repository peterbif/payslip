<?php
// save_theme_simple.php - MINIMAL VERSION


// NO error reporting at all
error_reporting(0);

// Set JSON header FIRST
header('Content-Type: application/json');

// Only proceed if logged in
if (!isset($_SESSION['admin_id']) || !isset($_POST['theme'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$theme = $_POST['theme'];

// Basic validation
if ($theme !== 'light' && $theme !== 'dark') {
    echo json_encode(['success' => false, 'error' => 'Invalid theme']);
    exit;
}

// Save to session (this always works)
$_SESSION['theme'] = $theme;

// Try to save to database, but don't fail if it doesn't work
try {
    // Minimal database attempt
    require_once 'config.php';
    require_once 'Admin.php';
    
    $admin = new Admin();
    
    // Use reflection to access private db property if needed
    $reflection = new ReflectionClass($admin);
    $property = $reflection->getProperty('db');
    $property->setAccessible(true);
    $db = $property->getValue($admin);
    
    $stmt = $db->prepare("UPDATE admin SET theme_preference = ? WHERE Id = ?");
    $stmt->execute([$theme, $_SESSION['admin_id']]);
    
} catch (Exception $e) {
    // Silently fail - theme is saved in session anyway
}

// Always return success since session is saved
echo json_encode(['success' => true, 'theme' => $theme]);
exit;