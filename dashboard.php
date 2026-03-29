<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
if (!$user) { session_destroy(); redirect('login.php'); }

$uid = $user['id'];

// ── Stats ────────────────────────────────────────────────────
$stTotal = $pdo->prepare('SELECT SUM(amount) FROM transactions WHERE sender_id=? AND status="completed" AND type="send"');
$stTotal->execute([$uid]); $total_sent = (float)$stTotal->fetchColumn();

$stRecv = $pdo->prepare('SELECT SUM(amount) FROM transactions WHERE receiver_id=? AND status="completed" AND type IN("receive","send")');
$stRecv->execute([$uid]); $total_received = (float)$stRecv->fetchColumn();

$stCount = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE sender_id=? OR receiver_id=?');
$stCount->execute([$uid,$uid]); $txn_count = (int)$stCount->fetchColumn();

// ── Recent transactions ─────────────────────────────────────
$stTxns = $pdo->prepare('
    SELECT t.*,
           s.username AS sender_username, s.full_name AS sender_name,
           r.username AS receiver_username, r.full_name AS receiver_name
    FROM transactions t
    LEFT JOIN users s ON s.id = t.sender_id
    LEFT JOIN users r ON r.id = t.receiver_id
    WHERE t.sender_id = ? OR t.receiver_id = ?
    ORDER BY t.created_at DESC LIMIT 10
');
$stTxns->execute([$uid,$uid]);
$recent = $stTxns->fetchAll();

// ── Chart data (last 7 days) ─────────────────────────────────
$labels = $sent_data = $recv_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date    = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('M j', strtotime($date));
    $s = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE sender_id=? AND DATE(created_at)=? AND status="completed" AND type="send"');
    $s->execute([$uid,$date]); $sent_data[] = (float)$s->fetchColumn();
    $r = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE receiver_id=? AND DATE(created_at)=? AND status="completed"');
    $r->execute([$uid,$date]); $recv_data[] = (float)$r->fetchColumn();
}

// ── Notifications ────────────────────────────────────────────
$stNotifs = $pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5');
$stNotifs->execute([$uid]);
$notifications = $stNotifs->fetchAll();
$unread = unread_notifications($pdo, $uid);
// Mark as read
$pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);

$initials = avatar_initials($user['full_name'] ?: $user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-layout">

  <!-- ═══ SIDEBAR ═══════════════════════════════════════════ -->
  <aside class="sidebar">
    <div class="sidebar-logo">Pay<span>Flow</span></div>
    <nav class="sidebar-nav">
      <div class="nav-section-label">Main</div>
      <a href="dashboard.php"       class="nav-item active"><span class="nav-item-icon">🏠</span> Dashboard</a>
      <a href="send-money.php"      class="nav-item"><span class="nav-item-icon">💸</span> Send Money</a>
      <a href="request-money.php"   class="nav-item"><span class="nav-item-icon">📥</span> Request Money</a>
      <a href="wallet.php"          class="nav-item"><span class="nav-item-icon">💳</span> Wallet</a>
      <div class="nav-section-label">Account</div>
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

  <!-- ═══ MAIN ═════════════════════════════════════════════ -->
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle topbar-btn">☰</button>
        <span class="topbar-title">Dashboard</span>
      </div>
      <div class="topbar-right">
        <a href="settings.php" class="topbar-btn" title="Settings">⚙</a>
        <a href="logout.php"   class="topbar-btn" title="Logout" style="color:var(--danger)">🚪</a>
        <div class="user-avatar-sm" style="cursor:pointer;width:36px;height:36px;font-size:.8rem;"><?= e($initials) ?></div>
      </div>
    </div>

    <div class="page-content">
      <?= render_flash('success') ?>
      <?= render_flash('error') ?>

      <div class="page-header">
        <h1>Welcome back, <?= e(explode(' ', $user['full_name'] ?: $user['username'])[0]) ?> 👋</h1>
        <p><?= date('l, F j, Y') ?></p>
      </div>

      <!-- Balance + Quick Actions -->
      <div class="grid-2" style="margin-bottom:24px;gap:24px;">
        <div class="balance-card animate-pulse-glow">
          <div class="balance-label">Total Balance</div>
          <div class="balance-amount">$<?= number_format($user['balance'], 2) ?></div>
          <div class="balance-currency">USD · PayFlow Wallet</div>
          <div class="balance-actions">
            <a href="send-money.php"  class="balance-btn">💸 Send</a>
            <a href="request-money.php" class="balance-btn">📥 Request</a>
            <a href="wallet.php"      class="balance-btn">➕ Add Funds</a>
          </div>
        </div>

        <div class="stats-cards" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-content:start;">
          <div class="stat-card">
            <div class="stat-card-label">Total Sent</div>
            <div class="stat-card-value" style="font-size:1.3rem;color:#f87171;">$<?= number_format($total_sent,2) ?></div>
          </div>
          <div class="stat-card">
            <div class="stat-card-label">Total Received</div>
            <div class="stat-card-value" style="font-size:1.3rem;color:#34d399;">$<?= number_format($total_received,2) ?></div>
          </div>
          <div class="stat-card">
            <div class="stat-card-label">Transactions</div>
            <div class="stat-card-value" style="font-size:1.3rem;"><?= $txn_count ?></div>
          </div>
          <div class="stat-card">
            <div class="stat-card-label">Account Status</div>
            <div style="margin-top:6px;"><span class="badge badge-success">● Active</span></div>
          </div>
        </div>
      </div>

      <!-- Quick Actions Row -->
      <div class="quick-actions mb-3">
        <a href="send-money.php"    class="quick-action"><span class="quick-action-icon">💸</span><span class="quick-action-label">Send Money</span></a>
        <a href="request-money.php" class="quick-action"><span class="quick-action-icon">📥</span><span class="quick-action-label">Request</span></a>
        <a href="wallet.php"        class="quick-action"><span class="quick-action-icon">➕</span><span class="quick-action-label">Add Funds</span></a>
        <a href="transactions.php"  class="quick-action"><span class="quick-action-icon">📋</span><span class="quick-action-label">History</span></a>
      </div>

      <!-- Chart -->
      <div class="card mb-3">
        <div class="flex items-center justify-between mb-3">
          <h3 style="font-size:1rem;">Transaction Activity (Last 7 Days)</h3>
          <a href="transactions.php" style="font-size:.82rem;color:var(--primary-light)">View all →</a>
        </div>
        <div style="height:220px;position:relative;">
          <canvas id="txnChart"
                  data-labels='<?= json_encode($labels) ?>'
                  data-sent='<?= json_encode($sent_data) ?>'
                  data-recv='<?= json_encode($recv_data) ?>'>
          </canvas>
        </div>
      </div>

      <!-- Recent Transactions + Notifications -->
      <div class="grid-2" style="gap:24px;">
        <!-- Recent Transactions -->
        <div class="card">
          <div class="flex items-center justify-between mb-3">
            <h3 style="font-size:1rem;">Recent Transactions</h3>
            <a href="transactions.php" style="font-size:.82rem;color:var(--primary-light)">View all →</a>
          </div>
          <?php if (empty($recent)): ?>
          <div class="empty-state">
            <div class="empty-state-icon">💸</div>
            <h3>No transactions yet</h3>
            <p>Start by sending or requesting money.</p>
          </div>
          <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:2px;">
            <?php foreach (array_slice($recent,0,6) as $txn):
              $is_send    = $txn['sender_id'] == $uid && $txn['type'] === 'send';
              $is_add     = $txn['type'] === 'add_funds';
              $other_name = $is_send
                ? ($txn['receiver_name'] ?: $txn['receiver_username'] ?: 'Unknown')
                : ($txn['sender_name']   ?: $txn['sender_username']   ?: 'PayFlow');
              $initials_t = avatar_initials($other_name);
              $sign       = ($is_send) ? '-' : '+';
              $cls        = ($is_send) ? 'debit' : 'credit';
              $avatar_cls = $is_add ? 'txn-avatar-add' : ($is_send ? 'txn-avatar-send' : 'txn-avatar-receive');
            ?>
            <div style="display:flex;align-items:center;gap:14px;padding:10px 0;border-bottom:1px solid var(--border);">
              <div class="txn-avatar <?= $avatar_cls ?>"><?= $is_add ? '➕' : e($initials_t) ?></div>
              <div class="txn-info">
                <div class="txn-name"><?= $is_add ? 'Added Funds' : e($other_name) ?></div>
                <div class="txn-date"><?= time_ago($txn['created_at']) ?> · <?= e(ucfirst($txn['status'])) ?></div>
              </div>
              <div class="txn-amount <?= $cls ?>"><?= $sign ?>$<?= number_format($txn['amount'],2) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Notifications -->
        <div class="card">
          <div class="flex items-center justify-between mb-3">
            <h3 style="font-size:1rem;">Notifications</h3>
            <?php if ($unread > 0): ?>
            <span class="badge badge-danger"><?= $unread ?> new</span>
            <?php endif; ?>
          </div>
          <?php if (empty($notifications)): ?>
          <div class="empty-state">
            <div class="empty-state-icon">🔔</div>
            <h3>No notifications</h3>
            <p>You're all caught up!</p>
          </div>
          <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($notifications as $n): ?>
            <div style="padding:12px;background:var(--surface2);border-radius:var(--radius-sm);border:1px solid var(--border);">
              <div style="font-size:.85rem;font-weight:600;color:var(--text);margin-bottom:3px;"><?= e($n['title']) ?></div>
              <div style="font-size:.8rem;color:var(--text-muted);"><?= e($n['message']) ?></div>
              <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px;"><?= time_ago($n['created_at']) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

    </div><!-- /page-content -->
  </main>
</div>

<div id="toast-container"></div>
<script src="assets/js/main.js"></script>
</body>
</html>
