<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
redirect_if_logged_in();

$errors = [];
$data   = ['full_name'=>'','username'=>'','email'=>'','phone'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $username  = strtolower(trim($_POST['username'] ?? ''));
    $email     = clean_email($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    $data = compact('full_name','username','email','phone');

    if (strlen($full_name) < 2) $errors['full_name'] = 'Full name must be at least 2 characters.';
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) $errors['username'] = 'Username: 3-30 chars, letters/numbers/underscores only.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
    if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors['confirm'] = 'Passwords do not match.';

    if (empty($errors)) {
        // Check uniqueness
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $st->execute([$email, $username]);
        $existing = $st->fetch();

        if ($existing) {
            $errors['email'] = 'Email or username is already registered.';
        } else {
            $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $token = gen_token();

            $ins = $pdo->prepare('INSERT INTO users (full_name, username, email, phone, password, verification_token) VALUES (?,?,?,?,?,?)');
            $ins->execute([$full_name, $username, $email, $phone, $hash, $token]);

            $user_id = (int)$pdo->lastInsertId();
            email_welcome($email, $full_name);

            // Auto-login
            $_SESSION['user_id']   = $user_id;
            $_SESSION['username']  = $username;
            $_SESSION['full_name'] = $full_name;

            flash('success', 'Welcome to PayFlow, ' . $full_name . '! 🎉', 'success');
            redirect('dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">Pay<span>Flow</span><small>Create your free account</small></div>

    <?= render_flash('error') ?>

    <?php if ($errors): ?>
    <div class="alert alert-danger">
      <span class="alert-icon">✕</span>
      <?= e(reset($errors)) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <div class="input-group">
            <span class="input-icon">👤</span>
            <input type="text" name="full_name" class="form-control <?= isset($errors['full_name'])?'border-danger':'' ?>"
                   value="<?= e($data['full_name']) ?>" placeholder="John Smith" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Username</label>
          <div class="input-group">
            <span class="input-icon">@</span>
            <input type="text" name="username" class="form-control <?= isset($errors['username'])?'border-danger':'' ?>"
                   value="<?= e($data['username']) ?>" placeholder="johnsmith" required>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="input-group">
          <span class="input-icon">✉</span>
          <input type="email" name="email" class="form-control <?= isset($errors['email'])?'border-danger':'' ?>"
                 value="<?= e($data['email']) ?>" placeholder="you@example.com" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Phone Number <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
        <div class="input-group">
          <span class="input-icon">📱</span>
          <input type="tel" name="phone" class="form-control" value="<?= e($data['phone']) ?>" placeholder="+1 234 567 8900">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-group">
          <span class="input-icon">🔒</span>
          <input type="password" id="password" name="password" class="form-control <?= isset($errors['password'])?'border-danger':'' ?>"
                 placeholder="Min. 8 characters" required>
          <button type="button" class="input-group-right pwd-toggle" style="background:none;border:none;cursor:pointer;font-size:1rem;color:var(--text-muted)">👁</button>
        </div>
        <div class="password-strength mt-1"><div class="password-strength-bar"></div></div>
      </div>

      <div class="form-group">
        <label class="form-label">Confirm Password</label>
        <div class="input-group">
          <span class="input-icon">🔒</span>
          <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm'])?'border-danger':'' ?>"
                 placeholder="Repeat your password" required>
        </div>
      </div>

      <div style="margin-bottom:20px;font-size:.82rem;color:var(--text-muted)">
        By signing up you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
    </form>

    <div class="auth-footer">
      Already have an account? <a href="login.php">Log in</a>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
