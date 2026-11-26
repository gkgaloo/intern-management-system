<?php
/**
 * InternFlow - Create Task API
 * Method: POST
 * Body: { "title": "...", "description": "...", "assigned_to": 2, "category": "...", "priority": "urgent|high|medium|low", "start_date": "...", "due_date": "...", "instructions": "...", "expected_outcome": "..." }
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

$title = trim((string)($input['title'] ?? ''));
$description = trim((string)($input['description'] ?? ''));
$assignedTo = (int)($input['assigned_to'] ?? 0);
$category = trim((string)($input['category'] ?? 'General'));
$priority = strtolower(trim((string)($input['priority'] ?? 'medium')));
$startDate = !empty($input['start_date']) ? (string)$input['start_date'] : date('Y-m-d');
$dueDate = (string)($input['due_date'] ?? '');
$instructions = trim((string)($input['instructions'] ?? ''));
$expectedOutcome = trim((string)($input['expected_outcome'] ?? ''));

if (empty($title)) {
    jsonError('Task title is required.', 422);
}

if (empty($description)) {
    jsonError('Task description is required.', 422);
}

if (!$assignedTo) {
    jsonError('Assigned intern is required.', 422);
}

if (empty($dueDate)) {
    jsonError('Due date is required.', 422);
}

if (!in_array($priority, ['low', 'medium', 'high', 'urgent'], true)) {
    $priority = 'medium';
}

// Verify assigned intern exists and is active
$internStmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE id = ? AND role = 'intern'");
$internStmt->execute([$assignedTo]);
$intern = $internStmt->fetch();

if (!$intern) {
    jsonError('Selected intern does not exist or is invalid.', 404);
}

$insertStmt = $pdo->prepare("
    INSERT INTO tasks (
        title, description, instructions, assigned_to, created_by,
        category, priority, start_date, due_date, expected_outcome,
        status, progress, created_at
    ) VALUES (
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        'pending', 0, NOW()
    )
");

$insertStmt->execute([
    $title,
    $description,
    $instructions ?: null,
    $assignedTo,
    (int)$supervisor['id'],
    $category,
    $priority,
    $startDate,
    $dueDate,
    $expectedOutcome ?: null
]);

$taskId = (int)$pdo->lastInsertId();

// Create activity log
logActivity(
    $pdo,
    (int)$supervisor['id'],
    'task_created',
    "Supervisor {$supervisor['full_name']} created and assigned task \"{$title}\" to {$intern['full_name']}",
    $taskId
);

// Create in-app notification for assigned intern
createNotification(
    $pdo,
    $assignedTo,
    "New Task Assigned",
    "{$supervisor['full_name']} assigned you a new task: \"{$title}\"",
    'task_assigned',
    $taskId
);

jsonSuccess('Task created and assigned successfully', [
    'task_id' => $taskId,
    'title'   => $title
], 201);
