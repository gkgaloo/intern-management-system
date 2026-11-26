<?php
/**
 * InternFlow - Supervisor Dashboard API
 * Method: GET
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$supervisor = requireSupervisor($pdo);

// Auto-update overdue tasks
autoUpdateOverdueTasks($pdo);

// 1. Metrics Calculation
// Interns
$internsStmt = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active FROM users WHERE role = 'intern'");
$internStats = $internsStmt->fetch();

// Tasks KPIs
$tasksStatsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status IN ('pending', 'in_progress', 'under_review', 'revision_required') THEN 1 ELSE 0 END) as active_tasks,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as pending_reviews,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
        SUM(CASE WHEN status = 'revision_required' THEN 1 ELSE 0 END) as revision_tasks,
        ROUND(AVG(progress), 0) as avg_progress
    FROM tasks
");
$taskStats = $tasksStatsStmt->fetch();

// 2. Recent Tasks (with assigned intern name & role)
$recentTasksStmt = $pdo->query("
    SELECT t.id, t.title, t.category, t.priority, t.due_date, t.status, t.progress,
           u.id AS intern_id, u.full_name AS intern_name, u.email AS intern_email,
           u.internship_position AS intern_position
    FROM tasks t
    JOIN users u ON t.assigned_to = u.id
    ORDER BY t.created_at DESC
    LIMIT 6
");
$recentTasks = $recentTasksStmt->fetchAll();

// 3. Submissions Queue (Pending reviews)
$pendingSubsStmt = $pdo->query("
    SELECT s.id, s.task_id, s.submission_number, s.progress_percentage, s.description,
           s.github_url, s.status, s.submitted_at,
           t.title AS task_title,
           u.id AS intern_id, u.full_name AS intern_name, u.email AS intern_email
    FROM submissions s
    JOIN tasks t ON s.task_id = t.id
    JOIN users u ON s.intern_id = u.id
    WHERE s.status = 'under_review'
    ORDER BY s.submitted_at DESC
    LIMIT 6
");
$pendingSubmissions = $pendingSubsStmt->fetchAll();

// 4. Activity Logs (Recent 8)
$activityStmt = $pdo->query("
    SELECT a.id, a.action, a.description, a.related_task_id, a.related_submission_id,
           a.created_at, u.full_name AS user_name, u.role AS user_role
    FROM activity_logs a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 8
");
$recentActivity = $activityStmt->fetchAll();

jsonSuccess('Supervisor dashboard data retrieved', [
    'metrics' => [
        'total_interns'     => (int)($internStats['total'] ?? 0),
        'active_interns'    => (int)($internStats['active'] ?? 0),
        'total_tasks'       => (int)($taskStats['total_tasks'] ?? 0),
        'active_tasks'      => (int)($taskStats['active_tasks'] ?? 0),
        'pending_reviews'   => (int)($taskStats['pending_reviews'] ?? 0),
        'completed_tasks'   => (int)($taskStats['completed_tasks'] ?? 0),
        'overdue_tasks'     => (int)($taskStats['overdue_tasks'] ?? 0),
        'pending_tasks'     => (int)($taskStats['pending_tasks'] ?? 0),
        'in_progress_tasks' => (int)($taskStats['in_progress_tasks'] ?? 0),
        'revision_tasks'    => (int)($taskStats['revision_tasks'] ?? 0),
        'avg_progress'      => (int)($taskStats['avg_progress'] ?? 0)
    ],
    'recent_tasks'       => $recentTasks,
    'pending_reviews'    => $pendingSubmissions,
    'recent_activity'    => $recentActivity
]);
