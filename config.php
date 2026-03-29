<?php
// ============================================================
//  PayFlow — Application Configuration
// ============================================================

define('APP_NAME',    'PayFlow');
define('APP_TAGLINE', 'The Future of Digital Payments');
define('APP_VERSION', '1.0.0');

// ── Database ─────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'ahad_ahad');
define('DB_USER',    'ahad_ahad');
define('DB_PASS',    'Jq@KF#JCEKJXy7#R');
define('DB_CHARSET', 'utf8mb4');

// ── Session ───────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.gc_maxlifetime', 7200);
    session_start();
}

// ── CSRF Token ────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── App Base URL ──────────────────────────────────────────────
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('APP_URL', 'http://ahad.chowkidar.net/paypal');

// ── Transaction Fee ──────────────────────────────────────────
define('TRANSACTION_FEE', 0.00);   // 0 % for now
define('MIN_TRANSFER',    1.00);
define('MAX_TRANSFER',    10000.00);

// ── Database PDO ─────────────────────────────────────────────
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('DB Error: ' . $e->getMessage());
    http_response_code(503);
    die('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Unavailable</title>
    <style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Inter,sans-serif;background:#0f0e17;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;text-align:center}
    .box{padding:3rem;background:rgba(255,255,255,.05);border-radius:1.5rem;border:1px solid rgba(255,255,255,.1)}h1{font-size:2rem;color:#ef4444;margin-bottom:1rem}p{color:#94a3b8}</style>
    </head><body><div class="box"><h1>⚠ Service Unavailable</h1><p>Database connection failed. Please contact support.</p></div></body></html>');
}
