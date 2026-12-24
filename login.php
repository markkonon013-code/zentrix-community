<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
if (current_user()) { header('Location: /dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Сессия формы истекла. Обновите страницу.'; }
    else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Проверьте адрес электронной почты и пароль.';
        } else {
            try {
                $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                $ipAllowed = rate_limit_hit('login_ip', $ip, 10, 900);
                $identityAllowed = rate_limit_hit('login_identity', $email, 8, 900);
                if (!$ipAllowed || !$identityAllowed) {
                    http_response_code(429);
                    $error = 'Слишком много попыток. Повторите вход через 15 минут.';
                } else {
                    $stmt = db()->prepare('SELECT id, password_hash, status FROM users WHERE email = ? LIMIT 1');
                    $stmt->execute([$email]);
                    $row = $stmt->fetch();
                    if ($row && $row['status'] === 'active' && password_verify($password, $row['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int)$row['id'];
                        audit_event((int)$row['id'], 'auth.login');
                        header('Location: /dashboard.php'); exit;
                    }
                    $error = 'Не удалось войти. Проверьте данные и попробуйте снова.';
                }
            } catch (Throwable $exception) {
                error_log('ZENTRIX login error: '.$exception->getMessage());
                $error = 'Сервис авторизации временно недоступен.';
            }
        }
    }
}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Вход — ZENTRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX<small>COMMUNITY SYSTEM</small></span></a><div class="eyebrow">ACCOUNT ACCESS</div><h1>С возвращением.</h1><p class="auth-intro">Войдите в аккаунт ZENTRIX, чтобы продолжить работу.</p><?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?><form method="post" action="/login.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Email<input type="email" name="email" autocomplete="username" required maxlength="190"></label><label>Пароль<input type="password" name="password" autocomplete="current-password" required></label><button class="button button-primary button-full" type="submit">Войти в систему <span>↗</span></button></form><p class="auth-foot">Нет аккаунта? <a href="/register.php">Зарегистрироваться</a></p><a class="back-link" href="/">← На главную</a></section></main></body></html>