<?php
/**
 * InternFlow - Forgot / Reset Password API
 * Method: POST
 * Body: { "action": "request|reset", "email": "...", "new_password": "..." }
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$input = getJsonInput();
$action = (string)($input['action'] ?? 'request');
$email = trim((string)($input['email'] ?? ''));

if (empty($email) || !validateEmail($email)) {
    jsonError('A valid email address is required.', 422);
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT id, full_name, email, status FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    jsonError('No account found with this email address.', 404);
}

if ($user['status'] !== 'active') {
    jsonError('This account is currently deactivated. Contact your supervisor.', 403);
}

if ($action === 'request') {
    // Generate verification code
    $code = (string) random_int(100000, 999999);
    startSecureSession();
    $_SESSION['reset_code'] = $code;
    $_SESSION['reset_email'] = $user['email'];
    $_SESSION['reset_time'] = time();

    jsonSuccess('Reset verification code generated', [
        'email'      => $user['email'],
        'reset_code' => $code
    ]);
} elseif ($action === 'reset') {
    $newPassword = (string)($input['new_password'] ?? '');

    if (empty($newPassword) || !validatePassword($newPassword)) {
        jsonError('New password must be at least 6 characters in length.', 422);
    }

    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $upStmt = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0, updated_at = NOW() WHERE id = ?");
    $upStmt->execute([$newHash, $user['id']]);

    logActivity($pdo, (int)$user['id'], 'password_reset', "User {$user['full_name']} reset their password");

    jsonSuccess('Password reset successfully. You can now login with your new credentials.');
} else {
    jsonError('Invalid action.', 400);
}
