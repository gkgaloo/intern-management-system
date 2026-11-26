<?php
/**
 * InternFlow - Access Control & Permissions Middleware
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/response.php';

/**
 * Enforces that user is logged in. Returns current user array or halts with 401.
 *
 * @param PDO|null $pdo
 * @return array
 */
function requireLogin(?PDO $pdo = null): array {
    startSecureSession();

    if (!isLoggedIn()) {
        jsonError('Authentication required. Please log in.', 401);
    }

    $user = getCurrentUser($pdo);
    if (!$user) {
        logoutUser();
        jsonError('Session invalid or user no longer exists.', 401);
    }

    return $user;
}

/**
 * Enforces that logged in user is a Supervisor.
 *
 * @param PDO|null $pdo
 * @return array
 */
function requireSupervisor(?PDO $pdo = null): array {
    $user = requireLogin($pdo);

    if ($user['role'] !== 'supervisor') {
        jsonError('Forbidden. Supervisor privileges required.', 403);
    }

    return $user;
}

/**
 * Enforces that logged in user is an Intern.
 *
 * @param PDO|null $pdo
 * @return array
 */
function requireIntern(?PDO $pdo = null): array {
    $user = requireLogin($pdo);

    if ($user['role'] !== 'intern') {
        jsonError('Forbidden. Intern account required.', 403);
    }

    return $user;
}

/**
 * Enforces that current user has access to the specified task.
 * Supervisor -> Full access to all tasks.
 * Intern -> Access ONLY if assigned_to == user_id.
 *
 * @param int $taskId
 * @param PDO $pdo
 * @return array The task record
 */
function requireTaskAccess(int $taskId, PDO $pdo): array {
    $user = requireLogin();

    $stmt = $pdo->prepare("
        SELECT t.*,
               u_assign.full_name AS assigned_to_name,
               u_assign.email AS assigned_to_email,
               u_assign.university AS assigned_to_university,
               u_assign.internship_position AS assigned_to_position,
               u_create.full_name AS created_by_name
        FROM tasks t
        JOIN users u_assign ON t.assigned_to = u_assign.id
        JOIN users u_create ON t.created_by = u_create.id
        WHERE t.id = ?
    ");
    $stmt->execute([$taskId]);
    $task = $stmt->fetch();

    if (!$task) {
        jsonError('Task not found.', 404);
    }

    // Role-based access rule
    if ($user['role'] === 'intern' && (int) $task['assigned_to'] !== (int) $user['id']) {
        jsonError('Access denied. You do not have permission to view or manage this task.', 403);
    }

    return $task;
}

/**
 * Enforces that current user has access to the specified submission.
 * Supervisor -> Full access.
 * Intern -> Access ONLY if intern_id == user_id.
 *
 * @param int $submissionId
 * @param PDO $pdo
 * @return array The submission record
 */
function requireSubmissionAccess(int $submissionId, PDO $pdo): array {
    $user = requireLogin();

    $stmt = $pdo->prepare("
        SELECT s.*,
               t.title AS task_title,
               t.assigned_to AS task_assigned_to,
               u.full_name AS intern_name,
               u.email AS intern_email
        FROM submissions s
        JOIN tasks t ON s.task_id = t.id
        JOIN users u ON s.intern_id = u.id
        WHERE s.id = ?
    ");
    $stmt->execute([$submissionId]);
    $submission = $stmt->fetch();

    if (!$submission) {
        jsonError('Submission not found.', 404);
    }

    if ($user['role'] === 'intern' && (int) $submission['intern_id'] !== (int) $user['id']) {
        jsonError('Access denied. You do not have permission to view this submission.', 403);
    }

    return $submission;
}
