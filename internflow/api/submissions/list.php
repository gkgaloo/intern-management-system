<?php
/**
 * InternFlow - List Submissions API
 * Method: GET
 * Params: ?task_id=...&intern_id=...&status=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);

$taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;
$internId = isset($_GET['intern_id']) ? (int)$_GET['intern_id'] : 0;
$status = $_GET['status'] ?? 'all';

$sql = "
    SELECT s.id, s.task_id, s.intern_id, s.submission_number, s.progress_percentage,
           s.description, s.github_url, s.status, s.submitted_at, s.reviewed_at,
           t.title AS task_title, t.category AS task_category,
           u_intern.full_name AS intern_name, u_intern.email AS intern_email,
           u_intern.internship_position AS intern_position,
           u_rev.full_name AS reviewed_by_name
    FROM submissions s
    JOIN tasks t ON s.task_id = t.id
    JOIN users u_intern ON s.intern_id = u_intern.id
    LEFT JOIN users u_rev ON s.reviewed_by = u_rev.id
    WHERE 1=1
";

$params = [];

// Intern access restriction: ONLY own submissions
if ($currentUser['role'] === 'intern') {
    $sql .= " AND s.intern_id = ?";
    $params[] = (int)$currentUser['id'];
} elseif ($internId > 0) {
    $sql .= " AND s.intern_id = ?";
    $params[] = $internId;
}

if ($taskId > 0) {
    $sql .= " AND s.task_id = ?";
    $params[] = $taskId;
}

if ($status !== 'all') {
    $sql .= " AND s.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY s.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

// Attach files & feedback for each submission
foreach ($submissions as &$sub) {
    $sub['id'] = (int)$sub['id'];
    $sub['task_id'] = (int)$sub['task_id'];
    $sub['intern_id'] = (int)$sub['intern_id'];
    $sub['progress_percentage'] = (int)$sub['progress_percentage'];

    // Files
    $filesStmt = $pdo->prepare("SELECT id, file_name, stored_name, file_type, file_size FROM submission_files WHERE submission_id = ?");
    $filesStmt->execute([$sub['id']]);
    $sub['files'] = $filesStmt->fetchAll();
    foreach ($sub['files'] as &$f) {
        $f['formatted_size'] = formatBytes((int)$f['file_size']);
    }

    // Feedback
    $fbStmt = $pdo->prepare("SELECT title, message, rating, created_at FROM feedback WHERE submission_id = ? LIMIT 1");
    $fbStmt->execute([$sub['id']]);
    $sub['feedback'] = $fbStmt->fetch() ?: null;
}

jsonSuccess('Submissions retrieved successfully', [
    'submissions' => $submissions,
    'total'       => count($submissions)
]);
