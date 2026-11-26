<?php
/**
 * InternFlow - Mark Single Notification as Read API
 * Method: POST
 * Body: { "id": 1 }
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

$notifId = (int)($input['id'] ?? 0);
if (!$notifId) {
    jsonError('Notification ID is required.', 422);
}

$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->execute([$notifId, (int)$currentUser['id']]);

jsonSuccess('Notification marked as read');
