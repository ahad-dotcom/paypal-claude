<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
redirect_if_logged_in();

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$done  = false;

if (!$token) { flash('error', 'Invalid reset link.', 'danger'); redirect('login.php'); }

// Validate token
$stmt = $pdo->prepare('SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1');
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) { flash('error', 'Reset link is invalid or has expired.', 'danger'); redirect('login.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (strlen($password) < 8) $error = 'Password must be at least 8 characters.';
    elseif ($password !== $confirm) $error = 'Passwords do not match.';
    else {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?')
            ->execute([$hash, $user['id']]);
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">Pay<span>Flow</span><small>Create a new password</small></div>

    <?php if ($done): ?>
    <div class="alert alert-success"><span class="alert-icon">✓</span> Password reset successfully!</div>
    <p style="text-align:center;margin-bottom:20px">You can now log in with your new password.</p>
    <a href="login.php" class="btn btn-primary btn-block">Log In Now</a>
    <?php else: ?>

    <h2 style="margin-bottom:8px;">Set New Password</h2>
    <p style="margin-bottom:24px;">Choose a strong password for your account.</p>

    <?php if ($error): ?>
    <div class="alert alert-danger"><span class="alert-icon">✕</span> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <div class="form-group">
        <label class="form-label">New Password</label>
        <div class="input-group">
          <span class="input-icon">🔒</span>
          <input type="password" id="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
          <button type="button" class="input-group-right pwd-toggle" style="background:none;border:none;cursor:pointer;font-size:1rem;color:var(--text-muted)">👁</button>
        </div>
        <div class="password-strength mt-1"><div class="password-strength-bar"></div></div>
      </div>

      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <div class="input-group">
          <span class="input-icon">🔒</span>
          <input type="password" name="confirm" class="form-control" placeholder="Repeat new password" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Reset Password</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
