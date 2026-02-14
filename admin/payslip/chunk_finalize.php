<?php
set_time_limit(0);
ini_set('memory_limit', '512M');
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$uploadId    = $data['uploadId'] ?? null;
$totalChunks = (int)($data['totalChunks'] ?? 0);
$finalName   = basename($data['fileName'] ?? '');

if (!$uploadId || !$totalChunks || !$finalName) {
    http_response_code(400);
    exit(json_encode(['status' => 'error']));
}

$chunkDir = dirname(__DIR__, 2) . '/uploads/chunks/' . $uploadId . '/';
$finalDir = dirname(__DIR__, 2) . '/uploads/payslips/';

if (!is_dir($finalDir)) {
    mkdir($finalDir, 0755, true);
}

$finalPath = $finalDir . $finalName;
$out = fopen($finalPath, 'wb');

for ($i = 0; $i < $totalChunks; $i++) {
    $chunk = $chunkDir . 'chunk_' . $i . '.part';

    if (!file_exists($chunk)) {
        fclose($out);
        exit(json_encode(['status' => 'error', 'message' => 'Missing chunk']));
    }

    fwrite($out, file_get_contents($chunk));
}

fclose($out);

// cleanup
array_map('unlink', glob($chunkDir . '*'));
rmdir($chunkDir);

echo json_encode(['status' => 'success', 'file' => $finalName]);
