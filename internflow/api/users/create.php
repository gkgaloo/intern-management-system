<?php
/**
 * InternFlow - Create User API (Intern or Supervisor)
 * Method: POST
 * Body: { "full_name": "...", "email": "...", "phone": "...", "role": "intern|supervisor", ... }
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

$fullName = trim((string)($input['full_name'] ?? ''));
$email = trim((string)($input['email'] ?? ''));
$phone = trim((string)($input['phone'] ?? ''));
$role = strtolower(trim((string)($input['role'] ?? 'intern')));
$university = trim((string)($input['university'] ?? ''));
$department = trim((string)($input['department'] ?? ''));
$position = trim((string)($input['position'] ?? ($input['internship_position'] ?? '')));
$startDate = !empty($input['start_date']) ? (string)$input['start_date'] : null;
$endDate = !empty($input['end_date']) ? (string)$input['end_date'] : null;
$bio = trim((string)($input['bio'] ?? ''));

// Validate role
if (!in_array($role, ['intern', 'supervisor'], true)) {
    jsonError('Invalid role specified.', 422);
}

if (empty($fullName)) {
    jsonError('Full name is required.', 422);
}

if (empty($email) || !validateEmail($email)) {
    jsonError('A valid email address is required.', 422);
}

// Check for existing user
$checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$checkStmt->execute([$email]);
if ($checkStmt->fetch()) {
    jsonError('An account with this email address already exists.', 409);
}

// Generate temporary password
$tempPassword = generateTemporaryPassword(10);
$hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);
$mustChangePassword = 1;

$insertStmt = $pdo->prepare("
    INSERT INTO users (
        full_name, email, phone, password, role, university, department,
        internship_position, status, must_change_password, start_date,
        end_date, bio, created_by, created_at
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?,
        ?, 'active', ?, ?,
        ?, ?, ?, NOW()
    )
");

$insertStmt->execute([
    $fullName,
    $email,
    $phone ?: null,
    $hashedPassword,
    $role,
    $university ?: null,
    $department ?: null,
    $position ?: ($role === 'supervisor' ? 'Engineering Supervisor' : 'Engineering Intern'),
    $mustChangePassword,
    $startDate,
    $endDate,
    $bio ?: null,
    (int)$supervisor['id']
]);

$newUserId = (int)$pdo->lastInsertId();

// Create activity log
logActivity(
    $pdo,
    (int)$supervisor['id'],
    'user_created',
    "Supervisor {$supervisor['full_name']} created {$role} account for {$fullName} ({$email})"
);

// Create welcome notification for user
createNotification(
    $pdo,
    $newUserId,
    "Welcome to AppDiv InternFlow",
    "Your {$role} account has been created. Please complete your profile and update your password.",
    'account_created'
);

jsonSuccess('User account created successfully', [
    'user' => [
        'id'                  => $newUserId,
        'full_name'           => $fullName,
        'email'               => $email,
        'role'                => $role,
        'university'          => $university,
        'department'          => $department,
        'internship_position' => $position
    ],
    'temporary_password' => $tempPassword
], 201);
