<?php
/**
 * InternFlow - Core Helper & Business Logic Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Log user action into activity_logs table.
 */
function logActivity(
    PDO $pdo,
    int $userId,
    string $action,
    string $description,
    ?int $taskId = null,
    ?int $submissionId = null
): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, description, related_task_id, related_submission_id, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $action, $description, $taskId, $submissionId, $ip]);
}

/**
 * Dispatch an in-app notification to a user.
 */
function createNotification(
    PDO $pdo,
    int $userId,
    string $title,
    string $message,
    string $type = 'general',
    ?int $taskId = null,
    ?int $submissionId = null
): int {
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, related_task_id, related_submission_id, is_read)
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ");
    $stmt->execute([$userId, $title, $message, $type, $taskId, $submissionId]);
    return (int) $pdo->lastInsertId();
}

/**
 * Validates email format.
 */
function validateEmail(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validates password strength (minimum 6 characters).
 */
function validatePassword(string $password): bool {
    return mb_strlen($password) >= 6;
}

/**
 * Validates that a string is a valid GitHub repository URL.
 * e.g., https://github.com/username/repository
 */
function validateGithubUrl(string $url): bool {
    $url = trim($url);
    if (empty($url)) {
        return true; // Optional field
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $pattern = '#^https?://(www\.)?github\.com/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+/?$#i';
    return (bool) preg_match($pattern, $url);
}

/**
 * Checks if client IP / email has exceeded failed login rate limit.
 */
function checkRateLimit(PDO $pdo, string $ip, string $email, int $maxAttempts = 5, int $decayMinutes = 10): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM login_attempts
        WHERE (ip_address = ? OR email = ?)
          AND attempted_at >= (NOW() - INTERVAL ? MINUTE)
    ");
    $stmt->execute([$ip, $email, $decayMinutes]);
    $attempts = (int) $stmt->fetchColumn();

    return $attempts < $maxAttempts;
}

/**
 * Records a failed login attempt.
 */
function recordLoginAttempt(PDO $pdo, string $ip, string $email): void {
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, email) VALUES (?, ?)");
    $stmt->execute([$ip, $email]);
}

/**
 * Clears failed login attempts on successful login.
 */
function clearLoginAttempts(PDO $pdo, string $ip, string $email): void {
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR email = ?");
    $stmt->execute([$ip, $email]);
}

/**
 * Calculates dynamic overall progress for an intern based on their assigned tasks.
 *
 * @param PDO $pdo
 * @param int $internId
 * @return int 0 - 100 percentage
 */
function calculateInternProgress(PDO $pdo, int $internId): int {
    $stmt = $pdo->prepare("SELECT AVG(progress) as avg_prog, COUNT(*) as total_tasks FROM tasks WHERE assigned_to = ?");
    $stmt->execute([$internId]);
    $res = $stmt->fetch();

    if (!$res || (int)$res['total_tasks'] === 0) {
        return 0;
    }

    return (int) round((float) $res['avg_prog']);
}

/**
 * Automatically marks tasks as overdue if current date > due_date and status != completed.
 */
function autoUpdateOverdueTasks(PDO $pdo): void {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        UPDATE tasks
        SET status = 'overdue'
        WHERE due_date < ?
          AND status NOT IN ('completed', 'under_review')
          AND status != 'overdue'
    ");
    $stmt->execute([$today]);
}

/**
 * Generates a secure random temporary password.
 */
function generateTemporaryPassword(int $length = 10): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
    $password = 'AppDiv@';
    for ($i = 0; $i < 4; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

/**
 * Formats bytes into human-readable format.
 */
function formatBytes(int $bytes, int $precision = 2): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}
