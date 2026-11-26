<?php
/**
 * InternFlow - Create Feedback API (Supervisor only)
 * Method: POST
 * Body: { "task_id": 1, "submission_id": 2, "intern_id": 2, "title": "...", "message": "...", "rating": 5 }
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

$taskId = (int)($input['task_id'] ?? 0);
$submissionId = !empty($input['submission_id']) ? (int)$input['submission_id'] : null;
$internId = (int)($input['intern_id'] ?? 0);
$title = trim((string)($input['title'] ?? 'Supervisor Feedback'));
$message = trim((string)($input['message'] ?? ''));
$rating = isset($input['rating']) ? max(1, min(5, (int)$input['rating'])) : 5;

if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

if (!$internId) {
    jsonError('Intern ID is required.', 422);
}

if (empty($message)) {
    jsonError('Feedback message is required.', 422);
}

$stmt = $pdo->prepare("
    INSERT INTO feedback (task_id, submission_id, supervisor_id, intern_id, title, message, rating, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
");
$stmt->execute([$taskId, $submissionId, (int)$supervisor['id'], $internId, $title, $message, $rating]);
$feedbackId = (int)$pdo->lastInsertId();

createNotification(
    $pdo,
    $internId,
    "New Supervisor Feedback",
    "{$supervisor['full_name']} provided feedback on your task assignment: \"{$title}\"",
    'feedback',
    $taskId,
    $submissionId
);

jsonSuccess('Feedback submitted successfully', [
    'feedback_id' => $feedbackId
], 201);
