<?php
/**
 * InternFlow - Toggle User Status (Active / Inactive)
 * Method: POST
 * Body: { "id": 2, "status": "active|inactive" }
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

$targetUserId = (int)($input['id'] ?? 0);
$status = strtolower(trim((string)($input['status'] ?? '')));

if (!$targetUserId) {
    jsonError('User ID is required.', 422);
}

if (!in_array($status, ['active', 'inactive'], true)) {
    jsonError('Invalid status specified.', 422);
}

// Cannot deactivate self
if ($targetUserId === (int)$supervisor['id']) {
    jsonError('You cannot deactivate your own supervisor account.', 400);
}

$stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE id = ?");
$stmt->execute([$targetUserId]);
$user = $stmt->fetch();

if (!$user) {
    jsonError('User not found.', 404);
}

$updateStmt = $pdo->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
$updateStmt->execute([$status, $targetUserId]);

logActivity(
    $pdo,
    (int)$supervisor['id'],
    'user_status_changed',
    "Supervisor {$supervisor['full_name']} changed {$user['full_name']}'s status to {$status}"
);

jsonSuccess("User status successfully updated to {$status}");
