<?php
declare(strict_types=1);

if (!defined('ZENTRIX_BOOTSTRAPPED')) define('ZENTRIX_BOOTSTRAPPED', true);
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('zentrix_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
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
    $host=env_value('ZENTRIX_DB_HOST'); $name=env_value('ZENTRIX_DB_NAME');
    $user=env_value('ZENTRIX_DB_USER'); $pass=env_value('ZENTRIX_DB_PASS');
    if (!$host || !$name || !$user || $pass===null) throw new RuntimeException('Database configuration is incomplete.');
    $pdo=new PDO('mysql:host='.$host.';dbname='.$name.';charset=utf8mb4',$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
    ]);
    return $pdo;
}
function e(?string $value): string { return htmlspecialchars($value ?? '',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): bool {
    $sent=$_POST['csrf_token'] ?? '';
    return is_string($sent) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'],$sent);
}
function rate_limit_hit(string $action,string $identity,int $limit,int $windowSeconds): bool {
    if ($action==='' || $identity==='' || $limit<1 || $windowSeconds<1) throw new InvalidArgumentException('Invalid rate limit parameters.');
    $secret=env_value('ZENTRIX_APP_KEY','');
    $material=$action."\0".$identity;
    $rateKey=$secret!=='' ? hash_hmac('sha256',$material,$secret) : hash('sha256',$material);
    $now=time(); $cutoff=$now-$windowSeconds; $pdo=db();
    $upsert=$pdo->prepare('INSERT INTO rate_limits (rate_key,action,window_started_at,attempts) VALUES (?,?,?,1)
        ON DUPLICATE KEY UPDATE attempts=IF(window_started_at < ?,1,attempts+1),
        window_started_at=IF(window_started_at < ?,?,window_started_at)');
    $upsert->execute([$rateKey,$action,$now,$cutoff,$cutoff,$now]);
    $query=$pdo->prepare('SELECT attempts FROM rate_limits WHERE rate_key=? LIMIT 1');
    $query->execute([$rateKey]);
    return (int)$query->fetchColumn()<=$limit;
}
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    try {
        $stmt=db()->prepare('SELECT id,email,display_name,role,status,email_verified_at FROM users WHERE id=? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]); $user=$stmt->fetch();
        if (!$user || $user['status']!=='active' || empty($user['email_verified_at'])) {
            $_SESSION=[]; session_regenerate_id(true); return null;
        }
        return $user;
    } catch (Throwable $exception) {
        error_log('ZENTRIX session lookup error: '.$exception->getMessage()); return null;
    }
}
function require_auth(): array {
    $user=current_user();
    if (!$user) { header('Location: /login.php'); exit; }
    return $user;
}
function audit_event(?int $userId,string $event,array $metadata=[]): void {
    try {
        $ip=$_SERVER['REMOTE_ADDR'] ?? ''; $key=env_value('ZENTRIX_APP_KEY','');
        $ipHash=$key!=='' ? hash_hmac('sha256',$ip,$key) : null;
        $stmt=db()->prepare('INSERT INTO audit_logs (user_id,event,metadata,ip_hash,created_at) VALUES (?,?,?,?,NOW())');
        $stmt->execute([$userId,$event,json_encode($metadata,JSON_UNESCAPED_UNICODE),$ipHash]);
    } catch (Throwable $exception) { error_log('ZENTRIX audit write failed: '.$exception->getMessage()); }
}
function base_url(): string {
    $url=rtrim((string)env_value('ZENTRIX_BASE_URL',''),' /');
    if (!$url || !filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https') {
        throw new RuntimeException('ZENTRIX_BASE_URL must be a valid HTTPS URL.');
    }
    return $url;
}
function send_email(string $to,string $subject,string $html,string $text): void {
    $autoload=__DIR__.'/../vendor/autoload.php';
    if (!is_file($autoload)) throw new RuntimeException('Composer dependencies are not installed.');
    require_once $autoload;
    $mail=new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host=(string)env_value('ZENTRIX_SMTP_HOST');
    $mail->Port=(int)env_value('ZENTRIX_SMTP_PORT','587');
    $mail->SMTPAuth=true;
    $mail->Username=(string)env_value('ZENTRIX_SMTP_USER');
    $mail->Password=(string)env_value('ZENTRIX_SMTP_PASS');
    $secure=(string)env_value('ZENTRIX_SMTP_SECURE','tls');
    $mail->SMTPSecure=$secure==='ssl' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet='UTF-8';
    $from=(string)env_value('ZENTRIX_MAIL_FROM');
    $fromName=(string)env_value('ZENTRIX_MAIL_FROM_NAME','ZENTRIX');
    if (!$mail->Host || !$mail->Username || !$mail->Password || !filter_var($from,FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('SMTP configuration is incomplete.');
    }
    $mail->setFrom($from,$fromName); $mail->addAddress($to);
    $mail->isHTML(true); $mail->Subject=$subject; $mail->Body=$html; $mail->AltBody=$text;
    $mail->send();
}
function issue_action_token(int $userId,string $purpose,int $ttlSeconds): string {
    if (!in_array($purpose,['verify_email','password_reset'],true)) throw new InvalidArgumentException('Invalid token purpose.');
    $token=bin2hex(random_bytes(32)); $hash=hash('sha256',$token); $pdo=db();
    $pdo->beginTransaction();
    try {
        $delete=$pdo->prepare('DELETE FROM auth_tokens WHERE user_id=? AND purpose=?');
        $delete->execute([$userId,$purpose]);
        $insert=$pdo->prepare('INSERT INTO auth_tokens (user_id,purpose,token_hash,expires_at,created_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL ? SECOND),NOW())');
        $insert->execute([$userId,$purpose,$hash,$ttlSeconds]);
        $pdo->commit();
    } catch (Throwable $exception) { $pdo->rollBack(); throw $exception; }
    return $token;
}
function consume_action_token(string $token,string $purpose): ?int {
    if (!preg_match('/^[a-f0-9]{64}$/D',$token) || !in_array($purpose,['verify_email','password_reset'],true)) return null;
    $pdo=db(); $pdo->beginTransaction();
    try {
        $stmt=$pdo->prepare('SELECT id,user_id FROM auth_tokens WHERE token_hash=? AND purpose=? AND expires_at>NOW() FOR UPDATE');
        $stmt->execute([hash('sha256',$token),$purpose]); $row=$stmt->fetch();
        if (!$row) { $pdo->rollBack(); return null; }
        $delete=$pdo->prepare('DELETE FROM auth_tokens WHERE id=?'); $delete->execute([(int)$row['id']]);
        $pdo->commit(); return (int)$row['user_id'];
    } catch (Throwable $exception) { $pdo->rollBack(); throw $exception; }
}

function reset_password_with_token(string $token,string $password): bool {
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return false;
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $stmt=$pdo->prepare('SELECT id,user_id FROM auth_tokens WHERE token_hash=? AND purpose=\'password_reset\' AND expires_at>NOW() FOR UPDATE');
        $stmt->execute([hash('sha256',$token)]);
        $row=$stmt->fetch();
        if (!$row) { $pdo->rollBack(); return false; }
        $update=$pdo->prepare('UPDATE users SET password_hash=? WHERE id=? AND status=\'active\' AND email_verified_at IS NOT NULL');
        $update->execute([password_hash($password,PASSWORD_DEFAULT),(int)$row['user_id']]);
        if ($update->rowCount()!==1) { $pdo->rollBack(); return false; }
        $delete=$pdo->prepare('DELETE FROM auth_tokens WHERE user_id=?');
        $delete->execute([(int)$row['user_id']]);
        $pdo->commit();
        return true;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }
}

function page_error(string $message): void {
    http_response_code(400);
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/assets/site.css"><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX</span></a><h1>Не удалось выполнить действие</h1><p>'.e($message).'</p><a class="button button-primary" href="/">На главную</a></section></main></html>';
    exit;
}
