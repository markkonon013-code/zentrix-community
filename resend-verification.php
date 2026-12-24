<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$message='Если аккаунт существует и ещё не подтверждён, письмо будет отправлено.';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) $error='Сессия формы истекла. Обновите страницу.';
    else {
        $email=strtolower(trim((string)($_POST['email']??'')));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Укажите корректный email.';
        else try {
            $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
            if (!rate_limit_hit('verify_resend_ip',$ip,5,3600)||!rate_limit_hit('verify_resend_email',$email,3,3600)) {
                http_response_code(429); $error='Слишком много запросов. Повторите попытку позже.';
            } else {
                $stmt=db()->prepare('SELECT id,display_name FROM users WHERE email=? AND status=\'active\' AND email_verified_at IS NULL LIMIT 1');
                $stmt->execute([$email]); $row=$stmt->fetch();
                if ($row) {
                    $token=issue_action_token((int)$row['id'],'verify_email',86400);
                    $url=base_url().'/verify-email.php?token='.rawurlencode($token);
                    send_email($email,'Подтверждение email — ZENTRIX','<p>Здравствуйте, '.e($row['display_name']).'.</p><p><a href="'.e($url).'">Подтвердить email</a></p><p>Ссылка действует 24 часа.</p>','Подтвердите email: '.$url.' Ссылка действует 24 часа.');
                }
                $message='Если аккаунт существует и ещё не подтверждён, письмо будет отправлено.';
            }
        } catch (Throwable $exception) { error_log('ZENTRIX resend verification error: '.$exception->getMessage()); $message='Не удалось обработать запрос. Попробуйте позже.'; }
    }
}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Повторная отправка — ZENTRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX</span></a><div class="eyebrow">EMAIL VERIFICATION</div><h1>Повторное письмо.</h1><p class="auth-intro"><?=e($message)?></p><?php if($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Email<input type="email" name="email" required maxlength="190"></label><button class="button button-primary button-full" type="submit">Отправить письмо</button></form><a class="back-link" href="/login.php">← Ко входу</a></section></main></body></html>
