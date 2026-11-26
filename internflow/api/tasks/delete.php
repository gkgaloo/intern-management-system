<?php
/**
 * InternFlow - Delete Task API (Supervisor only)
 * Method: POST
 * Body: { "id": 1 }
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
$supervisor = requireSupervisor($pdo);

$taskId = (int)($input['id'] ?? 0);
if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

$stmt = $pdo->prepare("SELECT id, title FROM tasks WHERE id = ?");
$stmt->execute([$taskId]);
$task = $stmt->fetch();

if (!$task) {
    jsonError('Task not found.', 404);
}

$deleteStmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
$deleteStmt->execute([$taskId]);

logActivity(
    $pdo,
    (int)$supervisor['id'],
    'task_deleted',
    "Supervisor {$supervisor['full_name']} deleted task \"{$task['title']}\""
);

jsonSuccess('Task deleted successfully');
