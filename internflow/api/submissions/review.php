<?php
/**
 * InternFlow - Supervisor Review Submission API
 * Method: POST
 * Body: { "submission_id": 1, "action": "approve|revision", "feedback": "...", "rating": 5 }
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
$supervisorId = (int)$supervisor['id'];

$submissionId = (int)($input['submission_id'] ?? 0);
$action = strtolower(trim((string)($input['action'] ?? '')));
$feedbackMessage = trim((string)($input['feedback'] ?? ''));
$rating = isset($input['rating']) ? max(1, min(5, (int)$input['rating'])) : 5;

if (!$submissionId) {
    jsonError('Submission ID is required.', 422);
}

if (!in_array($action, ['approve', 'revision'], true)) {
    jsonError('Invalid action. Must be "approve" or "revision".', 422);
}

// Fetch submission and related task
$stmt = $pdo->prepare("
    SELECT s.*, t.id AS task_id, t.title AS task_title, u.id AS intern_id, u.full_name AS intern_name
    FROM submissions s
    JOIN tasks t ON s.task_id = t.id
    JOIN users u ON s.intern_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$submissionId]);
$submission = $stmt->fetch();

if (!$submission) {
    jsonError('Submission not found.', 404);
}

$taskId = (int)$submission['task_id'];
$internId = (int)$submission['intern_id'];

if ($action === 'approve') {
    // 1. Update Submission status
    $subUpdate = $pdo->prepare("
        UPDATE submissions
        SET status = 'approved', reviewed_at = NOW(), reviewed_by = ?
        WHERE id = ?
    ");
    $subUpdate->execute([$supervisorId, $submissionId]);

    // 2. Update Task to completed and 100%
    $taskUpdate = $pdo->prepare("
        UPDATE tasks
        SET status = 'completed', progress = 100, updated_at = NOW()
        WHERE id = ?
    ");
    $taskUpdate->execute([$taskId]);

    // 3. Save Feedback if provided
    if (!empty($feedbackMessage)) {
        $fbStmt = $pdo->prepare("
            INSERT INTO feedback (task_id, submission_id, supervisor_id, intern_id, title, message, rating, created_at)
            VALUES (?, ?, ?, ?, 'Submission Approved', ?, ?, NOW())
        ");
        $fbStmt->execute([$taskId, $submissionId, $supervisorId, $internId, $feedbackMessage, $rating]);
    }

    // 4. Activity Log
    logActivity(
        $pdo,
        $supervisorId,
        'submission_approved',
        "Supervisor {$supervisor['full_name']} approved submission #{$submission['submission_number']} for \"{$submission['task_title']}\"",
        $taskId,
        $submissionId
    );

    // 5. Notify Intern
    createNotification(
        $pdo,
        $internId,
        "Submission Approved! 🎉",
        "Congratulations! {$supervisor['full_name']} approved your submission for \"{$submission['task_title']}\".",
        'approval',
        $taskId,
        $submissionId
    );

    jsonSuccess('Submission approved and task marked as completed');

} else {
    // Revision Required
    if (empty($feedbackMessage)) {
        jsonError('Feedback instructions are required when requesting a revision.', 422);
    }

    // 1. Update Submission status
    $subUpdate = $pdo->prepare("
        UPDATE submissions
        SET status = 'revision_required', reviewed_at = NOW(), reviewed_by = ?
        WHERE id = ?
    ");
    $subUpdate->execute([$supervisorId, $submissionId]);

    // 2. Update Task status
    $taskUpdate = $pdo->prepare("
        UPDATE tasks
        SET status = 'revision_required', updated_at = NOW()
        WHERE id = ?
    ");
    $taskUpdate->execute([$taskId]);

    // 3. Save Feedback record
    $fbStmt = $pdo->prepare("
        INSERT INTO feedback (task_id, submission_id, supervisor_id, intern_id, title, message, rating, created_at)
        VALUES (?, ?, ?, ?, 'Revision Requested', ?, ?, NOW())
    ");
    $fbStmt->execute([$taskId, $submissionId, $supervisorId, $internId, $feedbackMessage, $rating]);

    // 4. Activity Log
    logActivity(
        $pdo,
        $supervisorId,
        'revision_requested',
        "Supervisor {$supervisor['full_name']} requested revision on \"{$submission['task_title']}\"",
        $taskId,
        $submissionId
    );

    // 5. Notify Intern
    createNotification(
        $pdo,
        $internId,
        "Revision Requested ⚠️",
        "{$supervisor['full_name']} requested revisions on your submission for \"{$submission['task_title']}\": {$feedbackMessage}",
        'revision',
        $taskId,
        $submissionId
    );

    jsonSuccess('Revision requested and notification sent to intern');
}
