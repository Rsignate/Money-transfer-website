<?php
// Loaded by every page: security headers, session, helpers.

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'");

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/data.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------- Output and request helpers ---------- */

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_str(string $key): string {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF protection ---------- */

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/* ---------- Authentication ---------- */

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $st = db()->prepare('SELECT id, username, email, balance_cents FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $row;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in first.');
        redirect('login.php');
    }
    return $user;
}

/* ---------- Money helpers (all amounts are stored as integer cents) ---------- */

function money($cents): string {
    return '$' . number_format(((int)$cents) / 100, 2);
}

// Turns "25", "25.5" or "$1,250.00" into cents. Returns null if invalid.
function parse_amount_cents(string $s): ?int {
    $s = trim(str_replace(['$', ','], '', $s));
    if (!preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $s, $m)) {
        return null;
    }
    $whole = (int)$m[1];
    $frac  = isset($m[2]) ? (int)str_pad($m[2], 2, '0') : 0;
    return $whole * 100 + $frac;
}

function calc_fee(int $amountCents): int {
    $cfg = config();
    $fee = (int)round($amountCents * $cfg['fee_percent'] / 100);
    return max($cfg['min_fee_cents'], $fee);
}

/* ---------- Notifications ---------- */

function notify(int $userId, string $title, string $message): void {
    $st = db()->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)');
    $st->execute([$userId, substr($title, 0, 100), substr($message, 0, 255)]);
}

function unread_count(int $userId): int {
    $st = db()->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int)$st->fetch()['c'];
}

/* ---------- Encryption at rest (AES-256-GCM) for sensitive fields ---------- */

function crypto_key(): string {
    return hash('sha256', config()['app_key'], true);
}

function encrypt_value(string $plain): string {
    $iv  = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed. Check that the PHP openssl extension is enabled.');
    }
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_value(string $blob): string {
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    $iv     = substr($raw, 0, 12);
    $tag    = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain  = openssl_decrypt($cipher, 'aes-256-gcm', crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

function mask_mobile(string $mobile): string {
    return $mobile === '' ? '(unavailable)' : '****' . substr($mobile, -4);
}
