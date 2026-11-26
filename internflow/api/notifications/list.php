<?php
/**
 * InternFlow - List User Notifications API
 * Method: GET
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);
$userId = (int)$currentUser['id'];

$stmt = $pdo->prepare("
    SELECT n.id, n.title, n.message, n.type, n.related_task_id, n.related_submission_id,
           n.is_read, n.created_at,
           t.title AS task_title
    FROM notifications n
    LEFT JOIN tasks t ON n.related_task_id = t.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 50
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$unreadCount = 0;
foreach ($notifications as &$n) {
    $n['id'] = (int)$n['id'];
    $n['is_read'] = (int)$n['is_read'];
    if ($n['is_read'] === 0) {
        $unreadCount++;
    }
}

jsonSuccess('Notifications retrieved', [
    'notifications' => $notifications,
    'unread_count'  => $unreadCount
]);
