<?php
/**
 * InternFlow - Login API
 * Method: POST
 * Body: { "email": "...", "password": "...", "remember_me": false }
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$input = getJsonInput();
$email = trim((string)($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');
$rememberMe = !empty($input['remember_me']);

if (empty($email) || empty($password)) {
    jsonError('Email and password are required.', 422);
}

if (!validateEmail($email)) {
    jsonError('Invalid email format.', 422);
}

$pdo = getDBConnection();
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

// Rate limiting check (max 5 failed attempts in 10 minutes)
if (!checkRateLimit($pdo, $ip, $email, 5, 10)) {
    jsonError('Too many failed login attempts. Please wait 10 minutes before trying again.', 429);
}

// Fetch user by email
$stmt = $pdo->prepare("
    SELECT id, full_name, email, password, role, university, department,
           internship_position, profile_image, status, must_change_password,
           start_date, end_date, bio
    FROM users
    WHERE email = ?
    LIMIT 1
");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Verify credentials
if (!$user || !password_verify($password, $user['password'])) {
    recordLoginAttempt($pdo, $ip, $email);
    jsonError('Invalid email address or password.', 401);
}

// Check if account is active
if ($user['status'] !== 'active') {
    jsonError('Your account has been deactivated. Please contact your supervisor.', 403);
}

// Clear previous failed attempts
clearLoginAttempts($pdo, $ip, $email);

// Log user in and regenerate session ID
loginUser($user, $rememberMe);

// Record activity
logActivity($pdo, (int)$user['id'], 'login', "User {$user['full_name']} logged in successfully");

// Determine target redirect
$redirect = 'pages/supervisor-dashboard.html';
if ((int)$user['must_change_password'] === 1) {
    $redirect = 'change-password.html';
} elseif ($user['role'] === 'intern') {
    $redirect = 'pages/intern-dashboard.html';
}

jsonSuccess('Login successful', [
    'user' => [
        'id'                   => (int)$user['id'],
        'full_name'            => $user['full_name'],
        'email'                => $user['email'],
        'role'                 => $user['role'],
        'must_change_password' => (int)$user['must_change_password'],
        'internship_position'  => $user['internship_position'],
        'department'           => $user['department'],
        'university'           => $user['university']
    ],
    'csrf_token' => getCsrfToken(),
    'redirect'   => $redirect
]);
