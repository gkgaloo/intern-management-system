<?php
/**
 * InternFlow - List Task Comments API
 * Method: GET
 * Params: ?task_id=1
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;

if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

// Ownership / permission check
$task = requireTaskAccess($taskId, $pdo);

$stmt = $pdo->prepare("
    SELECT c.id, c.task_id, c.comment, c.created_at,
           u.id AS user_id, u.full_name AS user_name, u.role AS user_role, u.profile_image
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.task_id = ?
    ORDER BY c.created_at ASC
");
$stmt->execute([$taskId]);
$comments = $stmt->fetchAll();

foreach ($comments as &$c) {
    $c['id'] = (int)$c['id'];
    $c['task_id'] = (int)$c['task_id'];
    $c['user_id'] = (int)$c['user_id'];
}

jsonSuccess('Comments retrieved', [
    'comments' => $comments
]);
