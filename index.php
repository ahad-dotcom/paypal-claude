<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PayFlow — The Future of Digital Payments</title>
<meta name="description" content="Send, receive, and manage money instantly with PayFlow. Secure, fast, and beautifully simple digital payments.">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💸</text></svg>">
</head>
<body>

<!-- ═══ NAVIGATION ══════════════════════════════════════════ -->
<nav class="nav" id="mainNav">
  <div class="container nav-inner">
    <a href="index.php" class="nav-logo">Pay<span>Flow</span></a>
    <button class="nav-toggle" id="navToggle">☰</button>
    <ul class="nav-links" id="navLinks">
      <li><a href="#features">Features</a></li>
      <li><a href="#how-it-works">How it works</a></li>
      <li><a href="#security">Security</a></li>
    </ul>
    <div class="nav-cta">
      <a href="login.php"  class="btn btn-outline btn-sm">Log In</a>
      <a href="signup.php" class="btn btn-primary btn-sm">Get Started</a>
    </div>
  </div>
</nav>

<!-- ═══ HERO ════════════════════════════════════════════════ -->
<section class="hero" id="home">
  <div class="hero-bg"></div>
  <div class="hero-particles"></div>
  <div class="container hero-content">
    <div class="hero-grid">
      <div>
        <div class="hero-badge">🚀 Trusted by 1M+ users worldwide</div>
        <h1 class="hero-title">
          The Future of<br>
          <span class="gradient-text">Digital Payments</span>
        </h1>
        <p class="hero-sub">
          Send money instantly, receive payments securely, and manage your digital wallet — all in one beautifully designed platform.
        </p>
        <div class="hero-btns">
          <a href="signup.php" class="btn btn-primary btn-lg">Create Free Account</a>
          <a href="#how-it-works" class="btn btn-outline btn-lg">See How It Works</a>
        </div>
        <div class="hero-stats">
          <div>
            <div class="hero-stat-value" data-target="1.2" data-suffix="M+" data-prefix="">
              <span data-target="1.2" data-suffix="M+">1.2M+</span>
            </div>
            <div class="hero-stat-label">Active Users</div>
          </div>
          <div>
            <div class="hero-stat-value">
              <span data-target="50" data-suffix="M+">$50M+</span>
            </div>
            <div class="hero-stat-label">Transferred</div>
          </div>
          <div>
            <div class="hero-stat-value">
              <span data-target="99" data-suffix="%">99%</span>
            </div>
            <div class="hero-stat-label">Uptime SLA</div>
          </div>
        </div>
      </div>

      <div class="hero-visual">
        <!-- Floating UI mockup card -->
        <div class="hero-card-float hero-card-float-1">
          <div style="font-size:.75rem;color:rgba(52,211,153,.8);font-weight:600;margin-bottom:4px;">💸 Payment Received</div>
          <div style="font-size:1.2rem;font-weight:800;color:#fff;">+$250.00</div>
          <div style="font-size:.7rem;color:#64748b;margin-top:2px;">from John D. • just now</div>
        </div>

        <div class="hero-card-main">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
            <div>
              <div style="font-size:.75rem;color:rgba(255,255,255,.6);font-weight:600;letter-spacing:.05em;text-transform:uppercase">Total Balance</div>
              <div style="font-size:2.2rem;font-weight:900;color:#fff;letter-spacing:-1px;margin-top:4px;">$4,280.50</div>
            </div>
            <div style="background:rgba(255,255,255,.1);border-radius:50%;width:44px;height:44px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;">💳</div>
          </div>
          <div style="display:flex;gap:10px;margin-bottom:24px;">
            <div style="flex:1;background:rgba(255,255,255,.1);border-radius:8px;padding:12px;text-align:center;">
              <div style="font-size:.7rem;color:rgba(255,255,255,.6);margin-bottom:4px;">Sent</div>
              <div style="color:#f87171;font-weight:700;font-size:.95rem;">-$1,240</div>
            </div>
            <div style="flex:1;background:rgba(255,255,255,.1);border-radius:8px;padding:12px;text-align:center;">
              <div style="font-size:.7rem;color:rgba(255,255,255,.6);margin-bottom:4px;">Received</div>
              <div style="color:#34d399;font-weight:700;font-size:.95rem;">+$2,180</div>
            </div>
          </div>
          <div style="font-size:.75rem;color:rgba(255,255,255,.5);margin-bottom:10px;">Recent Activity</div>
          <?php
          $items = [
            ['👤','Sarah K.','+$320.00','#34d399'],
            ['👤','Coffee Shop','-$5.40','#f87171'],
            ['👤','Mike R.','+$150.00','#34d399'],
          ];
          foreach ($items as $i):
          ?>
          <div style="display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.06);">
            <div style="width:32px;height:32px;background:rgba(255,255,255,.1);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;"><?= $i[0] ?></div>
            <div style="flex:1;font-size:.8rem;color:rgba(255,255,255,.7);font-weight:500;"><?= $i[1] ?></div>
            <div style="font-size:.85rem;font-weight:700;color:<?= $i[3] ?>;"><?= $i[2] ?></div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="hero-card-float hero-card-float-2">
          <div style="font-size:.75rem;color:rgba(165,180,252,.8);font-weight:600;margin-bottom:4px;">🔒 256-bit SSL Secure</div>
          <div style="font-size:.8rem;color:#64748b;">Your money is protected</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ FEATURES ═════════════════════════════════════════════ -->
<section id="features" style="background:var(--bg2);">
  <div class="container">
    <div class="text-center scroll-animate">
      <div class="section-label">Features</div>
      <h2 class="section-title">Everything you need<br>to manage money</h2>
      <p class="section-sub" style="margin:0 auto">A complete digital payment platform with all the tools you need — right at your fingertips.</p>
    </div>
    <div class="features-grid">
      <?php
      $features = [
        ['💸','Instant Transfers','Send money to anyone instantly using their email or username. Zero delays, real-time updates.'],
        ['🔒','Bank-Level Security','256-bit SSL encryption, 2FA authentication, and continuous fraud monitoring keep your funds safe.'],
        ['💳','Smart Wallet','Store multiple payment methods, manage your balance, and track every transaction in one place.'],
        ['📊','Real-time Analytics','Beautiful dashboards and charts give you full visibility into your spending and earning patterns.'],
        ['📱','Mobile Optimized','Fully responsive design that works perfectly on any device — phone, tablet, or desktop.'],
        ['🌍','Multi-Currency','Support for USD and more currencies coming soon. Send money anywhere, anytime.'],
      ];
      foreach ($features as $f): ?>
      <div class="feature-card scroll-animate">
        <div class="feature-icon"><?= $f[0] ?></div>
        <div class="feature-title"><?= $f[1] ?></div>
        <div class="feature-text"><?= $f[2] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ HOW IT WORKS ═════════════════════════════════════════ -->
<section id="how-it-works">
  <div class="container">
    <div class="text-center scroll-animate">
      <div class="section-label">How It Works</div>
      <h2 class="section-title">Up and running in minutes</h2>
    </div>
    <div class="steps-grid">
      <?php
      $steps = [
        ['1','Create Account','Sign up with your email. Verify and you\'re ready to go.'],
        ['2','Add Funds','Link a payment method and add money to your wallet instantly.'],
        ['3','Send Money','Enter the recipient\'s email, the amount, and hit send.'],
        ['4','Track Everything','Monitor all transactions in real-time from your dashboard.'],
      ];
      foreach ($steps as $i => $s): ?>
      <div class="step-card scroll-animate" style="animation-delay:<?= $i * 0.1 ?>s">
        <div class="step-number"><?= $s[0] ?></div>
        <div class="step-title"><?= $s[1] ?></div>
        <div class="step-text"><?= $s[2] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ STATS ════════════════════════════════════════════════ -->
<section class="stats-section" style="padding:70px 0;">
  <div class="container">
    <div class="stats-grid">
      <?php
      $stats = [
        ['1200000','1M+','Registered Users',''],
        ['50','$50M+','Total Transferred',''],
        ['99.9','99.9%','Uptime Guarantee',''],
        ['150','150+','Countries Supported',''],
      ];
      foreach ($stats as $s): ?>
      <div class="text-center scroll-animate">
        <div class="stat-value" data-target="<?= $s[0] ?>"><?= $s[1] ?></div>
        <div class="stat-label"><?= $s[2] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ SECURITY ═════════════════════════════════════════════ -->
<section id="security" style="background:var(--bg2);">
  <div class="container">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center">
      <div class="scroll-animate">
        <div class="section-label">Security First</div>
        <h2 class="section-title">Your security is<br>our top priority</h2>
        <p style="margin-bottom:32px;">Every transaction is protected by military-grade encryption and multiple layers of authentication.</p>
        <div style="display:flex;flex-direction:column;gap:16px;">
          <?php
          $secs = [
            ['🔐','256-Bit SSL Encryption','All data transmitted is encrypted end-to-end.'],
            ['📲','Two-Factor Authentication','Add an extra layer with email OTP verification.'],
            ['🛡','Fraud Detection','Real-time monitoring flags suspicious activity.'],
            ['🔑','Secure Password Hashing','Passwords are hashed with bcrypt — never stored plain.'],
          ];
          foreach ($secs as $s): ?>
          <div style="display:flex;gap:16px;align-items:flex-start;padding:16px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);">
            <div style="font-size:1.4rem;flex-shrink:0;"><?= $s[0] ?></div>
            <div>
              <div style="font-weight:600;color:#fff;margin-bottom:3px;font-size:.95rem;"><?= $s[1] ?></div>
              <div style="font-size:.82rem;color:var(--text-muted);"><?= $s[2] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="scroll-animate" style="animation-delay:.2s">
        <div style="background:var(--gradient-card);border:1px solid rgba(79,70,229,.3);border-radius:var(--radius-lg);padding:40px;text-align:center;box-shadow:var(--shadow-primary);">
          <div style="font-size:5rem;margin-bottom:20px;">🛡</div>
          <h3 style="font-size:1.6rem;margin-bottom:12px;">Bank-Grade<br>Protection</h3>
          <p style="color:var(--text-muted);font-size:.9rem;">Your funds and data are protected by the same standards used by leading financial institutions worldwide.</p>
          <div style="display:flex;justify-content:center;gap:20px;margin-top:24px;padding-top:24px;border-top:1px solid var(--border);">
            <div style="text-align:center;">
              <div style="font-size:1.2rem;font-weight:800;color:#fff;">256-bit</div>
              <div style="font-size:.75rem;color:var(--text-muted);">SSL</div>
            </div>
            <div style="text-align:center;">
              <div style="font-size:1.2rem;font-weight:800;color:#fff;">2FA</div>
              <div style="font-size:.75rem;color:var(--text-muted);">Auth</div>
            </div>
            <div style="text-align:center;">
              <div style="font-size:1.2rem;font-weight:800;color:#fff;">24/7</div>
              <div style="font-size:.75rem;color:var(--text-muted);">Monitoring</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ CTA ══════════════════════════════════════════════════ -->
<section class="cta-section">
  <div class="container text-center scroll-animate">
    <h2 class="cta-title">Ready to experience<br><span class="gradient-text">smarter payments?</span></h2>
    <p style="font-size:1.1rem;margin:16px auto 36px;max-width:500px;">Join over a million users who trust PayFlow for their digital transactions every day.</p>
    <div style="display:flex;justify-content:center;gap:14px;flex-wrap:wrap;">
      <a href="signup.php" class="btn btn-primary btn-lg">Create Free Account</a>
      <a href="login.php"  class="btn btn-outline btn-lg">Log In</a>
    </div>
  </div>
</section>

<!-- ═══ FOOTER ═══════════════════════════════════════════════ -->
<footer>
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-logo">Pay<span>Flow</span></div>
        <p class="footer-desc">The future of digital payments. Send, receive, and manage your money securely — from anywhere in the world.</p>
      </div>
      <div>
        <div class="footer-heading">Product</div>
        <ul class="footer-links">
          <li><a href="#features">Features</a></li>
          <li><a href="#security">Security</a></li>
          <li><a href="signup.php">Sign Up</a></li>
          <li><a href="login.php">Log In</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-heading">Legal</div>
        <ul class="footer-links">
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Service</a></li>
          <li><a href="#">Cookie Policy</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-heading">Support</div>
        <ul class="footer-links">
          <li><a href="#">Help Center</a></li>
          <li><a href="#">Contact Us</a></li>
          <li><a href="#">Status Page</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> PayFlow. All rights reserved.</span>
      <span style="color:var(--text-muted)">Made with ❤ for secure payments</span>
    </div>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
