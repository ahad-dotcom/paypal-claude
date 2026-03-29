<?php
// ============================================================
//  PayFlow — Email Functions
// ============================================================

function send_email(string $to, string $subject, string $body_html): bool {
    $from_name  = APP_NAME;
    $from_email = 'noreply@payflow.com';

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Reply-To: {$from_email}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    return mail($to, $subject, email_wrap($subject, $body_html), $headers);
}

function email_wrap(string $title, string $content): string {
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title}</title>
<style>
  body{font-family:Inter,Segoe UI,sans-serif;background:#0f0e17;color:#e2e8f0;margin:0;padding:40px 20px}
  .wrapper{max-width:560px;margin:0 auto}
  .card{background:#1a1930;border:1px solid rgba(255,255,255,.08);border-radius:16px;overflow:hidden}
  .header{background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:32px;text-align:center}
  .logo{font-size:1.8rem;font-weight:800;color:#fff;letter-spacing:-1px}
  .logo span{color:#a5b4fc}
  .body{padding:32px}
  h2{color:#e2e8f0;margin:0 0 16px}
  p{color:#94a3b8;line-height:1.6;margin:0 0 16px}
  .btn{display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:14px 28px;border-radius:8px;font-weight:600;margin:8px 0}
  .code-box{background:rgba(79,70,229,.15);border:1px solid rgba(79,70,229,.3);border-radius:12px;padding:20px;text-align:center;margin:16px 0}
  .code{font-size:2.5rem;font-weight:800;letter-spacing:8px;color:#a5b4fc}
  .footer{padding:20px 32px;text-align:center;border-top:1px solid rgba(255,255,255,.06)}
  .footer p{font-size:.8rem;color:#475569;margin:0}
</style>
</head>
<body>
<div class="wrapper">
  <div class="card">
    <div class="header">
      <div class="logo">Pay<span>Flow</span></div>
    </div>
    <div class="body">
      {$content}
    </div>
    <div class="footer">
      <p>&copy; 2025 PayFlow. All rights reserved. This email was sent automatically.</p>
    </div>
  </div>
</div>
</body>
</html>
HTML;
}

// ── Specific email builders ───────────────────────────────────

function email_2fa(string $to, string $name, string $code): bool {
    $n = htmlspecialchars($name);
    return send_email($to, 'Your PayFlow Login Code', "
        <h2>Hello, {$n}!</h2>
        <p>Your two-factor authentication code is:</p>
        <div class='code-box'><div class='code'>{$code}</div></div>
        <p>This code expires in <strong>10 minutes</strong>. Do not share it with anyone.</p>
        <p>If you did not request this code, please change your password immediately.</p>
    ");
}

function email_reset(string $to, string $name, string $link): bool {
    $n = htmlspecialchars($name);
    $l = htmlspecialchars($link);
    return send_email($to, 'Reset Your PayFlow Password', "
        <h2>Password Reset Request</h2>
        <p>Hi {$n}, we received a request to reset your PayFlow password.</p>
        <p>Click the button below to set a new password. This link expires in <strong>1 hour</strong>.</p>
        <p style='text-align:center'><a href='{$l}' class='btn'>Reset Password</a></p>
        <p>If you didn't request a reset, ignore this email — your password won't change.</p>
    ");
}

function email_transaction(string $to, string $name, string $type, float $amount, string $other_party, string $note = ''): bool {
    $n    = htmlspecialchars($name);
    $amt  = '$' . number_format($amount, 2);
    $op   = htmlspecialchars($other_party);
    $nt   = $note ? '<p><strong>Note:</strong> ' . htmlspecialchars($note) . '</p>' : '';
    $label = $type === 'send' ? "You sent {$amt} to {$op}" : "You received {$amt} from {$op}";
    $icon  = $type === 'send' ? '📤' : '📥';
    return send_email($to, "Transaction {$icon}: {$label}", "
        <h2>Transaction Confirmed</h2>
        <p>Hi {$n}, your transaction has been processed.</p>
        <div class='code-box'>
          <p style='color:#a5b4fc;font-size:1.1rem;margin:0'>{$icon} {$label}</p>
        </div>
        {$nt}
        <p>Log in to your PayFlow dashboard to view full details.</p>
    ");
}

function email_welcome(string $to, string $name): bool {
    $n = htmlspecialchars($name);
    return send_email($to, 'Welcome to PayFlow!', "
        <h2>Welcome, {$n}! 🎉</h2>
        <p>Your PayFlow account has been created successfully.</p>
        <p>You can now:</p>
        <ul style='color:#94a3b8;line-height:2'>
          <li>💸 Send money instantly to anyone</li>
          <li>📥 Receive payments securely</li>
          <li>💳 Manage your digital wallet</li>
          <li>📊 Track all your transactions</li>
        </ul>
        <p style='text-align:center'><a href='" . APP_URL . "/dashboard.php' class='btn'>Go to Dashboard</a></p>
    ");
}
