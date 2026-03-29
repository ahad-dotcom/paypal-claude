<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';
require_login();

$user = current_user($pdo);
$uid  = $user['id'];

$error   = '';
$success = '';

// ── Add Funds ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_funds') {
    verify_csrf();
    $amount      = (float)($_POST['amount'] ?? 0);
    $card_holder = trim($_POST['card_holder'] ?? '');
    $card_number = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $expiry      = trim($_POST['expiry'] ?? '');
    $cvv         = trim($_POST['cvv'] ?? '');

    if ($amount < 5)    $error = 'Minimum add amount is $5.00.';
    elseif ($amount > 10000) $error = 'Maximum add amount is $10,000.';
    elseif (!$card_holder)   $error = 'Card holder name required.';
    elseif (strlen($card_number) < 13) $error = 'Invalid card number.';
    else {
        // Dummy processing — add to balance
        $txn_id = gen_txn_id();
        $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$amount, $uid]);
        $pdo->prepare('INSERT INTO transactions (transaction_id,sender_id,receiver_id,amount,type,status,note) VALUES (?,NULL,?,?,"add_funds","completed","Added funds via card")')->execute([$txn_id, $uid, $amount]);
        notify($pdo, $uid, 'Funds Added', '$'.number_format($amount,2).' has been added to your wallet.', 'success');

        // Save card if new (store last 4)
        $last4 = substr($card_number, -4);
        $type  = strlen($card_number) === 15 ? 'amex' : (substr($card_number,0,1) === '4' ? 'visa' : 'mastercard');
        [$em, $ey] = array_pad(explode('/', $expiry), 2, '');
        $pdo->prepare('INSERT INTO wallet_cards (user_id,card_type,card_last4,card_holder,expiry_month,expiry_year) VALUES (?,?,?,?,?,?)')->execute([$uid,$type,$last4,$card_holder,trim($em),trim($ey)]);

        $success = '$' . number_format($amount, 2) . ' added to your wallet successfully!';
        $user    = current_user($pdo); // refresh balance
    }
}

// ── Remove card ──────────────────────────────────────────────
if (isset($_GET['remove_card']) && is_numeric($_GET['remove_card'])) {
    $pdo->prepare('DELETE FROM wallet_cards WHERE id=? AND user_id=?')->execute([(int)$_GET['remove_card'], $uid]);
    flash('success','Card removed.','success');
    redirect('wallet.php');
}

// ── Load cards ───────────────────────────────────────────────
$stCards = $pdo->prepare('SELECT * FROM wallet_cards WHERE user_id=? ORDER BY created_at DESC');
$stCards->execute([$uid]);
$cards = $stCards->fetchAll();

// ── Add-fund history ─────────────────────────────────────────
$stHistory = $pdo->prepare('SELECT * FROM transactions WHERE receiver_id=? AND type="add_funds" ORDER BY created_at DESC LIMIT 10');
$stHistory->execute([$uid]);
$history = $stHistory->fetchAll();

$initials = avatar_initials($user['full_name'] ?: $user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Wallet — PayFlow</title>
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
      <a href="wallet.php"          class="nav-item active"><span class="nav-item-icon">💳</span> Wallet</a>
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
        <span class="topbar-title">Wallet</span>
      </div>
      <div class="topbar-right">
        <div class="user-avatar-sm" style="width:36px;height:36px;font-size:.8rem;"><?= e($initials) ?></div>
      </div>
    </div>

    <div class="page-content">
      <?= render_flash('success') ?>

      <?php if ($success): ?><div class="alert alert-success"><span class="alert-icon">✓</span> <?= e($success) ?></div><?php endif; ?>
      <?php if ($error):   ?><div class="alert alert-danger"><span class="alert-icon">✕</span> <?= e($error) ?></div><?php endif; ?>

      <div class="page-header"><h1>Wallet 💳</h1><p>Manage your balance and payment methods</p></div>

      <!-- Balance Card -->
      <div class="balance-card mb-3 animate-pulse-glow" style="max-width:500px;">
        <div class="balance-label">Wallet Balance</div>
        <div class="balance-amount">$<?= number_format($user['balance'],2) ?></div>
        <div class="balance-currency">USD · PayFlow Wallet</div>
        <div class="balance-actions">
          <a href="send-money.php" class="balance-btn">💸 Send</a>
          <a href="#add-funds" class="balance-btn">➕ Add Funds</a>
        </div>
      </div>

      <div class="grid-2" style="gap:24px;align-items:start;">

        <!-- Add Funds Form -->
        <div class="card" id="add-funds">
          <h3 style="margin-bottom:6px;">Add Funds</h3>
          <p style="font-size:.85rem;margin-bottom:20px;">This is a demo — no real charge will be made.</p>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="add_funds">

            <div class="form-group">
              <label class="form-label">Amount (USD)</label>
              <div class="input-group">
                <span class="input-icon">$</span>
                <input type="number" name="amount" class="form-control amount-input" placeholder="50.00" min="5" max="10000" step="0.01" required>
              </div>
              <!-- Quick amounts -->
              <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;">
                <?php foreach ([10,25,50,100,250,500] as $qa): ?>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.querySelector('[name=amount]').value='<?= $qa ?>'">$<?= $qa ?></button>
                <?php endforeach; ?>
              </div>
            </div>

            <div style="background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:20px;">
              <div style="font-size:.8rem;font-weight:600;color:var(--text-muted);letter-spacing:.05em;text-transform:uppercase;margin-bottom:16px;">Card Details (Demo)</div>
              <div class="form-group mb-2">
                <label class="form-label">Card Holder Name</label>
                <input type="text" name="card_holder" class="form-control" placeholder="Name on card" required>
              </div>
              <div class="form-group mb-2">
                <label class="form-label">Card Number</label>
                <div class="input-group">
                  <span class="input-icon">💳</span>
                  <input type="text" name="card_number" class="form-control" placeholder="4242 4242 4242 4242" maxlength="19" required
                         oninput="this.value=this.value.replace(/\D/g,'').replace(/(.{4})/g,'$1 ').trim()">
                </div>
              </div>
              <div class="grid-2" style="gap:12px;">
                <div class="form-group mb-0">
                  <label class="form-label">Expiry (MM/YY)</label>
                  <input type="text" name="expiry" class="form-control" placeholder="12/27" maxlength="5" required
                         oninput="this.value=this.value.replace(/[^0-9/]/g,'')">
                </div>
                <div class="form-group mb-0">
                  <label class="form-label">CVV</label>
                  <input type="password" name="cvv" class="form-control" placeholder="•••" maxlength="4" required>
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Add Funds</button>
            <p style="text-align:center;font-size:.75rem;color:var(--text-muted);margin-top:10px;">🔒 Demo only — no real payment processed</p>
          </form>
        </div>

        <div style="display:flex;flex-direction:column;gap:24px;">
          <!-- Saved Cards -->
          <div class="card">
            <h3 style="margin-bottom:16px;">Saved Cards</h3>
            <?php if (empty($cards)): ?>
            <div class="empty-state"><div class="empty-state-icon">💳</div><h3>No cards saved</h3><p>Cards are saved when you add funds.</p></div>
            <?php else: foreach ($cards as $c):
              $brand_icons = ['visa'=>'💳','mastercard'=>'💳','amex'=>'💳'];
              $icon = $brand_icons[$c['card_type']] ?? '💳';
            ?>
            <div style="display:flex;align-items:center;gap:14px;padding:12px;background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius-sm);margin-bottom:10px;">
              <div style="font-size:1.8rem;"><?= $icon ?></div>
              <div style="flex:1;">
                <div style="font-weight:600;color:#fff;font-size:.9rem;"><?= strtoupper(e($c['card_type'])) ?> ···<?= e($c['card_last4']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);"><?= e($c['card_holder']) ?> · Exp <?= e($c['expiry_month']).'/'.$c['expiry_year'] ?></div>
              </div>
              <a href="wallet.php?remove_card=<?= $c['id'] ?>" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--danger);" onclick="return confirm('Remove card?')">✕</a>
            </div>
            <?php endforeach; endif; ?>
          </div>

          <!-- Fund History -->
          <div class="card">
            <h3 style="margin-bottom:16px;">Deposit History</h3>
            <?php if (empty($history)): ?>
            <div class="empty-state"><div class="empty-state-icon">📋</div><h3>No deposits yet</h3></div>
            <?php else: foreach ($history as $h): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);">
              <div>
                <div style="font-size:.85rem;font-weight:600;color:var(--text);">Added Funds</div>
                <div style="font-size:.75rem;color:var(--text-muted);"><?= date('M j, Y · H:i', strtotime($h['created_at'])) ?></div>
              </div>
              <span style="color:var(--success);font-weight:700;">+$<?= number_format($h['amount'],2) ?></span>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>

      </div>
    </div>
  </main>
</div>
<div id="toast-container"></div>
<script src="assets/js/main.js"></script>
</body>
</html>
