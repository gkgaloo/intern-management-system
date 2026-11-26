<?php
/**
 * InternFlow - Logout API
 * Method: POST / GET
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (isLoggedIn()) {
    $pdo = getDBConnection();
    $userId = (int)$_SESSION['user_id'];
    logActivity($pdo, $userId, 'logout', "User logged out");
}

logoutUser();

jsonSuccess('Logged out successfully', [
    'redirect' => 'login.html'
]);
