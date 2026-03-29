<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
$uid  = $user['id'];

// ── Filters ──────────────────────────────────────────────────
$filter_type   = $_GET['type']   ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$search        = trim($_GET['q'] ?? '');
$page          = max(1, (int)($_GET['page'] ?? 1));
$per_page      = 20;
$offset        = ($page - 1) * $per_page;

// Build query
$where  = ['(t.sender_id = ? OR t.receiver_id = ?)'];
$params = [$uid, $uid];

if ($filter_type !== 'all') { $where[] = 't.type = ?'; $params[] = $filter_type; }
if ($filter_status !== 'all') { $where[] = 't.status = ?'; $params[] = $filter_status; }
if ($search) {
    $where[]  = '(s.email LIKE ? OR s.username LIKE ? OR r.email LIKE ? OR r.username LIKE ? OR t.transaction_id LIKE ? OR t.note LIKE ?)';
    $q = '%' . $search . '%';
    array_push($params, $q, $q, $q, $q, $q, $q);
}
$where_sql = implode(' AND ', $where);

// Count
$countSQL = "SELECT COUNT(*) FROM transactions t LEFT JOIN users s ON s.id=t.sender_id LEFT JOIN users r ON r.id=t.receiver_id WHERE $where_sql";
$stCount  = $pdo->prepare($countSQL);
$stCount->execute($params);
$total = (int)$stCount->fetchColumn();
$pages = max(1, ceil($total / $per_page));

// Fetch
$dataSQL = "SELECT t.*, s.username AS su, s.full_name AS sn, r.username AS ru, r.full_name AS rn
            FROM transactions t
            LEFT JOIN users s ON s.id=t.sender_id
            LEFT JOIN users r ON r.id=t.receiver_id
            WHERE $where_sql
            ORDER BY t.created_at DESC LIMIT $per_page OFFSET $offset";
$stData = $pdo->prepare($dataSQL);
$stData->execute($params);
$transactions = $stData->fetchAll();

$initials = avatar_initials($user['full_name'] ?: $user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transactions — PayFlow</title>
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
      <a href="transactions.php"    class="nav-item active"><span class="nav-item-icon">📋</span> Transactions</a>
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
        <span class="topbar-title">Transactions</span>
      </div>
      <div class="topbar-right">
        <div class="user-avatar-sm" style="width:36px;height:36px;font-size:.8rem;"><?= e($initials) ?></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h1>Transaction History 📋</h1>
        <p>All your payments, transfers, and deposits</p>
      </div>

      <!-- Filters -->
      <div class="card mb-3">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
          <div style="flex:2;min-width:180px;">
            <label class="form-label">Search</label>
            <div class="input-group">
              <span class="input-icon">🔍</span>
              <input type="text" name="q" class="form-control" placeholder="Username, ID, note…" value="<?= e($search) ?>">
            </div>
          </div>
          <div style="flex:1;min-width:130px;">
            <label class="form-label">Type</label>
            <select name="type" class="form-control">
              <option value="all" <?= $filter_type==='all'?'selected':'' ?>>All Types</option>
              <option value="send"      <?= $filter_type==='send'?'selected':'' ?>>Sent</option>
              <option value="receive"   <?= $filter_type==='receive'?'selected':'' ?>>Received</option>
              <option value="add_funds" <?= $filter_type==='add_funds'?'selected':'' ?>>Add Funds</option>
            </select>
          </div>
          <div style="flex:1;min-width:130px;">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="all"       <?= $filter_status==='all'?'selected':'' ?>>All</option>
              <option value="completed" <?= $filter_status==='completed'?'selected':'' ?>>Completed</option>
              <option value="pending"   <?= $filter_status==='pending'?'selected':'' ?>>Pending</option>
              <option value="failed"    <?= $filter_status==='failed'?'selected':'' ?>>Failed</option>
            </select>
          </div>
          <div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="transactions.php" class="btn btn-outline" style="margin-left:6px;">Reset</a>
          </div>
        </form>
      </div>

      <!-- Transactions Table -->
      <div class="card">
        <div style="margin-bottom:16px;font-size:.85rem;color:var(--text-muted);">
          Showing <?= $total ?> transaction<?= $total !== 1 ? 's' : '' ?>
        </div>
        <?php if (empty($transactions)): ?>
        <div class="empty-state">
          <div class="empty-state-icon">📋</div>
          <h3>No transactions found</h3>
          <p>Try adjusting your filters or make your first transfer.</p>
          <a href="send-money.php" class="btn btn-primary btn-sm" style="margin-top:16px;">Send Money</a>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Transaction</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Note</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($transactions as $t):
              $is_send    = $t['sender_id'] == $uid && $t['type'] === 'send';
              $is_add     = $t['type'] === 'add_funds';
              $other      = $is_send ? ($t['rn'] ?: $t['ru'] ?: '—') : ($t['sn'] ?: $t['su'] ?: 'PayFlow');
              $sign       = $is_send ? '-' : '+';
              $cls        = $is_send ? 'debit' : 'credit';
              $type_badge = [
                'send'      => 'badge-danger',
                'receive'   => 'badge-success',
                'add_funds' => 'badge-primary',
                'withdraw'  => 'badge-warning',
                'request'   => 'badge-info',
              ][$t['type']] ?? 'badge-info';
              $status_badge = [
                'completed' => 'badge-success',
                'pending'   => 'badge-pending',
                'failed'    => 'badge-danger',
                'cancelled' => 'badge-warning',
              ][$t['status']] ?? 'badge-info';
            ?>
            <tr>
              <td>
                <div style="font-size:.82rem;font-weight:600;color:#fff;font-family:monospace;"><?= e($t['transaction_id']) ?></div>
                <div style="font-size:.75rem;color:var(--text-muted);"><?= $is_add ? 'Card deposit' : ($is_send ? 'To: '.e($other) : 'From: '.e($other)) ?></div>
              </td>
              <td><span class="badge <?= $type_badge ?>"><?= ucfirst(str_replace('_',' ',$t['type'])) ?></span></td>
              <td><span class="txn-amount <?= $cls ?>" style="font-size:.95rem;"><?= $sign ?>$<?= number_format($t['amount'],2) ?></span></td>
              <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($t['note'] ?: '—') ?></td>
              <td><span class="badge <?= $status_badge ?>"><?= ucfirst($t['status']) ?></span></td>
              <td><?= date('M j, Y', strtotime($t['created_at'])) ?><br><span style="font-size:.72rem;color:var(--text-muted);"><?= date('H:i', strtotime($t['created_at'])) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div style="display:flex;justify-content:center;gap:6px;margin-top:24px;flex-wrap:wrap;">
          <?php for ($i=1;$i<=$pages;$i++):
            $q = http_build_query(array_merge($_GET, ['page'=>$i]));
          ?>
          <a href="?<?= $q ?>" class="btn <?= $i==$page?'btn-primary':'btn-outline' ?> btn-sm"><?= $i ?></a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>
<div id="toast-container"></div>
<script src="assets/js/main.js"></script>
</body>
</html>
