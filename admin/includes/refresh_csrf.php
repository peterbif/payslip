<?php
/**
 * Universal CSRF Token Refresher
 * Works for both Admin and Staff sides.
 */

require_once __DIR__ . '/Csrf.php';

// Make sure content type is JSON
header('Content-Type: application/json');

try {
    // Initialize CSRF protection (auto starts session)
    $csrf = new Csrf();

    // Generate or return current token
    $newToken = $csrf->getToken();

    echo json_encode([
        'status' => 'success',
        'token' => $newToken,
        'expires_in' => 3600 // 1 hour (for frontend info, optional)
    ]);
} catch (Throwable $e) {
    // In case of any error
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Could not refresh token. Please reload the page.'
    ]);
}
