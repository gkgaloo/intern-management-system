<?php
/**
 * InternFlow - Supervisor Reset User Password API
 * Method: POST
 * Body: { "user_id": 2 }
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

$targetUserId = (int)($input['user_id'] ?? 0);
if (!$targetUserId) {
    jsonError('User ID is required.', 422);
}

$stmt = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE id = ?");
$stmt->execute([$targetUserId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    jsonError('User not found.', 404);
}

// Generate new temporary password
$tempPassword = generateTemporaryPassword(10);
$hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);

$updateStmt = $pdo->prepare("
    UPDATE users
    SET password = ?, must_change_password = 1, updated_at = NOW()
    WHERE id = ?
");
$updateStmt->execute([$hashedPassword, $targetUserId]);

logActivity(
    $pdo,
    (int)$supervisor['id'],
    'password_reset_by_admin',
    "Supervisor {$supervisor['full_name']} reset temporary password for {$targetUser['full_name']}"
);

createNotification(
    $pdo,
    $targetUserId,
    "Password Reset by Supervisor",
    "Your supervisor has generated a temporary password for your account. You will be prompted to update it on your next login.",
    'account_updated'
);

jsonSuccess('Password reset successfully', [
    'user_id'            => $targetUserId,
    'full_name'          => $targetUser['full_name'],
    'email'              => $targetUser['email'],
    'temporary_password' => $tempPassword
]);
