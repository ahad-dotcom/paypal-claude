<?php
// ============================================================
//  PayFlow — Auto Installer
//  DELETE THIS FILE after installation!
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'ahad_ahad');
define('DB_USER', 'ahad_ahad');
define('DB_PASS', 'Jq@KF#JCEKJXy7#R');

$success = [];
$errors  = [];

try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $tables = [

        "CREATE TABLE IF NOT EXISTS `users` (
          `id`                 INT(11)        NOT NULL AUTO_INCREMENT,
          `username`           VARCHAR(50)    NOT NULL,
          `email`              VARCHAR(100)   NOT NULL,
          `password`           VARCHAR(255)   NOT NULL,
          `full_name`          VARCHAR(100)   DEFAULT NULL,
          `phone`              VARCHAR(25)    DEFAULT NULL,
          `profile_pic`        VARCHAR(255)   DEFAULT 'default.png',
          `balance`            DECIMAL(15,2)  DEFAULT '0.00',
          `currency`           VARCHAR(3)     DEFAULT 'USD',
          `is_verified`        TINYINT(1)     DEFAULT '0',
          `verification_token` VARCHAR(128)   DEFAULT NULL,
          `twofa_enabled`      TINYINT(1)     DEFAULT '0',
          `reset_token`        VARCHAR(128)   DEFAULT NULL,
          `reset_expires`      DATETIME       DEFAULT NULL,
          `status`             ENUM('active','suspended','banned') DEFAULT 'active',
          `last_login`         DATETIME       DEFAULT NULL,
          `created_at`         TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at`         TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uk_username` (`username`),
          UNIQUE KEY `uk_email`    (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `transactions` (
          `id`             INT(11)        NOT NULL AUTO_INCREMENT,
          `transaction_id` VARCHAR(64)    NOT NULL,
          `sender_id`      INT(11)        DEFAULT NULL,
          `receiver_id`    INT(11)        DEFAULT NULL,
          `amount`         DECIMAL(15,2)  NOT NULL,
          `fee`            DECIMAL(15,2)  DEFAULT '0.00',
          `type`           ENUM('send','receive','add_funds','withdraw','request') NOT NULL,
          `status`         ENUM('pending','completed','failed','cancelled') DEFAULT 'completed',
          `note`           TEXT           DEFAULT NULL,
          `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uk_txn_id` (`transaction_id`),
          KEY `fk_sender`   (`sender_id`),
          KEY `fk_receiver` (`receiver_id`),
          CONSTRAINT `fk_txn_sender`   FOREIGN KEY (`sender_id`)   REFERENCES `users` (`id`) ON DELETE SET NULL,
          CONSTRAINT `fk_txn_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `wallet_cards` (
          `id`           INT(11)     NOT NULL AUTO_INCREMENT,
          `user_id`      INT(11)     NOT NULL,
          `card_type`    VARCHAR(20) DEFAULT 'visa',
          `card_last4`   VARCHAR(4)  NOT NULL,
          `card_holder`  VARCHAR(100) NOT NULL,
          `expiry_month` VARCHAR(2)  NOT NULL,
          `expiry_year`  VARCHAR(4)  NOT NULL,
          `is_default`   TINYINT(1)  DEFAULT '0',
          `created_at`   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `fk_card_user` (`user_id`),
          CONSTRAINT `fk_wc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `notifications` (
          `id`         INT(11)      NOT NULL AUTO_INCREMENT,
          `user_id`    INT(11)      NOT NULL,
          `title`      VARCHAR(255) NOT NULL,
          `message`    TEXT         NOT NULL,
          `type`       ENUM('success','warning','info','danger') DEFAULT 'info',
          `is_read`    TINYINT(1)   DEFAULT '0',
          `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `fk_notif_user` (`user_id`),
          CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `twofa_codes` (
          `id`         INT(11)    NOT NULL AUTO_INCREMENT,
          `user_id`    INT(11)    NOT NULL,
          `code`       VARCHAR(6) NOT NULL,
          `expires_at` DATETIME   NOT NULL,
          `used`       TINYINT(1) DEFAULT '0',
          `created_at` TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `fk_2fa_user` (`user_id`),
          CONSTRAINT `fk_2fa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `money_requests` (
          `id`                   INT(11)       NOT NULL AUTO_INCREMENT,
          `request_id`           VARCHAR(64)   NOT NULL,
          `requester_id`         INT(11)       NOT NULL,
          `requested_from_email` VARCHAR(100)  NOT NULL,
          `requested_from_id`    INT(11)       DEFAULT NULL,
          `amount`               DECIMAL(15,2) NOT NULL,
          `note`                 TEXT          DEFAULT NULL,
          `status`               ENUM('pending','paid','declined','cancelled') DEFAULT 'pending',
          `created_at`           TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uk_req_id` (`request_id`),
          KEY `fk_req_user` (`requester_id`),
          CONSTRAINT `fk_req_user` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
        // extract table name for display
        preg_match('/`(\w+)`/', $sql, $m);
        $success[] = 'Table `' . ($m[1] ?? '?') . '` created successfully.';
    }

} catch (PDOException $e) {
    $errors[] = 'Database Error: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PayFlow Installer</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:Inter,sans-serif;background:#0f0e17;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:30px 20px}
  .card{background:#1a1930;border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:40px;max-width:560px;width:100%;box-shadow:0 32px 80px rgba(0,0,0,.5)}
  .logo{font-size:1.8rem;font-weight:800;color:#fff;text-align:center;margin-bottom:8px}
  .logo span{color:#818cf8}
  .subtitle{text-align:center;color:#64748b;font-size:.9rem;margin-bottom:32px}
  h2{font-size:1.2rem;margin-bottom:16px;color:#fff}
  .item{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:8px;margin-bottom:8px;font-size:.88rem}
  .item.ok{background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.2);color:#34d399}
  .item.err{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.2);color:#f87171}
  .icon{font-size:1rem}
  .actions{margin-top:28px;display:flex;flex-direction:column;gap:12px}
  .btn{display:block;text-align:center;padding:13px 24px;border-radius:8px;font-size:.95rem;font-weight:600;text-decoration:none;transition:opacity .2s}
  .btn-primary{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff}
  .btn-primary:hover{opacity:.9}
  .btn-danger{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#f87171}
  .warning{background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.25);color:#fbbf24;padding:14px;border-radius:8px;font-size:.85rem;margin-top:20px;line-height:1.6}
</style>
</head>
<body>
<div class="card">
  <div class="logo">Pay<span>Flow</span></div>
  <div class="subtitle">Database Installer</div>

  <?php if (empty($errors)): ?>
  <h2>✅ Installation Complete!</h2>
  <?php foreach ($success as $s): ?>
  <div class="item ok"><span class="icon">✓</span> <?= htmlspecialchars($s) ?></div>
  <?php endforeach; ?>
  <div class="actions">
    <a href="index.php" class="btn btn-primary">🚀 Go to PayFlow</a>
    <a href="signup.php" class="btn btn-primary">👤 Create First Account</a>
  </div>
  <div class="warning">
    ⚠️ <strong>Security Warning:</strong> Please delete <code>install.php</code> from your server immediately after setup, or it will be publicly accessible.
  </div>
  <?php else: ?>
  <h2>❌ Installation Failed</h2>
  <?php foreach ($errors as $e): ?>
  <div class="item err"><span class="icon">✕</span> <?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>
  <div class="warning">
    Check your database credentials in <code>config.php</code> and try again.
  </div>
  <?php endif; ?>
</div>
</body>
</html>
