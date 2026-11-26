<?php
/**
 * InternFlow - Reports & Analytics API (Supervisor only)
 * Method: GET
 * Params: ?intern_id=...&start_date=...&end_date=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$supervisor = requireSupervisor($pdo);

autoUpdateOverdueTasks($pdo);

$internFilter = isset($_GET['intern_id']) ? (int)$_GET['intern_id'] : 0;
$startDate = $_GET['start_date'] ?? null;
$endDate = $_GET['end_date'] ?? null;

// Base Task Query
$taskSql = "SELECT * FROM tasks WHERE 1=1";
$params = [];

if ($internFilter > 0) {
    $taskSql .= " AND assigned_to = ?";
    $params[] = $internFilter;
}

if (!empty($startDate)) {
    $taskSql .= " AND created_at >= ?";
    $params[] = $startDate . ' 00:00:00';
}

if (!empty($endDate)) {
    $taskSql .= " AND created_at <= ?";
    $params[] = $endDate . ' 23:59:59';
}

$stmt = $pdo->prepare($taskSql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$totalTasks = count($tasks);
$completedTasks = 0;
$pendingTasks = 0;
$inProgressTasks = 0;
$underReviewTasks = 0;
$revisionTasks = 0;
$overdueTasks = 0;
$totalProgress = 0;

foreach ($tasks as $t) {
    $status = $t['status'];
    $totalProgress += (int)$t['progress'];

    if ($status === 'completed') $completedTasks++;
    elseif ($status === 'pending') $pendingTasks++;
    elseif ($status === 'in_progress') $inProgressTasks++;
    elseif ($status === 'under_review') $underReviewTasks++;
    elseif ($status === 'revision_required') $revisionTasks++;
    elseif ($status === 'overdue') $overdueTasks++;
}

$avgProgress = $totalTasks > 0 ? (int)round($totalProgress / $totalTasks) : 0;
$completionRate = $totalTasks > 0 ? (int)round(($completedTasks / $totalTasks) * 100) : 0;

// Submissions count
$subsCountStmt = $pdo->query("SELECT COUNT(*) FROM submissions");
$totalSubmissions = (int)$subsCountStmt->fetchColumn();

// Interns breakdown table
$internsStmt = $pdo->query("
    SELECT u.id, u.full_name, u.email, u.university, u.department, u.internship_position, u.status,
           COUNT(t.id) AS total_tasks,
           SUM(CASE WHEN t.status IN ('in_progress', 'under_review', 'revision_required') THEN 1 ELSE 0 END) AS active_tasks,
           SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks,
           ROUND(COALESCE(AVG(t.progress), 0), 0) AS overall_progress
    FROM users u
    LEFT JOIN tasks t ON u.id = t.assigned_to
    WHERE u.role = 'intern'
    GROUP BY u.id
    ORDER BY u.full_name ASC
");
$internBreakdown = $internsStmt->fetchAll();

foreach ($internBreakdown as &$i) {
    $i['id'] = (int)$i['id'];
    $i['total_tasks'] = (int)($i['total_tasks'] ?? 0);
    $i['active_tasks'] = (int)($i['active_tasks'] ?? 0);
    $i['completed_tasks'] = (int)($i['completed_tasks'] ?? 0);
    $i['overall_progress'] = (int)($i['overall_progress'] ?? 0);
}

jsonSuccess('Analytics report generated', [
    'summary' => [
        'total_tasks'        => $totalTasks,
        'completed_tasks'    => $completedTasks,
        'pending_tasks'      => $pendingTasks,
        'in_progress_tasks'  => $inProgressTasks,
        'under_review_tasks' => $underReviewTasks,
        'revision_tasks'     => $revisionTasks,
        'overdue_tasks'      => $overdueTasks,
        'avg_progress'       => $avgProgress,
        'completion_rate'    => $completionRate,
        'total_submissions'  => $totalSubmissions
    ],
    'intern_breakdown' => $internBreakdown
]);
