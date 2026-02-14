<?php
require_once '../includes/config.php';
require_once '../includes/Staff.php';
require_once '../../vendor/autoload.php'; // Adjust path if needed

use PhpOffice\PhpSpreadsheet\IOFactory;

header('Content-Type: application/json');

// Debug mode (disable in production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// Auth check
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check POST + file
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['excelFile'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request method or no file uploaded']);
    exit;
}

$file = $_FILES['excelFile'];
$allowedExts = ['xls', 'xlsx'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);

if (!in_array($ext, $allowedExts)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload an Excel file']);
    exit;
}

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File upload error: ' . $file['error']]);
    exit;
}

try {
    $spreadsheet = IOFactory::load($file['tmp_name']);
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();

    if (count($rows) <= 1) {
        throw new Exception('Excel file contains no data rows');
    }

    $headers = array_shift($rows); // remove header row
    $expectedColumns = ['Id', 'IppisNo', 'FullName', 'Surname', 'FirstName', 'MiddleName', 'Department', 'Email', 'Status'];

    if (count($headers) < count($expectedColumns)) {
        throw new Exception('Excel file missing required columns');
    }

    $staff = new Staff();
    $imported = 0;
    $skipped = 0;
    $errors = [];

    foreach ($rows as $rowIndex => $row) {
        try {
            if (empty(array_filter($row))) continue;

            $data = [
                'Id' => $row[0] ?? null,
                'IppisNo' => $row[1] ?? '',
                'FullName' => $row[2] ?? '',
                'Surname' => $row[3] ?? '',
                'FirstName' => $row[4] ?? '',
                'MiddleName' => $row[5] ?? '',
                'Department' => $row[6] ?? '',
                'Email' => $row[7] ?? '',
                'Status' => $row[8] ?? 'Active',
                'Password' => password_hash($row[1] ?? 'default', PASSWORD_DEFAULT)
            ];

            if (empty($data['IppisNo'])) {
                throw new Exception('IPPIS number is required');
            }

            if (empty($data['FirstName']) || empty($data['Surname'])) {
                throw new Exception('First name and surname are required');
            }

            $result = $staff->addStaff(
                $data['IppisNo'],
                $data['FirstName'],
                $data['MiddleName'],
                $data['Surname'],
                $data['Department'],
                $data['Email'],
                $data['Status'],
                $data['Password'],
                $data['Id']
            );

            if ($result === true) {
                $imported++;
            } elseif ($result === "duplicate") {
                $skipped++;
                $errors[] = "Row " . ($rowIndex + 2) . ": Duplicate entry (IPPIS: {$data['IppisNo']})";
            } else {
                throw new Exception("Unknown error adding staff");
            }

        } catch (Exception $e) {
            $skipped++;
            $errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
        }
    }

    $response = [
        'success' => true,
        'message' => "Import completed. Success: {$imported}, Skipped: {$skipped}",
        'imported' => $imported,
        'skipped' => $skipped
    ];

    if (!empty($errors)) {
        $response['errors'] = $errors;
    }

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Import failed: ' . $e->getMessage()
    ]);
}
?>
