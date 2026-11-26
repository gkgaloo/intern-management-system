<?php
/**
 * InternFlow - Update Task API (Supervisor only)
 * Method: POST
 * Body: { "id": 1, "title": "...", "priority": "...", "status": "...", ... }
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

$taskId = (int)($input['id'] ?? 0);
if (!$taskId) {
    jsonError('Task ID is required.', 422);
}

$title = trim((string)($input['title'] ?? ''));
$description = trim((string)($input['description'] ?? ''));
$assignedTo = isset($input['assigned_to']) ? (int)$input['assigned_to'] : null;
$category = trim((string)($input['category'] ?? ''));
$priority = strtolower(trim((string)($input['priority'] ?? '')));
$dueDate = (string)($input['due_date'] ?? '');
$status = strtolower(trim((string)($input['status'] ?? '')));
$progress = isset($input['progress']) ? max(0, min(100, (int)$input['progress'])) : null;
$instructions = isset($input['instructions']) ? trim((string)$input['instructions']) : null;
$expectedOutcome = isset($input['expected_outcome']) ? trim((string)$input['expected_outcome']) : null;

$updateFields = [];
$params = [];

if (!empty($title)) { $updateFields[] = "title = ?"; $params[] = $title; }
if (!empty($description)) { $updateFields[] = "description = ?"; $params[] = $description; }
if ($assignedTo) { $updateFields[] = "assigned_to = ?"; $params[] = $assignedTo; }
if (!empty($category)) { $updateFields[] = "category = ?"; $params[] = $category; }
if (!empty($priority)) { $updateFields[] = "priority = ?"; $params[] = $priority; }
if (!empty($dueDate)) { $updateFields[] = "due_date = ?"; $params[] = $dueDate; }
if (!empty($status)) { $updateFields[] = "status = ?"; $params[] = $status; }
if ($progress !== null) { $updateFields[] = "progress = ?"; $params[] = $progress; }
if ($instructions !== null) { $updateFields[] = "instructions = ?"; $params[] = $instructions; }
if ($expectedOutcome !== null) { $updateFields[] = "expected_outcome = ?"; $params[] = $expectedOutcome; }

if (empty($updateFields)) {
    jsonError('No fields to update.', 422);
}

$updateFields[] = "updated_at = NOW()";
$params[] = $taskId;

$sql = "UPDATE tasks SET " . implode(', ', $updateFields) . " WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

logActivity(
    $pdo,
    (int)$supervisor['id'],
    'task_updated',
    "Supervisor {$supervisor['full_name']} updated task ID {$taskId}",
    $taskId
);

jsonSuccess('Task updated successfully');
