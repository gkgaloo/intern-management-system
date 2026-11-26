<?php
/**
 * InternFlow - CSRF Protection Module
 */

declare(strict_types=1);

/**
 * Returns or generates the session CSRF token.
 *
 * @return string
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates the CSRF token for state-changing requests (POST, PUT, DELETE).
 *
 * @param array|null $input
 * @return bool
 */
function validateCsrfToken(?array $input = null): bool {
    // If not a state-changing method or running in CLI, pass
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array(strtoupper($method), ['GET', 'HEAD', 'OPTIONS'], true) || php_sapi_name() === 'cli') {
        return true;
    }

    if (function_exists('startSecureSession')) {
        startSecureSession();
    } elseif (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (empty($sessionToken)) {
        $sessionToken = getCsrfToken();
    }

    // 1. Check headers (X-CSRF-Token or X-XSRF-TOKEN or getallheaders)
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_SERVER['HTTP_X_XSRF_TOKEN'] ?? '';
    if (empty($headerToken) && function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (in_array(strtolower((string)$key), ['x-csrf-token', 'x-xsrf-token', 'csrf-token'], true)) {
                $headerToken = (string)$value;
                break;
            }
        }
    }

    if (!empty($headerToken) && hash_equals($sessionToken, $headerToken)) {
        return true;
    }

    // 2. Check payload / POST parameter
    $bodyToken = $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    if (!empty($bodyToken) && hash_equals($sessionToken, (string)$bodyToken)) {
        return true;
    }

    return false;
}

/**
 * Enforces CSRF token check and sends 403 on failure.
 */
function requireCsrfToken(?array $input = null): void {
    if (!validateCsrfToken($input)) {
        jsonError('Invalid or missing CSRF security token.', 403);
    }
}
