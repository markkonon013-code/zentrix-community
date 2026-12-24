<?php
declare(strict_types=1);

if (!defined('ZENTRIX_BOOTSTRAPPED')) {
    define('ZENTRIX_BOOTSTRAPPED', true);
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('zentrix_session');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Lax'
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

function env_value(string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $host = env_value('ZENTRIX_DB_HOST');
    $name = env_value('ZENTRIX_DB_NAME');
    $user = env_value('ZENTRIX_DB_USER');
    $pass = env_value('ZENTRIX_DB_PASS');
    if (!$host || !$name || !$user || $pass === null) {
        throw new RuntimeException('Database configuration is incomplete.');
    }
    $dsn = 'mysql:host='.$host.';dbname='.$name.';charset=utf8mb4';
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): bool {
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/**
 * Counts requests in a fixed window. The key is never stored in plaintext.
 * Requires the rate_limits table from database/schema.sql.
 */
function rate_limit_hit(string $action, string $identity, int $limit, int $windowSeconds): bool {
    if ($action === '' || $identity === '' || $limit < 1 || $windowSeconds < 1) {
        throw new InvalidArgumentException('Invalid rate limit parameters.');
    }
    $secret = env_value('ZENTRIX_APP_KEY', '');
    $material = $action."\0".$identity;
    $rateKey = $secret !== '' ? hash_hmac('sha256', $material, $secret) : hash('sha256', $material);
    $now = time();
    $cutoff = $now - $windowSeconds;
    $pdo = db();
    $upsert = $pdo->prepare(
        'INSERT INTO rate_limits (rate_key, action, window_started_at, attempts) VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE
           attempts = IF(window_started_at < ?, 1, attempts + 1),
           window_started_at = IF(window_started_at < ?, ?, window_started_at)'
    );
    $upsert->execute([$rateKey, $action, $now, $cutoff, $cutoff, $now]);
    $query = $pdo->prepare('SELECT attempts FROM rate_limits WHERE rate_key = ? LIMIT 1');
    $query->execute([$rateKey]);
    return (int)$query->fetchColumn() <= $limit;
}
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    try {
        $stmt = db()->prepare('SELECT id, email, display_name, role, status FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user || $user['status'] !== 'active') {
            $_SESSION = [];
            session_regenerate_id(true);
            return null;
        }
        return $user;
    } catch (Throwable $exception) {
        error_log('ZENTRIX session lookup error: '.$exception->getMessage());
        return null;
    }
}
function require_auth(): array {
    $user = current_user();
    if (!$user) {
        header('Location: /login.php');
        exit;
    }
    return $user;
}
function audit_event(?int $userId, string $event, array $metadata = []): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $key = env_value('ZENTRIX_APP_KEY', '');
        $ipHash = $key !== '' ? hash_hmac('sha256', $ip, $key) : null;
        $stmt = db()->prepare('INSERT INTO audit_logs (user_id, event, metadata, ip_hash, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$userId, $event, json_encode($metadata, JSON_UNESCAPED_UNICODE), $ipHash]);
    } catch (Throwable $exception) {
        // Audit is best-effort: an audit outage must not undo a successful auth action.
        error_log('ZENTRIX audit write failed: '.$exception->getMessage());
    }
}
function page_error(string $message): void {
    http_response_code(400);
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/assets/site.css"><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX</span></a><h1>Не удалось выполнить действие</h1><p>'.e($message).'</p><a class="button button-primary" href="/">На главную</a></section></main></html>';
    exit;
}
