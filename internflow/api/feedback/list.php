<?php
/**
 * InternFlow - List Feedback API
 * Method: GET
 * Params: ?intern_id=...&task_id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);

$internId = isset($_GET['intern_id']) ? (int)$_GET['intern_id'] : 0;
$taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;

$sql = "
    SELECT f.id, f.task_id, f.submission_id, f.supervisor_id, f.intern_id,
           f.title, f.message, f.rating, f.created_at,
           t.title AS task_title,
           u_sup.full_name AS supervisor_name,
           u_int.full_name AS intern_name
    FROM feedback f
    JOIN tasks t ON f.task_id = t.id
    JOIN users u_sup ON f.supervisor_id = u_sup.id
    JOIN users u_int ON f.intern_id = u_int.id
    WHERE 1=1
";

$params = [];

if ($currentUser['role'] === 'intern') {
    $sql .= " AND f.intern_id = ?";
    $params[] = (int)$currentUser['id'];
} elseif ($internId > 0) {
    $sql .= " AND f.intern_id = ?";
    $params[] = $internId;
}

if ($taskId > 0) {
    $sql .= " AND f.task_id = ?";
    $params[] = $taskId;
}

$sql .= " ORDER BY f.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbackList = $stmt->fetchAll();

foreach ($feedbackList as &$f) {
    $f['id'] = (int)$f['id'];
    $f['rating'] = (int)$f['rating'];
}

jsonSuccess('Feedback list retrieved', [
    'feedback' => $feedbackList
]);
