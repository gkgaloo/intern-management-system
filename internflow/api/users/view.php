<?php
/**
 * InternFlow - View User Profile API
 * Method: GET
 * Params: ?id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = getDBConnection();
$currentUser = requireLogin($pdo);

$targetUserId = isset($_GET['id']) ? (int)$_GET['id'] : (int)$currentUser['id'];

// Permission check: Intern can only view own profile or supervisor details
if ($currentUser['role'] === 'intern' && $targetUserId !== (int)$currentUser['id']) {
    $checkStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $checkStmt->execute([$targetUserId]);
    $targetRole = $checkStmt->fetchColumn();
    if ($targetRole !== 'supervisor') {
        jsonError('Access denied.', 403);
    }
}

$stmt = $pdo->prepare("
    SELECT id, full_name, email, phone, role, university, department,
           internship_position, profile_image, status, must_change_password,
           start_date, end_date, bio, created_at
    FROM users
    WHERE id = ?
");
$stmt->execute([$targetUserId]);
$user = $stmt->fetch();

if (!$user) {
    jsonError('User not found.', 404);
}

// Attach calculated metrics if intern
$user['id'] = (int)$user['id'];
if ($user['role'] === 'intern') {
    $user['overall_progress'] = calculateInternProgress($pdo, $user['id']);
}

jsonSuccess('User details retrieved', [
    'user' => $user
]);
