<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
require_login();

$user = current_user($pdo);
$uid  = $user['id'];

$error = '';

// ── Handle pay a request ─────────────────────────────────────
if (isset($_GET['pay']) && is_numeric($_GET['pay'])) {
    $req_id = (int)$_GET['pay'];
    $stReq  = $pdo->prepare('SELECT * FROM money_requests WHERE id=? AND requested_from_id=? AND status="pending" LIMIT 1');
    $stReq->execute([$req_id, $uid]);
    $req = $stReq->fetch();

    if ($req && $user['balance'] >= $req['amount']) {
        $pdo->beginTransaction();
        try {
            $txn_id = gen_txn_id();
            $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?')->execute([$req['amount'],$uid,$req['amount']]);
            $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$req['amount'],$req['requester_id']]);
            $pdo->prepare('INSERT INTO transactions (transaction_id,sender_id,receiver_id,amount,type,status,note) VALUES (?,?,?,?,"send","completed",?)')->execute([$txn_id,$uid,$req['requester_id'],$req['amount'],'Money Request Payment']);
            $pdo->prepare('UPDATE money_requests SET status="paid" WHERE id=?')->execute([$req_id]);
            $pdo->commit();
            notify($pdo, $req['requester_id'], 'Request Paid', ($user['full_name']?:$user['username']).' paid your $'.number_format($req['amount'],2).' request.', 'success');
            flash('success', 'Payment sent successfully!', 'success');
        } catch (Exception $e) { $pdo->rollBack(); flash('error','Payment failed.','danger'); }
    } else {
        flash('error', 'Unable to pay this request.', 'danger');
    }
    redirect('request-money.php');
}

// ── Handle decline ───────────────────────────────────────────
if (isset($_GET['decline']) && is_numeric($_GET['decline'])) {
    $pdo->prepare('UPDATE money_requests SET status="declined" WHERE id=? AND requested_from_id=?')->execute([(int)$_GET['decline'],$uid]);
    flash('success','Request declined.','info');
    redirect('request-money.php');
}

// ── Send request ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email  = clean_email($_POST['email'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $note   = trim($_POST['note'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Invalid email address.';
    elseif ($amount < MIN_TRANSFER) $error = 'Minimum request amount is $'.number_format(MIN_TRANSFER,2).'.';
    else {
        $stUser = $pdo->prepare('SELECT id, email, full_name, username FROM users WHERE email=? AND id != ? LIMIT 1');
        $stUser->execute([$email, $uid]);
        $target = $stUser->fetch();

        $req_id = gen_token(16);
        $pdo->prepare('INSERT INTO money_requests (request_id,requester_id,requested_from_email,requested_from_id,amount,note) VALUES (?,?,?,?,?,?)')
            ->execute([$req_id, $uid, $email, $target['id'] ?? null, $amount, $note]);

        if ($target) {
            notify($pdo, $target['id'], 'Money Request', ($user['full_name']?:$user['username']).' is requesting $'.number_format($amount,2).' from you.', 'warning');
        }

        flash('success', 'Money request sent to '.$email.'!', 'success');
        redirect('request-money.php');
    }
}

// ── Load requests ────────────────────────────────────────────
$sent = $pdo->prepare('SELECT mr.*, u.full_name, u.username FROM money_requests mr LEFT JOIN users u ON u.id=mr.requested_from_id WHERE mr.requester_id=? ORDER BY mr.created_at DESC LIMIT 20');
$sent->execute([$uid]); $sent_requests = $sent->fetchAll();

$received = $pdo->prepare('SELECT mr.*, u.full_name AS req_name, u.username AS req_username FROM money_requests mr LEFT JOIN users u ON u.id=mr.requester_id WHERE mr.requested_from_id=? AND mr.status="pending" ORDER BY mr.created_at DESC LIMIT 20');
$received->execute([$uid]); $received_requests = $received->fetchAll();

$initials = avatar_initials($user['full_name'] ?: $user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Money — PayFlow</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <aside class="sidebar">
    <div class="sidebar-logo">Pay<span>Flow</span></div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"       class="nav-item"><span class="nav-item-icon">🏠</span> Dashboard</a>
      <a href="send-money.php"      class="nav-item"><span class="nav-item-icon">💸</span> Send Money</a>
      <a href="request-money.php"   class="nav-item active"><span class="nav-item-icon">📥</span> Request Money</a>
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
        <span class="topbar-title">Request Money</span>
      </div>
      <div class="topbar-right">
        <div class="user-avatar-sm" style="width:36px;height:36px;font-size:.8rem;"><?= e($initials) ?></div>
      </div>
    </div>

    <div class="page-content">
      <?= render_flash('success') ?>
      <?= render_flash('error') ?>
      <div class="page-header">
        <h1>Request Money 📥</h1>
        <p>Send a payment request to anyone with an email</p>
      </div>

      <div class="grid-2" style="gap:24px;align-items:start;">
        <!-- Request Form -->
        <div class="card">
          <h3 style="margin-bottom:20px;">New Request</h3>
          <?php if ($error): ?><div class="alert alert-danger"><span class="alert-icon">✕</span> <?= e($error) ?></div><?php endif; ?>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <div class="form-group">
              <label class="form-label">Request From (Email)</label>
              <div class="input-group">
                <span class="input-icon">✉</span>
                <input type="email" name="email" class="form-control" placeholder="their@email.com" required value="<?= e($_POST['email']??'') ?>">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Amount (USD)</label>
              <div class="input-group">
                <span class="input-icon">$</span>
                <input type="number" name="amount" class="form-control amount-input" placeholder="0.00" min="<?= MIN_TRANSFER ?>" step="0.01" required value="<?= e($_POST['amount']??'') ?>">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Note <span style="font-weight:400;color:var(--text-muted)">(optional)</span></label>
              <div class="input-group">
                <span class="input-icon">📝</span>
                <input type="text" name="note" class="form-control" placeholder="What's it for?" maxlength="120" value="<?= e($_POST['note']??'') ?>">
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Send Request</button>
          </form>
        </div>

        <!-- Pending incoming requests -->
        <div class="card">
          <h3 style="margin-bottom:20px;">Pending Requests for You</h3>
          <?php if (empty($received_requests)): ?>
          <div class="empty-state"><div class="empty-state-icon">📭</div><h3>No pending requests</h3></div>
          <?php else: foreach ($received_requests as $r): ?>
          <div style="padding:14px;background:var(--surface2);border-radius:var(--radius-sm);border:1px solid var(--border);margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
              <div>
                <div style="font-weight:600;color:#fff;font-size:.9rem;"><?= e($r['req_name']?:$r['req_username']?:'Unknown') ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);"><?= time_ago($r['created_at']) ?></div>
              </div>
              <div style="font-size:1.1rem;font-weight:800;color:var(--warning);">$<?= number_format($r['amount'],2) ?></div>
            </div>
            <?php if ($r['note']): ?><div style="font-size:.8rem;color:var(--text-muted);margin-bottom:10px;"><?= e($r['note']) ?></div><?php endif; ?>
            <div style="display:flex;gap:8px;">
              <a href="request-money.php?pay=<?= $r['id'] ?>" class="btn btn-success btn-sm" style="flex:1;justify-content:center;">Pay $<?= number_format($r['amount'],2) ?></a>
              <a href="request-money.php?decline=<?= $r['id'] ?>" class="btn btn-outline btn-sm">Decline</a>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Sent Requests History -->
      <div class="card mt-3">
        <h3 style="margin-bottom:20px;">Requests You Sent</h3>
        <?php if (empty($sent_requests)): ?>
        <div class="empty-state"><div class="empty-state-icon">📋</div><h3>No requests sent yet</h3></div>
        <?php else: ?>
        <div class="table-wrapper">
          <table>
            <thead><tr><th>To</th><th>Amount</th><th>Note</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($sent_requests as $r):
              $badge = ['pending'=>'badge-warning','paid'=>'badge-success','declined'=>'badge-danger','cancelled'=>'badge-info'][$r['status']] ?? 'badge-info';
            ?>
            <tr>
              <td><?= e($r['requested_from_email']) ?></td>
              <td style="color:#fff;font-weight:600;">$<?= number_format($r['amount'],2) ?></td>
              <td><?= e($r['note'] ?: '—') ?></td>
              <td><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
              <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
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
