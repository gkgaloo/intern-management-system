<?php
/**
 * InternFlow - List Users API
 * Method: GET
 * Params: ?role=intern|supervisor&status=active|inactive&search=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);

$roleFilter = $_GET['role'] ?? 'intern';
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery = trim($_GET['search'] ?? '');

// Interns can only fetch supervisor list for messaging/contact
if ($currentUser['role'] === 'intern') {
    $roleFilter = 'supervisor';
    $statusFilter = 'active';
}

$sql = "
    SELECT u.id, u.full_name, u.email, u.phone, u.role, u.university, u.department,
           u.internship_position, u.profile_image, u.status, u.must_change_password,
           u.start_date, u.end_date, u.created_at,
           COUNT(DISTINCT t.id) AS total_tasks,
           SUM(CASE WHEN t.status IN ('in_progress', 'under_review', 'revision_required') THEN 1 ELSE 0 END) AS active_tasks,
           SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks,
           ROUND(COALESCE(AVG(t.progress), 0), 0) AS overall_progress
    FROM users u
    LEFT JOIN tasks t ON u.id = t.assigned_to
    WHERE 1=1
";

$params = [];

if ($roleFilter !== 'all') {
    $sql .= " AND u.role = ?";
    $params[] = $roleFilter;
}

if ($statusFilter !== 'all') {
    $sql .= " AND u.status = ?";
    $params[] = $statusFilter;
}

if (!empty($searchQuery)) {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.university LIKE ? OR u.internship_position LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Clean password hash before sending
foreach ($users as &$u) {
    $u['id'] = (int)$u['id'];
    $u['total_tasks'] = (int)($u['total_tasks'] ?? 0);
    $u['active_tasks'] = (int)($u['active_tasks'] ?? 0);
    $u['completed_tasks'] = (int)($u['completed_tasks'] ?? 0);
    $u['overall_progress'] = (int)($u['overall_progress'] ?? 0);
    $u['must_change_password'] = (int)($u['must_change_password'] ?? 0);
}

jsonSuccess('Users retrieved successfully', [
    'users' => $users
]);
