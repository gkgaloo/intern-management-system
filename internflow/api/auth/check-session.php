<?php
/**
 * InternFlow - Check Session API
 * Method: GET
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

$pdo = getDBConnection();
$user = requireLogin($pdo);

jsonSuccess('Session active', [
    'user' => [
        'id'                   => (int)$user['id'],
        'full_name'            => $user['full_name'],
        'email'                => $user['email'],
        'phone'                => $user['phone'],
        'role'                 => $user['role'],
        'university'           => $user['university'],
        'department'           => $user['department'],
        'internship_position'  => $user['internship_position'],
        'profile_image'        => $user['profile_image'],
        'status'               => $user['status'],
        'must_change_password' => (int)$user['must_change_password'],
        'start_date'           => $user['start_date'],
        'end_date'             => $user['end_date'],
        'bio'                  => $user['bio']
    ],
    'csrf_token' => getCsrfToken()
]);
