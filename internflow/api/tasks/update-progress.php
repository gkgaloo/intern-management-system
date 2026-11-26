<?php
/**
 * InternFlow - Update Task Progress API
 * Method: POST
 * Body: { "task_id": 1, "progress": 75, "description": "..." }
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$input = getJsonInput();
requireCsrfToken($input);

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);

$taskId = (int)($input['task_id'] ?? 0);
$progress = isset($input['progress']) ? (int)$input['progress'] : -1;
$description = trim((string)($input['description'] ?? ''));

if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

if ($progress < 0 || $progress > 100) {
    jsonError('Progress percentage must be between 0 and 100.', 422);
}

// Ownership check
$task = requireTaskAccess($taskId, $pdo);

// Determine new status if moving from pending -> in_progress
$newStatus = $task['status'];
if ($newStatus === 'pending' && $progress > 0) {
    $newStatus = 'in_progress';
}

$stmt = $pdo->prepare("
    UPDATE tasks
    SET progress = ?, status = ?, updated_at = NOW()
    WHERE id = ?
");
$stmt->execute([$progress, $newStatus, $taskId]);

// Log activity
logActivity(
    $pdo,
    (int)$currentUser['id'],
    'progress_updated',
    "User {$currentUser['full_name']} updated progress on \"{$task['title']}\" to {$progress}%" . ($description ? ": {$description}" : ""),
    $taskId
);

// If note provided, save as comment too
if (!empty($description)) {
    $commentStmt = $pdo->prepare("INSERT INTO comments (task_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
    $commentStmt->execute([$taskId, (int)$currentUser['id'], "[Progress Update {$progress}%]: " . $description]);
}

jsonSuccess('Task progress updated successfully', [
    'task_id'  => $taskId,
    'progress' => $progress,
    'status'   => $newStatus
]);
