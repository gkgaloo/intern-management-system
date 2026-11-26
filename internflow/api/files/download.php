<?php
/**
 * InternFlow - Secure File Download API
 * Method: GET
 * Params: ?id=1&inline=1
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);
$fileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isInline = isset($_GET['inline']) && $_GET['inline'] == '1';

if (!$fileId) {
    jsonError('File ID is required.', 422);
}

// Fetch file details with submission & task ownership
$stmt = $pdo->prepare("
    SELECT f.*, s.intern_id, t.assigned_to AS task_assigned_to
    FROM submission_files f
    JOIN submissions s ON f.submission_id = s.id
    JOIN tasks t ON s.task_id = t.id
    WHERE f.id = ?
");
$stmt->execute([$fileId]);
$file = $stmt->fetch();

if (!$file) {
    jsonError('File not found.', 404);
}

// Authorization check
if ($currentUser['role'] === 'intern') {
    $userId = (int)$currentUser['id'];
    if ((int)$file['uploaded_by'] !== $userId && (int)$file['intern_id'] !== $userId && (int)$file['task_assigned_to'] !== $userId) {
        jsonError('Forbidden. You do not have permission to download this file.', 403);
    }
}

$filePath = __DIR__ . '/../../' . ltrim($file['file_path'], '/\\');

if (!file_exists($filePath) || !is_readable($filePath)) {
    jsonError('Physical file not found on disk or unreadable.', 404);
}

$fileName = basename($file['file_name']);
$mimeType = $file['file_type'] ?: 'application/octet-stream';
$fileSize = filesize($filePath);
$disposition = $isInline ? 'inline' : 'attachment';

// Clear output buffers
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: ' . $disposition . '; filename="' . addslashes($fileName) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

readfile($filePath);
exit;
