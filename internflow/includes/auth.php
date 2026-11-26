<?php
/**
 * InternFlow - Authentication & Session Core
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/csrf.php';

// Session lifetime configuration (2 hours of inactivity)
define('SESSION_LIFETIME', 7200);

/**
 * Initializes secure PHP session settings and starts the session.
 */
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

            session_set_cookie_params([
                'lifetime' => 0, // Session cookie (until browser closes)
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');
            session_name('INTERNFLOW_SESSID');
            @session_start();
        } elseif (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
    }

    // Check for session expiration / idle timeout
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
        logoutUser();
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Sets session data on successful authentication and regenerates session ID.
 *
 * @param array $user
 * @param bool $remember
 */
function loginUser(array $user, bool $remember = false): void {
    startSecureSession();

    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['must_change_password'] = (int) ($user['must_change_password'] ?? 0);
    $_SESSION['logged_in_time'] = time();
    $_SESSION['last_activity'] = time();

    // Generate fresh CSRF token
    getCsrfToken();
}

/**
 * Destroys session and clears cookies.
 */
function logoutUser(): void {
    if (session_status() === PHP_SESSION_NONE) {
        startSecureSession();
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}

/**
 * Check if current user is authenticated.
 */
function isLoggedIn(): bool {
    startSecureSession();
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Check if current authenticated user is supervisor.
 */
function isSupervisor(): bool {
    return isLoggedIn() && $_SESSION['role'] === 'supervisor';
}

/**
 * Check if current authenticated user is intern.
 */
function isIntern(): bool {
    return isLoggedIn() && $_SESSION['role'] === 'intern';
}

/**
 * Get current session user data.
 *
 * @param PDO|null $pdo
 * @return array|null
 */
function getCurrentUser(?PDO $pdo = null): ?array {
    if (!isLoggedIn()) {
        return null;
    }

    $sessionData = [
        'id'                   => $_SESSION['user_id'],
        'role'                 => $_SESSION['role'],
        'full_name'            => $_SESSION['name'],
        'email'                => $_SESSION['email'],
        'must_change_password' => (int) ($_SESSION['must_change_password'] ?? 0),
        'csrf_token'           => getCsrfToken()
    ];

    if ($pdo !== null) {
        $stmt = $pdo->prepare("SELECT id, full_name, email, phone, role, university, department, internship_position, profile_image, status, must_change_password, start_date, end_date, bio, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $dbUser = $stmt->fetch();
        if ($dbUser) {
            $dbUser['csrf_token'] = getCsrfToken();
            return $dbUser;
        }
    }

    return $sessionData;
}
