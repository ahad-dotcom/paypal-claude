<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
redirect_if_logged_in();

$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = clean_email($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token   = gen_token();
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?')
                ->execute([$token, $expires, $user['id']]);

            $link = APP_URL . '/reset-password.php?token=' . $token;
            email_reset($email, $user['full_name'] ?: $user['username'], $link);
        }
        // Always show success to prevent user enumeration
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">Pay<span>Flow</span><small>Reset your password</small></div>

    <?php if ($success): ?>
    <div class="alert alert-success" style="text-align:center;">
      <span class="alert-icon">✓</span>
      If that email is registered, you'll receive a reset link shortly. Check your inbox.
    </div>
    <a href="login.php" class="btn btn-outline btn-block" style="margin-top:8px">Back to Login</a>
    <?php else: ?>

    <h2 style="margin-bottom:8px;">Forgot Password?</h2>
    <p style="margin-bottom:24px;">Enter your email and we'll send you a link to reset your password.</p>

    <?php if ($error): ?>
    <div class="alert alert-danger"><span class="alert-icon">✕</span> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="input-group">
          <span class="input-icon">✉</span>
          <input type="email" name="email" class="form-control" placeholder="you@example.com"
                 value="<?= e($_POST['email'] ?? '') ?>" autofocus required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Send Reset Link</button>
    </form>

    <div class="auth-footer"><a href="login.php">← Back to Login</a></div>
    <?php endif; ?>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
