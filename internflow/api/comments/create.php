<?php
/**
 * InternFlow - Add Task Comment API
 * Method: POST
 * Body: { "task_id": 1, "comment": "..." }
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
$userId = (int)$currentUser['id'];

$taskId = (int)($input['task_id'] ?? 0);
$commentText = trim((string)($input['comment'] ?? ''));

if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

if (empty($commentText)) {
    jsonError('Comment cannot be empty.', 422);
}

// Ownership / permission check
$task = requireTaskAccess($taskId, $pdo);

$stmt = $pdo->prepare("
    INSERT INTO comments (task_id, user_id, comment, created_at)
    VALUES (?, ?, ?, NOW())
");
$stmt->execute([$taskId, $userId, $commentText]);
$commentId = (int)$pdo->lastInsertId();

// Determine recipient for notification
$recipientId = ($currentUser['role'] === 'supervisor') ? (int)$task['assigned_to'] : (int)$task['created_by'];

createNotification(
    $pdo,
    $recipientId,
    "New Task Comment",
    "{$currentUser['full_name']} commented on \"{$task['title']}\": " . mb_substr($commentText, 0, 60) . (mb_strlen($commentText) > 60 ? '...' : ''),
    'comment',
    $taskId
);

jsonSuccess('Comment posted successfully', [
    'comment' => [
        'id'         => $commentId,
        'task_id'    => $taskId,
        'user_id'    => $userId,
        'user_name'  => $currentUser['full_name'],
        'user_role'  => $currentUser['role'],
        'comment'    => $commentText,
        'created_at' => date('Y-m-d H:i:s')
    ]
], 201);
