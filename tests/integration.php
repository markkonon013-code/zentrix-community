<?php
declare(strict_types=1);

function assert_true(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: ".$message.PHP_EOL);
        exit(1);
    }
    echo "PASS: ".$message.PHP_EOL;
}

require_once __DIR__ . '/../app/bootstrap.php';

$pdo = db();
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach (['users', 'audit_logs', 'rate_limits'] as $table) {
    assert_true(in_array($table, $tables, true), "schema creates {$table}");
}

$identity = 'integration-'.bin2hex(random_bytes(8));
$limit = 3;
$window = 60;
assert_true(rate_limit_hit('test_action', $identity, $limit, $window), 'first request is allowed');
assert_true(rate_limit_hit('test_action', $identity, $limit, $window), 'second request is allowed');
assert_true(rate_limit_hit('test_action', $identity, $limit, $window), 'request at limit is allowed');
assert_true(!rate_limit_hit('test_action', $identity, $limit, $window), 'request above limit is rejected');

$key = hash_hmac('sha256', "test_action\0".$identity, (string)getenv('ZENTRIX_APP_KEY'));
$stale = $pdo->prepare('UPDATE rate_limits SET window_started_at = ? WHERE rate_key = ?');
$stale->execute([time() - $window - 5, $key]);
assert_true(rate_limit_hit('test_action', $identity, $limit, $window), 'expired window resets the counter');

$before = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
audit_event(null, 'integration.test', ['source' => 'ci']);
$after = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
assert_true($after === $before + 1, 'audit event is persisted');

$pdo->exec('DROP TABLE audit_logs');
audit_event(null, 'integration.audit_unavailable');
assert_true(true, 'audit failure does not throw');

echo "All MariaDB integration tests passed.".PHP_EOL;
