<?php
/**
 * InternFlow - List Tasks API
 * Method: GET
 * Params: ?status=...&priority=...&category=...&intern_id=...&search=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);

// Auto-update overdue tasks
autoUpdateOverdueTasks($pdo);

$statusFilter = $_GET['status'] ?? 'all';
$priorityFilter = $_GET['priority'] ?? 'all';
$categoryFilter = $_GET['category'] ?? 'all';
$internFilter = isset($_GET['intern_id']) ? (int)$_GET['intern_id'] : 0;
$searchQuery = trim($_GET['search'] ?? '');

$sql = "
    SELECT t.id, t.title, t.description, t.category, t.priority, t.start_date, t.due_date,
           t.expected_outcome, t.status, t.progress, t.created_at, t.updated_at,
           u_assign.id AS intern_id, u_assign.full_name AS intern_name, u_assign.email AS intern_email,
           u_assign.internship_position AS intern_position,
           u_create.full_name AS created_by_name
    FROM tasks t
    JOIN users u_assign ON t.assigned_to = u_assign.id
    JOIN users u_create ON t.created_by = u_create.id
    WHERE 1=1
";

$params = [];

// Intern access restriction: ONLY own tasks
if ($currentUser['role'] === 'intern') {
    $sql .= " AND t.assigned_to = ?";
    $params[] = (int)$currentUser['id'];
} elseif ($internFilter > 0) {
    $sql .= " AND t.assigned_to = ?";
    $params[] = $internFilter;
}

if ($statusFilter !== 'all') {
    $sql .= " AND t.status = ?";
    $params[] = $statusFilter;
}

if ($priorityFilter !== 'all') {
    $sql .= " AND t.priority = ?";
    $params[] = $priorityFilter;
}

if ($categoryFilter !== 'all') {
    $sql .= " AND t.category = ?";
    $params[] = $categoryFilter;
}

if (!empty($searchQuery)) {
    $sql .= " AND (t.title LIKE ? OR t.description LIKE ? OR t.category LIKE ? OR u_assign.full_name LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY t.due_date ASC, t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

foreach ($tasks as &$t) {
    $t['id'] = (int)$t['id'];
    $t['intern_id'] = (int)$t['intern_id'];
    $t['progress'] = (int)$t['progress'];
}

jsonSuccess('Tasks retrieved successfully', [
    'tasks' => $tasks,
    'total' => count($tasks)
]);
