<?php
set_time_limit(0);
ini_set('memory_limit', '256M');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status' => 'error']));
}

if (
    !isset($_FILES['chunk']) ||
    !isset($_POST['uploadId']) ||
    !isset($_POST['chunkIndex'])
) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Invalid request']));
}

$uploadId   = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['uploadId']);
$chunkIndex = (int)$_POST['chunkIndex'];

$baseDir = dirname(__DIR__, 2) . '/uploads/chunks/';
$dir = $baseDir . $uploadId . '/';

if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$chunkPath = $dir . 'chunk_' . $chunkIndex . '.part';

if (!move_uploaded_file($_FILES['chunk']['tmp_name'], $chunkPath)) {
    http_response_code(500);
    exit(json_encode(['status' => 'error', 'message' => 'Chunk save failed']));
}

echo json_encode(['status' => 'ok']);
