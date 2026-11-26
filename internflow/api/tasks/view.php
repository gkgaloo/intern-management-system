<?php
/**
 * InternFlow - View Single Task Details API
 * Method: GET
 * Params: ?id=1
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$taskId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

// Access check: supervisor can access all; intern can access only own task
$task = requireTaskAccess($taskId, $pdo);

// 1. Fetch task comments
$commentsStmt = $pdo->prepare("
    SELECT c.id, c.comment, c.created_at,
           u.id AS user_id, u.full_name AS user_name, u.role AS user_role, u.profile_image
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.task_id = ?
    ORDER BY c.created_at ASC
");
$commentsStmt->execute([$taskId]);
$comments = $commentsStmt->fetchAll();

// 2. Fetch task submissions with files
$subsStmt = $pdo->prepare("
    SELECT s.id, s.submission_number, s.progress_percentage, s.description,
           s.github_url, s.status, s.submitted_at, s.reviewed_at,
           u_rev.full_name AS reviewed_by_name
    FROM submissions s
    LEFT JOIN users u_rev ON s.reviewed_by = u_rev.id
    WHERE s.task_id = ?
    ORDER BY s.submission_number DESC
");
$subsStmt->execute([$taskId]);
$submissions = $subsStmt->fetchAll();

// Attach files for each submission
foreach ($submissions as &$sub) {
    $filesStmt = $pdo->prepare("
        SELECT id, file_name, stored_name, file_type, file_size, uploaded_at
        FROM submission_files
        WHERE submission_id = ?
    ");
    $filesStmt->execute([(int)$sub['id']]);
    $sub['files'] = $filesStmt->fetchAll();
    foreach ($sub['files'] as &$f) {
        $f['formatted_size'] = formatBytes((int)$f['file_size']);
    }
}

// 3. Fetch feedback for this task
$fbStmt = $pdo->prepare("
    SELECT f.id, f.title, f.message, f.rating, f.created_at,
           u.full_name AS supervisor_name
    FROM feedback f
    JOIN users u ON f.supervisor_id = u.id
    WHERE f.task_id = ?
    ORDER BY f.created_at DESC
");
$fbStmt->execute([$taskId]);
$feedback = $fbStmt->fetchAll();

jsonSuccess('Task details retrieved', [
    'task'        => $task,
    'comments'    => $comments,
    'submissions' => $submissions,
    'feedback'    => $feedback
]);
