<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
$user = require_auth();
if ($user['role'] !== 'admin') {
    http_response_code(403);
    page_error('У вашей учётной записи нет доступа к административной панели.');
}
$error = '';
$notice = isset($_GET['updated']) ? 'Изменения сохранены.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(400);
        $error = 'Сессия формы истекла. Обновите страницу.';
    } else {
        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $action = (string)($_POST['action'] ?? '');
        if (!$targetId || $targetId < 1 || (int)$targetId === (int)$user['id']) {
            $error = 'Нельзя изменить эту учётную запись.';
        } elseif (!in_array($action, ['set_role', 'set_status'], true)) {
            $error = 'Неизвестное действие.';
        } else {
            try {
                $pdo = db();
                $pdo->beginTransaction();
                // Lock active administrator rows to serialize last-admin checks.
                $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE")->fetchAll();
                $targetStmt = $pdo->prepare('SELECT id, role, status FROM users WHERE id = ? FOR UPDATE');
                $targetStmt->execute([(int)$targetId]);
                $target = $targetStmt->fetch();
                if (!$target) {
                    throw new DomainException('Пользователь не найден.');
                }
                if ($action === 'set_role') {
                    $newRole = (string)($_POST['role'] ?? '');
                    if (!in_array($newRole, ['user', 'admin'], true)) {
                        throw new DomainException('Недопустимая роль.');
                    }
                    if ($target['role'] === 'admin' && $target['status'] === 'active' && $newRole !== 'admin' && count($admins) <= 1) {
                        throw new DomainException('Нельзя снять права с последнего активного администратора.');
                    }
                    $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                    $stmt->execute([$newRole, (int)$targetId]);
                    $event = 'admin.user_role_changed';
                    $metadata = ['target_user_id' => (int)$targetId, 'role' => $newRole];
                } else {
                    $newStatus = (string)($_POST['status'] ?? '');
                    if (!in_array($newStatus, ['active', 'blocked'], true)) {
                        throw new DomainException('Недопустимый статус.');
                    }
                    if ($target['role'] === 'admin' && $target['status'] === 'active' && $newStatus !== 'active' && count($admins) <= 1) {
                        throw new DomainException('Нельзя заблокировать последнего активного администратора.');
                    }
                    $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
                    $stmt->execute([$newStatus, (int)$targetId]);
                    $event = 'admin.user_status_changed';
                    $metadata = ['target_user_id' => (int)$targetId, 'status' => $newStatus];
                }
                $pdo->commit();
                audit_event((int)$user['id'], $event, $metadata);
                header('Location: /admin.php?updated=1');
                exit;
            } catch (DomainException $exception) {
                if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
                $error = $exception->getMessage();
            } catch (Throwable $exception) {
                if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
                error_log('ZENTRIX admin action failed: '.$exception->getMessage());
                $error = 'Не удалось выполнить действие. Проверьте журнал сервера.';
            }
        }
    }
}
$users = db()->query('SELECT id, email, display_name, role, status, created_at FROM users ORDER BY id DESC LIMIT 100')->fetchAll();
$logs = db()->query('SELECT event, user_id, created_at FROM audit_logs ORDER BY id DESC LIMIT 30')->fetchAll();
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Администрирование — ZENTRIX</title><link rel="stylesheet" href="/assets/site.css"></head><body><header class="header dashboard-header"><a class="brand" href="/"><span class="brand-mark">Z</span><span>ZENTRIX<small>ADMINISTRATION</small></span></a><a class="button button-ghost" href="/dashboard.php">В кабинет</a></header><main class="dashboard wrap"><div class="eyebrow">SYSTEM CONTROL</div><h1>Администрирование<span>.</span></h1><p class="lead">Управление учётными записями и журнал системных событий.</p><?php if ($notice): ?><div class="alert"><?= e($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?><section class="dash-card table-card"><h2>Пользователи</h2><div class="table-scroll"><table><thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Роль</th><th>Статус</th><th>Действия</th></tr></thead><tbody><?php foreach ($users as $item): ?><tr><td><?= (int)$item['id'] ?></td><td><?= e($item['display_name']) ?></td><td><?= e($item['email']) ?></td><td><?= e($item['role']) ?></td><td><?= e($item['status']) ?></td><td><?php if ((int)$item['id'] !== (int)$user['id']): ?><form method="post" action="/admin.php" class="admin-action"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="action" value="set_role"><select name="role" aria-label="Роль пользователя"><option value="user" <?= $item['role'] === 'user' ? 'selected' : '' ?>>user</option><option value="admin" <?= $item['role'] === 'admin' ? 'selected' : '' ?>>admin</option></select><button class="button button-ghost" type="submit">Роль</button></form><form method="post" action="/admin.php" class="admin-action"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="action" value="set_status"><select name="status" aria-label="Статус пользователя"><option value="active" <?= $item['status'] === 'active' ? 'selected' : '' ?>>active</option><option value="blocked" <?= $item['status'] === 'blocked' ? 'selected' : '' ?>>blocked</option></select><button class="button button-ghost" type="submit">Статус</button></form><?php else: ?><span>Текущий аккаунт</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section><section class="dash-card table-card"><h2>Последние события</h2><div class="table-scroll"><table><thead><tr><th>Событие</th><th>ID пользователя</th><th>Дата</th></tr></thead><tbody><?php foreach ($logs as $log): ?><tr><td><?= e($log['event']) ?></td><td><?= (int)$log['user_id'] ?></td><td><?= e($log['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></section></main></body></html>