<?php
// ============================================================
//  PayFlow — Helper Functions
// ============================================================

/**
 * Redirect to a URL
 */
function redirect(string $url): void {
    header('Location: ' . APP_URL . '/' . ltrim($url, '/'));
    exit;
}

/**
 * Escape output to prevent XSS
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Format currency
 */
function money(float $amount, string $currency = 'USD'): string {
    return '$' . number_format($amount, 2);
}

/**
 * Generate a unique transaction ID
 */
function gen_txn_id(): string {
    return 'TXN' . strtoupper(bin2hex(random_bytes(8)));
}

/**
 * Generate a secure token
 */
function gen_token(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}

/**
 * Generate a 6-digit OTP
 */
function gen_otp(): string {
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Verify CSRF token
 */
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

/**
 * Flash message (set + get)
 */
function flash(string $key, string $msg = '', string $type = 'info'): ?array {
    if ($msg !== '') {
        $_SESSION['flash'][$key] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $f = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $f;
    }
    return null;
}

/**
 * Render a flash alert HTML block
 */
function render_flash(string $key): string {
    $f = flash($key);
    if (!$f) return '';
    $icons = ['success' => '✓', 'danger' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
    $icon  = $icons[$f['type']] ?? 'ℹ';
    return sprintf(
        '<div class="alert alert-%s"><span class="alert-icon">%s</span> %s</div>',
        e($f['type']), $icon, e($f['msg'])
    );
}

/**
 * Get current logged-in user from DB
 */
function current_user(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND status = "active" LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Get unread notification count
 */
function unread_notifications(PDO $pdo, int $user_id): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

/**
 * Create a notification for a user
 */
function notify(PDO $pdo, int $user_id, string $title, string $message, string $type = 'info'): void {
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)');
    $stmt->execute([$user_id, $title, $message, $type]);
}

/**
 * Time ago helper
 */
function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . 'm ago';
    if ($diff < 86400)  return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}

/**
 * Sanitise email
 */
function clean_email(string $email): string {
    return strtolower(trim(filter_var($email, FILTER_SANITIZE_EMAIL)));
}

/**
 * Get user avatar initials
 */
function avatar_initials(string $name): string {
    $parts = explode(' ', trim($name));
    $init  = strtoupper($parts[0][0] ?? '?');
    if (isset($parts[1][0])) $init .= strtoupper($parts[1][0]);
    return $init;
}

/**
 * Is user logged in?
 */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

/**
 * Require login — redirect to login page if not
 */
function require_login(): void {
    if (!is_logged_in()) {
        flash('error', 'Please log in to continue.', 'warning');
        redirect('login.php');
    }
}

/**
 * Redirect if already logged in
 */
function redirect_if_logged_in(): void {
    if (is_logged_in()) redirect('dashboard.php');
}
