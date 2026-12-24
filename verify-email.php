<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$token=(string)($_GET['token']??'');
$message='Ссылка недействительна или срок её действия истёк.';
try {
    $id=consume_action_token($token,'verify_email');
    if ($id) {
        $stmt=db()->prepare('UPDATE users SET email_verified_at=COALESCE(email_verified_at,NOW()) WHERE id=? AND status=\'active\'');
        $stmt->execute([$id]);
        if ($stmt->rowCount()>0) { audit_event($id,'auth.email_verified'); $message='Email подтверждён. Теперь можно войти в ZENTRIX.'; }
    }
} catch (Throwable $exception) { error_log('ZENTRIX email verification error: '.$exception->getMessage()); $message='Не удалось подтвердить email. Попробуйте позже.'; }
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Подтверждение email — ZENTRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body><main class="auth-wrap"><section class="auth-card"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX</span></a><div class="eyebrow">EMAIL VERIFICATION</div><h1>Проверка адреса.</h1><p class="auth-intro"><?=e($message)?></p><a class="button button-primary button-full" href="/login.php">Перейти ко входу</a></section></main></body></html>
