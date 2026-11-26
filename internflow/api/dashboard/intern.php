<?php
/**
 * InternFlow - Intern Dashboard API
 * Method: GET
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$intern = requireIntern($pdo);
$internId = (int)$intern['id'];

// Auto-update overdue tasks
autoUpdateOverdueTasks($pdo);

// 1. Intern Task Metrics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status IN ('pending', 'in_progress', 'under_review', 'revision_required') THEN 1 ELSE 0 END) as active_tasks,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
        SUM(CASE WHEN status = 'revision_required' THEN 1 ELSE 0 END) as revision_required,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue,
        ROUND(AVG(progress), 0) as avg_progress
    FROM tasks
    WHERE assigned_to = ?
");
$stmt->execute([$internId]);
$metrics = $stmt->fetch();

// Dynamic Overall progress
$overallProgress = calculateInternProgress($pdo, $internId);

// 2. Intern Assigned Tasks List
$tasksStmt = $pdo->prepare("
    SELECT id, title, description, category, priority, due_date, status, progress, created_at
    FROM tasks
    WHERE assigned_to = ?
    ORDER BY 
        CASE 
            WHEN status = 'under_review' THEN 1
            WHEN status = 'revision_required' THEN 2
            WHEN status = 'in_progress' THEN 3
            WHEN status = 'pending' THEN 4
            WHEN status = 'overdue' THEN 5
            ELSE 6
        END,
        due_date ASC
");
$tasksStmt->execute([$internId]);
$tasks = $tasksStmt->fetchAll();

// 3. Recent Supervisor Feedback
$fbStmt = $pdo->prepare("
    SELECT f.id, f.title, f.message, f.rating, f.created_at,
           t.id AS task_id, t.title AS task_title,
           u.full_name AS supervisor_name
    FROM feedback f
    JOIN tasks t ON f.task_id = t.id
    JOIN users u ON f.supervisor_id = u.id
    WHERE f.intern_id = ?
    ORDER BY f.created_at DESC
    LIMIT 3
");
$fbStmt->execute([$internId]);
$recentFeedback = $fbStmt->fetchAll();

// 4. Supervisor Details
$supStmt = $pdo->prepare("
    SELECT id, full_name, email, phone, department, internship_position
    FROM users
    WHERE id = ? OR (role = 'supervisor' AND status = 'active')
    LIMIT 1
");
$supStmt->execute([(int)($intern['created_by'] ?? 1)]);
$supervisor = $supStmt->fetch();

jsonSuccess('Intern dashboard data retrieved', [
    'metrics' => [
        'total_tasks'       => (int)($metrics['total_tasks'] ?? 0),
        'active_tasks'      => (int)($metrics['active_tasks'] ?? 0),
        'in_progress'       => (int)($metrics['in_progress'] ?? 0),
        'under_review'      => (int)($metrics['under_review'] ?? 0),
        'revision_required' => (int)($metrics['revision_required'] ?? 0),
        'completed'         => (int)($metrics['completed'] ?? 0),
        'overdue'           => (int)($metrics['overdue'] ?? 0),
        'overall_progress'  => $overallProgress
    ],
    'tasks'           => $tasks,
    'recent_feedback' => $recentFeedback,
    'supervisor'      => $supervisor,
    'intern_info'     => [
        'start_date' => $intern['start_date'],
        'end_date'   => $intern['end_date'],
        'university' => $intern['university'],
        'position'   => $intern['internship_position']
    ]
]);
