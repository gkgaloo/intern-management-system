<?php
/**
 * InternFlow - Create Submission API (Intern only)
 * Method: POST (multipart/form-data or JSON)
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
$intern = requireIntern($pdo);
$internId = (int)$intern['id'];

$taskId = (int)($input['task_id'] ?? 0);
$progress = isset($input['progress_percentage']) ? (int)$input['progress_percentage'] : (int)($input['progress'] ?? 0);
$description = trim((string)($input['description'] ?? ''));
$githubUrl = trim((string)($input['github_url'] ?? ''));

if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

if ($progress < 0 || $progress > 100) {
    jsonError('Progress percentage must be between 0 and 100.', 422);
}

if (empty($description)) {
    jsonError('Submission description is required.', 422);
}

if (!empty($githubUrl) && !validateGithubUrl($githubUrl)) {
    jsonError('Please provide a valid GitHub repository URL (e.g. https://github.com/username/project).', 422);
}

// Ownership check: intern must own this task
$task = requireTaskAccess($taskId, $pdo);

// Determine next submission number for this task
$numStmt = $pdo->prepare("SELECT COALESCE(MAX(submission_number), 0) + 1 FROM submissions WHERE task_id = ?");
$numStmt->execute([$taskId]);
$nextSubmissionNumber = (int)$numStmt->fetchColumn();

// 1. Create Submission Record
$subStmt = $pdo->prepare("
    INSERT INTO submissions (
        task_id, intern_id, submission_number, progress_percentage,
        description, github_url, status, submitted_at, created_at
    ) VALUES (
        ?, ?, ?, ?,
        ?, ?, 'under_review', NOW(), NOW()
    )
");
$subStmt->execute([
    $taskId,
    $internId,
    $nextSubmissionNumber,
    $progress,
    $description,
    $githubUrl ?: null
]);
$submissionId = (int)$pdo->lastInsertId();

// 2. Handle File Uploads (if any)
$uploadsDir = __DIR__ . '/../../uploads';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

$allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'doc', 'docx', 'txt', 'sql', 'zip', 'rar', 'csv'];
$disallowedExtensions = ['php', 'php3', 'php4', 'php5', 'phtml', 'pl', 'py', 'cgi', 'sh', 'exe', 'bat', 'cmd', 'js', 'html', 'htm'];
$maxFileSize = 10 * 1024 * 1024; // 10MB

$uploadedFilesInfo = [];

if (!empty($_FILES['files']['name'])) {
    $files = $_FILES['files'];
    $isMultiple = is_array($files['name']);
    $count = $isMultiple ? count($files['name']) : 1;

    for ($i = 0; $i < $count; $i++) {
        $origName = $isMultiple ? $files['name'][$i] : $files['name'];
        $tmpName  = $isMultiple ? $files['tmp_name'][$i] : $files['tmp_name'];
        $fileSize = $isMultiple ? $files['size'][$i] : $files['size'];
        $error    = $isMultiple ? $files['error'][$i] : $files['error'];
        $mimeType = $isMultiple ? $files['type'][$i] : $files['type'];

        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            jsonError("File upload error for {$origName}.", 400);
        }

        if ($fileSize > $maxFileSize) {
            jsonError("File '{$origName}' exceeds the maximum allowed size of 10MB.", 422);
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // Strict security checks
        if (in_array($ext, $disallowedExtensions, true) || !in_array($ext, $allowedExtensions, true)) {
            jsonError("File type '.{$ext}' is not allowed for security reasons.", 422);
        }

        // Generate safe random stored filename
        $storedName = 'appdiv_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $uploadsDir . '/' . $storedName;

        if (!move_uploaded_file($tmpName, $destPath)) {
            jsonError("Failed to store uploaded file {$origName}.", 500);
        }

        // Save file record
        $fileStmt = $pdo->prepare("
            INSERT INTO submission_files (
                submission_id, file_name, stored_name, file_path, file_type, file_size, uploaded_by, uploaded_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");
        $relativePath = 'uploads/' . $storedName;
        $fileStmt->execute([
            $submissionId,
            $origName,
            $storedName,
            $relativePath,
            $mimeType,
            $fileSize,
            $internId
        ]);

        $uploadedFilesInfo[] = [
            'file_name' => $origName,
            'file_size' => formatBytes($fileSize)
        ];
    }
}

// 3. Update Task Status & Progress
$updateTaskStmt = $pdo->prepare("
    UPDATE tasks
    SET status = 'under_review', progress = ?, updated_at = NOW()
    WHERE id = ?
");
$updateTaskStmt->execute([$progress, $taskId]);

// 4. Activity Log
logActivity(
    $pdo,
    $internId,
    'submission_created',
    "Intern {$intern['full_name']} submitted work for \"{$task['title']}\" (Submission #{$nextSubmissionNumber} — {$progress}% progress)",
    $taskId,
    $submissionId
);

// 5. Notify Supervisor
$supervisorId = (int)$task['created_by'];
createNotification(
    $pdo,
    $supervisorId,
    "New Submission for Review",
    "{$intern['full_name']} submitted work for \"{$task['title']}\" (Submission #{$nextSubmissionNumber}).",
    'submission',
    $taskId,
    $submissionId
);

jsonSuccess('Work submitted successfully for review', [
    'submission_id'     => $submissionId,
    'submission_number' => $nextSubmissionNumber,
    'progress'          => $progress,
    'status'            => 'under_review',
    'uploaded_files'    => $uploadedFilesInfo
], 201);
