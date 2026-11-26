<?php
/**
 * InternFlow - Standardized JSON Response Helpers
 */

declare(strict_types=1);

/**
 * Send a structured JSON response and terminate script execution.
 *
 * @param bool $success
 * @param string $message
 * @param array|object|null $data
 * @param int $statusCode
 * @return never
 */
function jsonResponse(bool $success, string $message, mixed $data = null, int $statusCode = 200): never {
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
    }

    $payload = [
        'success' => $success,
        'message' => $message
    ];

    if ($data !== null) {
        $payload['data'] = $data;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Send a success JSON response (200, 201, etc.).
 */
function jsonSuccess(string $message = 'Success', mixed $data = null, int $statusCode = 200): never {
    jsonResponse(true, $message, $data, $statusCode);
}

/**
 * Send an error JSON response (400, 401, 403, 404, 422, 500, etc.).
 */
function jsonError(string $message = 'An error occurred', int $statusCode = 400, mixed $data = null): never {
    jsonResponse(false, $message, $data, $statusCode);
}

/**
 * Parses and returns JSON request body as an associative array.
 *
 * @return array
 */
function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $_POST;
    }

    return array_merge($_POST, $decoded);
}
