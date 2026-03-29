<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
redirect_if_logged_in();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$login || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        // Find by email or username
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND status = "active" LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // 2FA check
            if ($user['twofa_enabled']) {
                // Generate OTP
                $code = gen_otp();
                $exp  = date('Y-m-d H:i:s', time() + 600);
                // Delete old codes
                $pdo->prepare('DELETE FROM twofa_codes WHERE user_id = ?')->execute([$user['id']]);
                $pdo->prepare('INSERT INTO twofa_codes (user_id, code, expires_at) VALUES (?,?,?)')->execute([$user['id'], $code, $exp]);
                email_2fa($user['email'], $user['full_name'] ?: $user['username'], $code);

                // Store pending user in session
                $_SESSION['2fa_pending_user'] = $user['id'];
                redirect('2fa-verify.php');
            }

            // Direct login
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];

            // Update last_login
            $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

            flash('success', 'Welcome back, ' . ($user['full_name'] ?: $user['username']) . '!', 'success');
            redirect('dashboard.php');
        } else {
            $error = 'Invalid email/username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log In — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">Pay<span>Flow</span><small>Sign in to your account</small></div>

    <?= render_flash('error') ?>
    <?= render_flash('success') ?>

    <?php if ($error): ?>
    <div class="alert alert-danger">
      <span class="alert-icon">✕</span> <?= e($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

      <div class="form-group">
        <label class="form-label">Email or Username</label>
        <div class="input-group">
          <span class="input-icon">👤</span>
          <input type="text" name="login" class="form-control" placeholder="you@example.com or username"
                 value="<?= e($_POST['login'] ?? '') ?>" autofocus required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" style="display:flex;justify-content:space-between">
          Password <a href="forgot-password.php" style="font-weight:400;color:var(--primary-light);font-size:.85rem">Forgot password?</a>
        </label>
        <div class="input-group">
          <span class="input-icon">🔒</span>
          <input type="password" name="password" id="password" class="form-control" placeholder="Your password" required>
          <button type="button" class="input-group-right pwd-toggle" style="background:none;border:none;cursor:pointer;font-size:1rem;color:var(--text-muted)">👁</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">Log In</button>
    </form>

    <div class="auth-footer">
      New to PayFlow? <a href="signup.php">Create account</a>
    </div>

    <div style="margin-top:24px;padding:16px;background:rgba(79,70,229,.06);border:1px solid rgba(79,70,229,.15);border-radius:var(--radius-sm);font-size:.82rem;color:var(--text-muted);text-align:center;">
      🔒 Protected by 256-bit SSL encryption
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
