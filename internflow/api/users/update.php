<?php
/**
 * InternFlow - Update User Profile API
 * Method: POST
 * Body: { "id": 1, "full_name": "...", "phone": "...", "bio": "...", ... }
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

$targetUserId = isset($input['id']) ? (int)$input['id'] : (int)$currentUser['id'];

// Permissions: Intern can ONLY edit their own profile (name, phone, bio)
if ($currentUser['role'] === 'intern' && $targetUserId !== (int)$currentUser['id']) {
    jsonError('Access denied.', 403);
}

$fullName = trim((string)($input['full_name'] ?? ''));
$phone = trim((string)($input['phone'] ?? ''));
$bio = trim((string)($input['bio'] ?? ''));

if (empty($fullName)) {
    jsonError('Full name cannot be empty.', 422);
}

if ($currentUser['role'] === 'supervisor') {
    // Supervisor can also update academic / position data
    $university = trim((string)($input['university'] ?? ''));
    $department = trim((string)($input['department'] ?? ''));
    $position = trim((string)($input['internship_position'] ?? ($input['position'] ?? '')));
    $startDate = !empty($input['start_date']) ? (string)$input['start_date'] : null;
    $endDate = !empty($input['end_date']) ? (string)$input['end_date'] : null;

    $stmt = $pdo->prepare("
        UPDATE users
        SET full_name = ?, phone = ?, bio = ?,
            university = COALESCE(?, university),
            department = COALESCE(?, department),
            internship_position = COALESCE(?, internship_position),
            start_date = COALESCE(?, start_date),
            end_date = COALESCE(?, end_date),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([
        $fullName,
        $phone ?: null,
        $bio ?: null,
        $university ?: null,
        $department ?: null,
        $position ?: null,
        $startDate,
        $endDate,
        $targetUserId
    ]);
} else {
    // Intern permitted fields
    $stmt = $pdo->prepare("
        UPDATE users
        SET full_name = ?, phone = ?, bio = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$fullName, $phone ?: null, $bio ?: null, $targetUserId]);
}

// Update session name if updating own profile
if ($targetUserId === (int)$currentUser['id']) {
    $_SESSION['name'] = $fullName;
}

logActivity($pdo, (int)$currentUser['id'], 'profile_updated', "Updated profile details for user ID {$targetUserId}");

jsonSuccess('Profile updated successfully');
