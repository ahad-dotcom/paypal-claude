<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
require_login();

$user = current_user($pdo);
$uid  = $user['id'];
$tab  = $_GET['tab'] ?? 'profile';

// ── Profile Update ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'profile') {
    verify_csrf();
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = clean_email($_POST['email'] ?? '');

    if (strlen($full_name) < 2) {
        flash('error', 'Full name too short.', 'danger');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Invalid email address.', 'danger');
    } else {
        // Check email uniqueness
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $st->execute([$email, $uid]);
        if ($st->fetch()) {
            flash('error', 'That email is already in use.', 'danger');
        } else {
            $pdo->prepare('UPDATE users SET full_name=?, phone=?, email=? WHERE id=?')
                ->execute([$full_name, $phone, $email, $uid]);
            $_SESSION['full_name'] = $full_name;
            flash('success', 'Profile updated successfully!', 'success');
        }
    }
    redirect('settings.php?tab=profile');
}

// ── Password Change ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'password') {
    verify_csrf();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password'])) {
        flash('error', 'Current password is incorrect.', 'danger');
    } elseif (strlen($new) < 8) {
        flash('error', 'New password must be at least 8 characters.', 'danger');
    } elseif ($new !== $confirm) {
        flash('error', 'Passwords do not match.', 'danger');
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$hash, $uid]);
        flash('success', 'Password changed successfully!', 'success');
    }
    redirect('settings.php?tab=security');
}

// ── Toggle 2FA ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_2fa') {
    verify_csrf();
    $new_state = $user['twofa_enabled'] ? 0 : 1;
    $pdo->prepare('UPDATE users SET twofa_enabled=? WHERE id=?')->execute([$new_state, $uid]);
    flash('success', $new_state ? '2FA enabled! You\'ll get email codes on each login.' : '2FA disabled.', 'success');
    redirect('settings.php?tab=security');
}

$user     = current_user($pdo); // refresh
$initials = avatar_initials($user['full_name'] ?: $user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <aside class="sidebar">
    <div class="sidebar-logo">Pay<span>Flow</span></div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"       class="nav-item"><span class="nav-item-icon">🏠</span> Dashboard</a>
      <a href="send-money.php"      class="nav-item"><span class="nav-item-icon">💸</span> Send Money</a>
      <a href="request-money.php"   class="nav-item"><span class="nav-item-icon">📥</span> Request Money</a>
      <a href="wallet.php"          class="nav-item"><span class="nav-item-icon">💳</span> Wallet</a>
      <a href="transactions.php"    class="nav-item"><span class="nav-item-icon">📋</span> Transactions</a>
      <a href="settings.php"        class="nav-item active"><span class="nav-item-icon">⚙</span> Settings</a>
      <a href="logout.php"          class="nav-item" style="color:var(--danger)"><span class="nav-item-icon">🚪</span> Log Out</a>
    </nav>
    <div class="sidebar-user">
      <div class="user-avatar-sm"><?= e($initials) ?></div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= e($user['full_name'] ?: $user['username']) ?></div>
        <div class="sidebar-user-role">@<?= e($user['username']) ?></div>
      </div>
    </div>
  </aside>
  <div class="sidebar-overlay"></div>

  <main class="main-content">
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle topbar-btn">☰</button>
        <span class="topbar-title">Settings</span>
      </div>
      <div class="topbar-right">
        <div class="user-avatar-sm" style="width:36px;height:36px;font-size:.8rem;"><?= e($initials) ?></div>
      </div>
    </div>

    <div class="page-content">
      <?= render_flash('success') ?>
      <?= render_flash('error') ?>

      <div class="page-header"><h1>Account Settings ⚙</h1><p>Manage your profile, password, and security preferences</p></div>

      <!-- Tab nav -->
      <div style="display:flex;gap:6px;margin-bottom:24px;border-bottom:1px solid var(--border);padding-bottom:1px;">
        <?php foreach (['profile'=>'👤 Profile','security'=>'🔒 Security','notifications'=>'🔔 Notifications'] as $t=>$label): ?>
        <a href="?tab=<?= $t ?>" class="btn btn-sm <?= $tab===$t?'btn-primary':'btn-outline' ?>"
           style="border-bottom:none;border-radius:var(--radius-sm) var(--radius-sm) 0 0;"><?= $label ?></a>
        <?php endforeach; ?>
      </div>

      <!-- ── Profile Tab ────────────────────────────────────── -->
      <?php if ($tab === 'profile'): ?>
      <div class="grid-2" style="gap:24px;align-items:start;">
        <div class="card">
          <h3 style="margin-bottom:20px;">Personal Information</h3>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="profile">

            <!-- Avatar display -->
            <div style="text-align:center;margin-bottom:24px;">
              <div style="width:80px;height:80px;border-radius:50%;background:var(--gradient);display:inline-flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:700;color:#fff;box-shadow:var(--shadow-primary);">
                <?= e($initials) ?>
              </div>
              <div style="font-size:.8rem;color:var(--text-muted);margin-top:8px;">@<?= e($user['username']) ?></div>
            </div>

            <div class="form-group">
              <label class="form-label">Full Name</label>
              <div class="input-group">
                <span class="input-icon">👤</span>
                <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Email Address</label>
              <div class="input-group">
                <span class="input-icon">✉</span>
                <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Phone Number</label>
              <div class="input-group">
                <span class="input-icon">📱</span>
                <input type="tel" name="phone" class="form-control" value="<?= e($user['phone']) ?>" placeholder="+1 234 567 8900">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Username</label>
              <div class="input-group">
                <span class="input-icon">@</span>
                <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled style="opacity:.5;">
              </div>
              <div style="font-size:.75rem;color:var(--text-muted);margin-top:4px;">Username cannot be changed.</div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
          </form>
        </div>

        <div class="card">
          <h3 style="margin-bottom:16px;">Account Info</h3>
          <div style="display:flex;flex-direction:column;gap:14px;">
            <?php $info = [
              ['Member Since', date('F j, Y', strtotime($user['created_at']))],
              ['Account Status', '<span class="badge badge-success">Active</span>'],
              ['Last Login', $user['last_login'] ? date('M j, Y · H:i', strtotime($user['last_login'])) : 'First login'],
              ['Balance', '<strong style="color:#fff">$'.number_format($user['balance'],2).' USD</strong>'],
              ['2FA Status', $user['twofa_enabled'] ? '<span class="badge badge-success">Enabled</span>' : '<span class="badge badge-warning">Disabled</span>'],
            ];
            foreach ($info as [$label, $val]): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:var(--surface2);border-radius:var(--radius-sm);">
              <span style="color:var(--text-muted);font-size:.85rem;"><?= $label ?></span>
              <span style="font-size:.85rem;"><?= $val ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- ── Security Tab ───────────────────────────────────── -->
      <?php elseif ($tab === 'security'): ?>
      <div class="grid-2" style="gap:24px;align-items:start;">
        <!-- Change Password -->
        <div class="card">
          <h3 style="margin-bottom:20px;">Change Password</h3>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="password">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <div class="input-group">
                <span class="input-icon">🔒</span>
                <input type="password" name="current_password" class="form-control" required>
                <button type="button" class="input-group-right pwd-toggle" style="background:none;border:none;cursor:pointer;font-size:1rem;color:var(--text-muted)">👁</button>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">New Password</label>
              <div class="input-group">
                <span class="input-icon">🔒</span>
                <input type="password" id="password" name="new_password" class="form-control" placeholder="Min. 8 characters" required>
              </div>
              <div class="password-strength mt-1"><div class="password-strength-bar"></div></div>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <div class="input-group">
                <span class="input-icon">🔒</span>
                <input type="password" name="confirm_password" class="form-control" required>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Update Password</button>
          </form>
        </div>

        <!-- 2FA -->
        <div class="card">
          <h3 style="margin-bottom:8px;">Two-Factor Authentication</h3>
          <p style="margin-bottom:20px;font-size:.9rem;">Add an extra layer of security to your account.</p>
          <div style="padding:20px;background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:20px;text-align:center;">
            <div style="font-size:3rem;margin-bottom:12px;">📲</div>
            <div style="font-weight:700;font-size:1rem;margin-bottom:6px;">
              2FA is currently <span style="color:<?= $user['twofa_enabled']?'var(--success)':'var(--danger)' ?>;">
                <?= $user['twofa_enabled'] ? 'ENABLED' : 'DISABLED' ?>
              </span>
            </div>
            <div style="font-size:.85rem;color:var(--text-muted);">
              <?= $user['twofa_enabled'] ? 'A code is sent to your email every time you log in.' : 'Enable to receive a code on every login.' ?>
            </div>
          </div>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="toggle_2fa">
            <button type="submit" class="btn <?= $user['twofa_enabled']?'btn-danger':'btn-success' ?> btn-block">
              <?= $user['twofa_enabled'] ? '🔓 Disable 2FA' : '🔐 Enable 2FA' ?>
            </button>
          </form>

          <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
            <h4 style="font-size:.9rem;margin-bottom:12px;">Active Sessions</h4>
            <div style="padding:12px;background:var(--surface2);border-radius:var(--radius-sm);display:flex;align-items:center;gap:12px;">
              <span style="font-size:1.3rem;">🖥</span>
              <div>
                <div style="font-size:.85rem;font-weight:600;color:var(--text);">Current session</div>
                <div style="font-size:.75rem;color:var(--text-muted);">Active now</div>
              </div>
              <span class="badge badge-success" style="margin-left:auto;">Active</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Notifications Tab ──────────────────────────────── -->
      <?php elseif ($tab === 'notifications'): ?>
      <div style="max-width:560px;">
        <div class="card">
          <h3 style="margin-bottom:20px;">Notification Preferences</h3>
          <?php $prefs = [
            ['Send Money Alerts',     'Get notified when you send money.',    true],
            ['Receive Money Alerts',  'Get notified when you receive money.', true],
            ['Login Alerts',          'Get notified on new logins.',          true],
            ['Request Reminders',     'Get reminded about pending requests.', false],
            ['Monthly Summary',       'Receive a monthly account summary.',   false],
          ]; foreach ($prefs as $i => [$label, $desc, $default]): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 0;border-bottom:1px solid var(--border);">
            <div>
              <div style="font-weight:600;color:var(--text);font-size:.9rem;"><?= $label ?></div>
              <div style="font-size:.8rem;color:var(--text-muted);margin-top:2px;"><?= $desc ?></div>
            </div>
            <label style="position:relative;display:inline-block;width:44px;height:24px;cursor:pointer;">
              <input type="checkbox" <?= $default?'checked':'' ?> style="opacity:0;width:0;height:0;" onchange="this.parentElement.querySelector('span').style.background=this.checked?'var(--primary)':'var(--surface3)'">
              <span style="position:absolute;inset:0;border-radius:24px;background:<?= $default?'var(--primary)':'var(--surface3)' ?>;transition:background .3s;"></span>
              <span style="position:absolute;top:3px;left:<?= $default?'23':'3' ?>px;width:18px;height:18px;background:#fff;border-radius:50%;transition:left .3s;box-shadow:0 1px 3px rgba(0,0,0,.3);"></span>
            </label>
          </div>
          <?php endforeach; ?>
          <button class="btn btn-primary mt-3" onclick="showToast('Preferences saved!','success')">Save Preferences</button>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </main>
</div>
<div id="toast-container"></div>
<script src="assets/js/main.js"></script>
</body>
</html>
