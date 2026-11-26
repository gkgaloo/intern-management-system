<?php
/**
 * InternFlow - Database Connection Test Script
 * You can run this from command line or view in browser at:
 * http://localhost/Intern%20task%20flow/internflow/test_db.php
 */

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config/database.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>InternFlow — Database Connection Test</title>
  <style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #F8FAFC; color: #0F172A; padding: 40px 20px; line-height: 1.6; }
    .card { max-width: 680px; margin: 0 auto; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); padding: 32px; border: 1px solid #E2E8F0; }
    h1 { font-size: 1.5rem; margin-top: 0; color: #1E293B; display: flex; align-items: center; gap: 10px; }
    .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-weight: 700; font-size: 0.85rem; }
    .badge-success { background: #DCFCE7; color: #166534; }
    .badge-danger { background: #FEE2E2; color: #991B1B; }
    .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #F1F5F9; font-size: 0.95rem; }
    .info-row:last-child { border-bottom: none; }
    .btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4F46E5; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; }
    .btn:hover { background: #4338CA; }
    code { background: #F1F5F9; padding: 2px 6px; border-radius: 4px; font-family: Consolas, monospace; }
  </style>
</head>
<body>

<div class="card">
  <?php
  try {
      $pdo = getDBConnection();
      $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
      $taskCount = (int)$pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
      $subCount = (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
      ?>
      <h1>✅ Database Connection Successful!</h1>
      <p style="color:#64748B;">PHP successfully connected to MySQL using PDO.</p>

      <div style="margin-top: 24px;">
        <div class="info-row">
          <span><strong>Host / Server:</strong></span>
          <span><code><?= htmlspecialchars(DB_HOST) ?>:<?= htmlspecialchars(DB_PORT) ?></code></span>
        </div>
        <div class="info-row">
          <span><strong>Database Name:</strong></span>
          <span><code><?= htmlspecialchars(DB_NAME) ?></code></span>
        </div>
        <div class="info-row">
          <span><strong>Database Status:</strong></span>
          <span class="badge badge-success">CONNECTED</span>
        </div>
        <div class="info-row">
          <span><strong>Total Users in DB:</strong></span>
          <strong><?= $userCount ?> users</strong>
        </div>
        <div class="info-row">
          <span><strong>Total Tasks in DB:</strong></span>
          <strong><?= $taskCount ?> tasks</strong>
        </div>
        <div class="info-row">
          <span><strong>Total Submissions in DB:</strong></span>
          <strong><?= $subCount ?> submissions</strong>
        </div>
      </div>

      <div style="margin-top: 24px; text-align: center;">
        <a href="login.html" class="btn">👉 Go to Login Page</a>
      </div>
      <?php
  } catch (Exception $e) {
      ?>
      <h1>❌ Database Connection Failed</h1>
      <p style="color:#EF4444;"><?= htmlspecialchars($e->getMessage()) ?></p>
      <div style="margin-top: 16px; background: #FFFBEB; padding: 14px; border-radius: 8px; border: 1px solid #FDE68A; font-size: 0.9rem; color: #92400E;">
        <strong>Troubleshooting tips:</strong>
        <ul>
          <li>Make sure MySQL is started in XAMPP Control Panel.</li>
          <li>Check that the database <code>internflow</code> exists in phpMyAdmin.</li>
        </ul>
      </div>
      <?php
  }
  ?>
</div>

</body>
</html>
