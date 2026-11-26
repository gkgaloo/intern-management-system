<?php
/**
 * InternFlow - View Single Submission API
 * Method: GET
 * Params: ?id=1
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$submissionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$submissionId) {
    jsonError('Submission ID is required.', 422);
}

$submission = requireSubmissionAccess($submissionId, $pdo);

// Fetch files
$filesStmt = $pdo->prepare("
    SELECT id, file_name, stored_name, file_type, file_size, uploaded_at
    FROM submission_files
    WHERE submission_id = ?
");
$filesStmt->execute([$submissionId]);
$files = $filesStmt->fetchAll();

foreach ($files as &$f) {
    $f['formatted_size'] = formatBytes((int)$f['file_size']);
}

// Fetch feedback
$fbStmt = $pdo->prepare("
    SELECT f.id, f.title, f.message, f.rating, f.created_at,
           u.full_name AS supervisor_name
    FROM feedback f
    JOIN users u ON f.supervisor_id = u.id
    WHERE f.submission_id = ?
    LIMIT 1
");
$fbStmt->execute([$submissionId]);
$feedback = $fbStmt->fetch() ?: null;

jsonSuccess('Submission details retrieved', [
    'submission' => $submission,
    'files'      => $files,
    'feedback'   => $feedback
]);
