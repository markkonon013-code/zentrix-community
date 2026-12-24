<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$token=(string)($_GET['token']??$_POST['token']??''); $error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) $error='Сессия формы истекла. Обновите страницу.';
    else {
        $password=(string)($_POST['password']??''); $confirm=(string)($_POST['password_confirm']??'');
        if (strlen($password)<12 || $password!==$confirm) $error='Пароли должны совпадать и содержать не менее 12 символов.';
        else try {
            $pdo=db(); $id=consume_action_token($token,'password_reset');
            if (!$id) $error='Ссылка недействительна или срок её действия истёк.';
            else {
                $stmt=$pdo->prepare('UPDATE users SET password_hash=? WHERE id=? AND status=\'active\' AND email_verified_at IS NOT NULL');
                $stmt->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
                if ($stmt->rowCount()===1) {
                    $pdo->prepare('DELETE FROM auth_tokens WHERE user_id=?')->execute([$id]);
                    audit_event($id,'auth.password_reset_completed'); $success='Пароль изменён. Теперь можно войти с новым паролем.';
                } else $error='Не удалось обновить пароль.';
            }
        } catch (Throwable $exception) { error_log('ZENTRIX password reset error: '.$exception->getMessage()); $error='Не удалось изменить пароль. Попробуйте позже.'; }
    }
}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Новый пароль — ZENTRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX</span></a><div class="eyebrow">SET NEW PASSWORD</div><h1>Новый пароль.</h1><?php if($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?><?php if($success): ?><div class="alert"><?=e($success)?></div><a class="button button-primary button-full" href="/login.php">Перейти ко входу</a><?php else: ?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="token" value="<?=e($token)?>"><label>Новый пароль<input type="password" name="password" required minlength="12" autocomplete="new-password"></label><label>Повторите пароль<input type="password" name="password_confirm" required minlength="12" autocomplete="new-password"></label><button class="button button-primary button-full" type="submit">Сохранить пароль</button></form><?php endif; ?><a class="back-link" href="/login.php">← Ко входу</a></section></main></body></html>
