<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

if (empty($_SESSION['2fa_pending_user'])) redirect('login.php');

$error = '';
$user_id = (int)$_SESSION['2fa_pending_user'];

// Get user info
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) redirect('login.php');

// Mask email
$parts  = explode('@', $user['email']);
$masked = substr($parts[0], 0, 2) . str_repeat('*', max(strlen($parts[0])-2, 3)) . '@' . $parts[1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $code = preg_replace('/\D/', '', $_POST['otp_code'] ?? '');

    $st = $pdo->prepare('SELECT * FROM twofa_codes WHERE user_id = ? AND code = ? AND used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
    $st->execute([$user_id, $code]);
    $row = $st->fetch();

    if ($row) {
        // Mark code used
        $pdo->prepare('UPDATE twofa_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);

        // Login
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        unset($_SESSION['2fa_pending_user']);

        $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

        flash('success', 'Welcome back, ' . ($user['full_name'] ?: $user['username']) . '!', 'success');
        redirect('dashboard.php');
    } else {
        $error = 'Invalid or expired code. Please try again.';
    }
}

// Resend
if (isset($_GET['resend'])) {
    require_once __DIR__ . '/includes/email.php';
    $code = gen_otp();
    $exp  = date('Y-m-d H:i:s', time() + 600);
    $pdo->prepare('DELETE FROM twofa_codes WHERE user_id = ?')->execute([$user_id]);
    $pdo->prepare('INSERT INTO twofa_codes (user_id, code, expires_at) VALUES (?,?,?)')->execute([$user_id, $code, $exp]);
    email_2fa($user['email'], $user['full_name'] ?: $user['username'], $code);
    flash('success', 'A new code has been sent to your email.', 'success');
    redirect('2fa-verify.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Two-Factor Authentication — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">Pay<span>Flow</span><small>Two-Factor Authentication</small></div>
    <div style="text-align:center;margin-bottom:8px;font-size:3rem;">📲</div>
    <h2 style="text-align:center;margin-bottom:8px;font-size:1.3rem;">Verify Your Identity</h2>
    <p style="text-align:center;font-size:.9rem;margin-bottom:24px;">
      We sent a 6-digit code to <strong style="color:var(--text)"><?= e($masked) ?></strong><br>
      Code expires in 10 minutes.
    </p>

    <?= render_flash('success') ?>
    <?php if ($error): ?>
    <div class="alert alert-danger"><span class="alert-icon">✕</span> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="otp_code" id="otp_code">

      <div class="otp-inputs">
        <?php for ($i=0;$i<6;$i++): ?>
        <input type="text" class="otp-input" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="one-time-code">
        <?php endfor; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Verify Code</button>
    </form>

    <div class="auth-footer" style="margin-top:20px">
      Didn't receive the code? <a href="2fa-verify.php?resend=1">Resend</a>
      &nbsp;·&nbsp;
      <a href="login.php">Back to login</a>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
