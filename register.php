<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
if (current_user()) { header('Location: /dashboard.php'); exit; }
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) $error='Сессия формы истекла. Обновите страницу.';
    else {
        $name=trim((string)($_POST['display_name']??'')); $email=strtolower(trim((string)($_POST['email']??'')));
        $password=(string)($_POST['password']??'');
        if (mb_strlen($name)<2 || mb_strlen($name)>80 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<12) {
            $error='Укажите имя, корректный email и пароль длиной не менее 12 символов.';
        } else {
            try {
                $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
                if (!rate_limit_hit('register_ip',$ip,5,3600)) { http_response_code(429); $error='Превышен лимит регистраций. Повторите попытку через час.'; }
                else {
                    $stmt=db()->prepare("INSERT INTO users (email,display_name,password_hash,role,status,created_at) VALUES (?,?,?,'user','active',NOW())");
                    $stmt->execute([$email,$name,password_hash($password,PASSWORD_DEFAULT)]);
                    $id=(int)db()->lastInsertId();
                    $token=issue_action_token($id,'verify_email',86400);
                    $url=base_url().'/verify-email.php?token='.rawurlencode($token);
                    send_email($email,'Подтверждение email — ZENTRIX',
                        '<p>Здравствуйте, '.e($name).'.</p><p>Подтвердите адрес электронной почты, чтобы активировать аккаунт ZENTRIX.</p><p><a href="'.e($url).'">Подтвердить email</a></p><p>Ссылка действует 24 часа.</p>',
                        "Здравствуйте, {$name}. Подтвердите email: {$url}\nСсылка действует 24 часа.");
                    audit_event($id,'auth.register_pending');
                    $success='Аккаунт создан. Проверьте почту и перейдите по ссылке подтверждения.';
                }
            } catch (PDOException $exception) {
                if ($exception->getCode()==='23000') $error='Аккаунт с таким email уже существует.';
                else { error_log('ZENTRIX registration error: '.$exception->getMessage()); $error='Не удалось создать аккаунт. Попробуйте позже.'; }
            } catch (Throwable $exception) {
                error_log('ZENTRIX registration/mail error: '.$exception->getMessage());
                $error='Аккаунт мог быть создан, но письмо отправить не удалось. Используйте повторную отправку подтверждения.';
            }
        }
    }
}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Регистрация — ZENTRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX<small>COMMUNITY SYSTEM</small></span></a><div class="eyebrow">CREATE YOUR ACCOUNT</div><h1>Начните с ZENTRIX.</h1><p class="auth-intro">Создайте аккаунт для доступа к платформе.</p><?php if($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?><?php if($success): ?><div class="alert"><?=e($success)?></div><?php endif; ?><form method="post" action="/register.php"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Имя<input type="text" name="display_name" autocomplete="name" required minlength="2" maxlength="80"></label><label>Email<input type="email" name="email" autocomplete="email" required maxlength="190"></label><label>Пароль<input type="password" name="password" autocomplete="new-password" required minlength="12"><small>Не менее 12 символов.</small></label><button class="button button-primary button-full" type="submit">Создать аккаунт <span>↗</span></button></form><p class="auth-foot">Уже зарегистрированы? <a href="/login.php">Войти</a></p><a class="back-link" href="/">← На главную</a></section></main></body></html>
