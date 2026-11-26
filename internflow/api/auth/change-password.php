<?php
/**
 * InternFlow - Change Password API
 * Method: POST
 * Body: { "current_password": "...", "new_password": "...", "confirm_password": "..." }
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
$currentUser = requireLogin($pdo);

$currentPassword = (string)($input['current_password'] ?? '');
$newPassword = (string)($input['new_password'] ?? '');
$confirmPassword = (string)($input['confirm_password'] ?? '');

if (empty($currentPassword) || empty($newPassword)) {
    jsonError('Current password and new password are required.', 422);
}

if (!empty($confirmPassword) && $newPassword !== $confirmPassword) {
    jsonError('New passwords do not match.', 422);
}

if (!validatePassword($newPassword)) {
    jsonError('New password must be at least 6 characters in length.', 422);
}

// Fetch user's stored password hash
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$currentUser['id']]);
$storedHash = $stmt->fetchColumn();

if (!$storedHash || !password_verify($currentPassword, (string)$storedHash)) {
    jsonError('The current password entered is incorrect.', 400);
}

// Hash and update
$newHash = password_hash($newPassword, PASSWORD_BCRYPT);
$updateStmt = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0, updated_at = NOW() WHERE id = ?");
$updateStmt->execute([$newHash, $currentUser['id']]);

// Update active session flag
$_SESSION['must_change_password'] = 0;

logActivity($pdo, (int)$currentUser['id'], 'password_changed', "User {$currentUser['full_name']} changed account password");

$redirect = $currentUser['role'] === 'supervisor' ? 'pages/supervisor-dashboard.html' : 'pages/intern-dashboard.html';

jsonSuccess('Password updated successfully', [
    'redirect' => $redirect
]);
