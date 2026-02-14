<?php
require __DIR__ . '/config.php';

echo "<h2>Configuration Test</h2>";

// Test database connection
try {
    $db = new Database();
    $conn = $db->connect();
    echo "✅ Database connected successfully<br>";
    
    // Test query
    $stmt = $conn->query("SELECT 1 AS test");
    $result = $stmt->fetch();
    echo "✅ Database test query: " . $result->test . "<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test PDF libraries
if (class_exists('Smalot\PdfParser\Parser')) {
    echo "✅ PDF Parser loaded<br>";
} else {
    echo "❌ PDF Parser missing<br>";
}

if (class_exists('FPDF')) {
    $fpdf = new FPDF();
    echo "✅ FPDF working (Version: ".FPDF_VERSION.")<br>";
} else {
    echo "❌ FPDF still missing<br>";
}

// Test FPDI
if (class_exists('setasign\Fpdi\Fpdi')) {
    $pdf = new \setasign\Fpdi\Fpdi();
    echo "✅ FPDI working with FPDF<br>";
}
else {
    echo "❌ FPDI still missing<br>";
}