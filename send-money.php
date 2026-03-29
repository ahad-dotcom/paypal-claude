<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
require_login();

$user = current_user($pdo);
if (!$user) { session_destroy(); redirect('login.php'); }

$uid    = $user['id'];
$error  = '';
$preview = null;

// Look up recipient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf();

    if ($_POST['action'] === 'preview') {
        $recipient_input = trim($_POST['recipient'] ?? '');
        $amount          = (float)($_POST['amount'] ?? 0);
        $note            = trim($_POST['note'] ?? '');

        if (!$recipient_input) $error = 'Please enter a recipient email or username.';
        elseif ($amount < MIN_TRANSFER) $error = 'Minimum transfer is $' . number_format(MIN_TRANSFER, 2) . '.';
        elseif ($amount > MAX_TRANSFER) $error = 'Maximum transfer is $' . number_format(MAX_TRANSFER, 2) . '.';
        elseif ($amount > $user['balance']) $error = 'Insufficient balance.';
        else {
            $st = $pdo->prepare('SELECT id, username, full_name, email FROM users WHERE (email=? OR username=?) AND id != ? AND status="active" LIMIT 1');
            $st->execute([$recipient_input, $recipient_input, $uid]);
            $recipient = $st->fetch();
            if (!$recipient) $error = 'User not found. Check the email or username.';
            else $preview = ['recipient' => $recipient, 'amount' => $amount, 'note' => $note];
        }
    }

    if ($_POST['action'] === 'confirm') {
        $recipient_id = (int)$_POST['recipient_id'];
        $amount       = (float)$_POST['amount'];
        $note         = trim($_POST['note'] ?? '');

        // Re-validate
        $st = $pdo->prepare('SELECT * FROM users WHERE id=? AND id != ? AND status="active" LIMIT 1');
        $st->execute([$recipient_id, $uid]);
        $recipient = $st->fetch();

        if (!$recipient) $error = 'Recipient not found.';
        elseif ($amount < MIN_TRANSFER || $amount > MAX_TRANSFER) $error = 'Invalid amount.';
        elseif ($amount > $user['balance']) $error = 'Insufficient balance.';
        else {
            $pdo->beginTransaction();
            try {
                $txn_id = gen_txn_id();
                // Deduct from sender
                $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?')
                    ->execute([$amount, $uid, $amount]);
                // Add to receiver
                $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')
                    ->execute([$amount, $recipient_id]);
                // Record transaction
                $pdo->prepare('INSERT INTO transactions (transaction_id, sender_id, receiver_id, amount, type, status, note) VALUES (?,?,?,?,"send","completed",?)')
                    ->execute([$txn_id, $uid, $recipient_id, $amount, $note]);

                $pdo->commit();

                // Notifications
                $sender_name    = $user['full_name'] ?: $user['username'];
                $recipient_name = $recipient['full_name'] ?: $recipient['username'];

                notify($pdo, $uid, 'Money Sent', "You sent \${$amount} to {$recipient_name}.", 'success');
                notify($pdo, $recipient_id, 'Money Received', "{$sender_name} sent you \${$amount}.", 'success');

                // Emails
                email_transaction($user['email'],      $sender_name,    'send',    $amount, $recipient_name, $note);
                email_transaction($recipient['email'], $recipient_name, 'receive', $amount, $sender_name,    $note);

                flash('success', "✓ $" . number_format($amount,2) . " sent to {$recipient_name} successfully!", 'success');
                redirect('dashboard.php');
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Transaction failed. Please try again.';
            }
        }
    }
}

$initials = avatar_initials($user['full_name'] ?: $user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Send Money — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <aside class="sidebar">
    <div class="sidebar-logo">Pay<span>Flow</span></div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"       class="nav-item"><span class="nav-item-icon">🏠</span> Dashboard</a>
      <a href="send-money.php"      class="nav-item active"><span class="nav-item-icon">💸</span> Send Money</a>
      <a href="request-money.php"   class="nav-item"><span class="nav-item-icon">📥</span> Request Money</a>
      <a href="wallet.php"          class="nav-item"><span class="nav-item-icon">💳</span> Wallet</a>
      <a href="transactions.php"    class="nav-item"><span class="nav-item-icon">📋</span> Transactions</a>
      <a href="settings.php"        class="nav-item"><span class="nav-item-icon">⚙</span> Settings</a>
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
        <span class="topbar-title">Send Money</span>
      </div>
      <div class="topbar-right">
        <div class="user-avatar-sm" style="width:36px;height:36px;font-size:.8rem;"><?= e($initials) ?></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h1>Send Money 💸</h1>
        <p>Transfer funds instantly to any PayFlow user</p>
      </div>

      <div style="max-width:560px;">
        <!-- Balance info -->
        <div style="background:var(--gradient-card);border:1px solid rgba(79,70,229,.25);border-radius:var(--radius);padding:16px 20px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;">
          <span style="color:var(--text-muted);font-size:.85rem;">Available Balance</span>
          <span style="font-size:1.3rem;font-weight:800;color:#fff;">$<?= number_format($user['balance'],2) ?></span>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><span class="alert-icon">✕</span> <?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($preview): ?>
        <!-- Confirm Preview -->
        <div class="card mb-3" style="border:1px solid rgba(79,70,229,.3);">
          <h3 style="margin-bottom:20px;font-size:1.1rem;">Confirm Transfer</h3>
          <div style="display:flex;flex-direction:column;gap:14px;margin-bottom:24px;">
            <div style="display:flex;justify-content:space-between;padding:12px;background:var(--surface2);border-radius:var(--radius-sm);">
              <span style="color:var(--text-muted);font-size:.9rem;">Recipient</span>
              <div style="text-align:right;">
                <div style="font-weight:600;color:#fff;"><?= e($preview['recipient']['full_name'] ?: $preview['recipient']['username']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);">@<?= e($preview['recipient']['username']) ?></div>
              </div>
            </div>
            <div style="display:flex;justify-content:space-between;padding:12px;background:var(--surface2);border-radius:var(--radius-sm);">
              <span style="color:var(--text-muted);font-size:.9rem;">Amount</span>
              <span style="font-size:1.3rem;font-weight:800;color:#fff;">$<?= number_format($preview['amount'],2) ?></span>
            </div>
            <?php if ($preview['note']): ?>
            <div style="display:flex;justify-content:space-between;padding:12px;background:var(--surface2);border-radius:var(--radius-sm);">
              <span style="color:var(--text-muted);font-size:.9rem;">Note</span>
              <span style="color:var(--text);font-size:.9rem;"><?= e($preview['note']) ?></span>
            </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;padding:12px;background:var(--surface2);border-radius:var(--radius-sm);">
              <span style="color:var(--text-muted);font-size:.9rem;">Fee</span>
              <span style="color:var(--success);font-weight:600;">FREE</span>
            </div>
          </div>

          <form method="POST" id="send-money-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="confirm">
            <input type="hidden" name="recipient_id" value="<?= (int)$preview['recipient']['id'] ?>">
            <input type="hidden" name="amount"       value="<?= e($preview['amount']) ?>">
            <input type="hidden" name="note"         value="<?= e($preview['note']) ?>">
            <div style="display:flex;gap:12px;">
              <a href="send-money.php" class="btn btn-outline" style="flex:1;justify-content:center;">Cancel</a>
              <button type="submit" class="btn btn-primary" style="flex:2;justify-content:center;" data-noloader>
                ✓ Confirm & Send $<?= number_format($preview['amount'],2) ?>
              </button>
            </div>
          </form>
        </div>
        <?php else: ?>
        <!-- Send Form -->
        <div class="card">
          <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="preview">

            <div class="form-group">
              <label class="form-label">Recipient (Email or Username)</label>
              <div class="input-group">
                <span class="input-icon">👤</span>
                <input type="text" name="recipient" class="form-control" placeholder="email@example.com or @username"
                       value="<?= e($_POST['recipient'] ?? '') ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Amount (USD)</label>
              <div class="input-group">
                <span class="input-icon">$</span>
                <input type="number" name="amount" class="form-control amount-input" placeholder="0.00"
                       min="<?= MIN_TRANSFER ?>" max="<?= min(MAX_TRANSFER, $user['balance']) ?>"
                       step="0.01" value="<?= e($_POST['amount'] ?? '') ?>" required>
              </div>
              <div style="font-size:.78rem;color:var(--text-muted);margin-top:5px;">
                Min: $<?= MIN_TRANSFER ?> · Max: $<?= number_format(min(MAX_TRANSFER, $user['balance']),2) ?>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Note <span style="font-weight:400;color:var(--text-muted)">(optional)</span></label>
              <div class="input-group">
                <span class="input-icon">📝</span>
                <input type="text" name="note" class="form-control" placeholder="What's this for?" maxlength="120"
                       value="<?= e($_POST['note'] ?? '') ?>">
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Preview Transfer →</button>
          </form>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<div id="toast-container"></div>
<script src="assets/js/main.js"></script>
</body>
</html>
