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

$pdo=db();
$tables=$pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach (['users','audit_logs','rate_limits','auth_tokens'] as $table) {
    assert_true(in_array($table,$tables,true),"schema creates {$table}");
}
$columns=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
assert_true(in_array('email_verified_at',$columns,true),'users table has email verification timestamp');

$identity='integration-'.bin2hex(random_bytes(8)); $limit=3; $window=60;
assert_true(rate_limit_hit('test_action',$identity,$limit,$window),'first request is allowed');
assert_true(rate_limit_hit('test_action',$identity,$limit,$window),'second request is allowed');
assert_true(rate_limit_hit('test_action',$identity,$limit,$window),'request at limit is allowed');
assert_true(!rate_limit_hit('test_action',$identity,$limit,$window),'request above limit is rejected');
$key=hash_hmac('sha256',"test_action\0".$identity,(string)getenv('ZENTRIX_APP_KEY'));
$stale=$pdo->prepare('UPDATE rate_limits SET window_started_at=? WHERE rate_key=?');
$stale->execute([time()-$window-5,$key]);
assert_true(rate_limit_hit('test_action',$identity,$limit,$window),'expired window resets the counter');

$email='integration-'.bin2hex(random_bytes(5)).'@example.test';
$insert=$pdo->prepare("INSERT INTO users (email,display_name,password_hash,role,status,created_at) VALUES (?,?,?,'user','active',NOW())");
$insert->execute([$email,'Integration Test',password_hash('test-password-123',PASSWORD_DEFAULT)]);
$userId=(int)$pdo->lastInsertId();
$token=issue_action_token($userId,'verify_email',3600);
assert_true(consume_action_token($token,'verify_email')===$userId,'valid one-time token is consumed for its owner');
assert_true(consume_action_token($token,'verify_email')===null,'consumed token cannot be reused');
$pdo->prepare('UPDATE users SET email_verified_at=NOW() WHERE id=?')->execute([$userId]);
$resetToken=issue_action_token($userId,'password_reset',3600);
assert_true(consume_action_token($resetToken,'verify_email')===null,'token cannot be used for another purpose');
assert_true(reset_password_with_token($resetToken,'new-test-password-456'),'password reset updates the password and consumes the token atomically');
$storedHash=$pdo->query('SELECT password_hash FROM users WHERE id='.(int)$userId)->fetchColumn();
assert_true(password_verify('new-test-password-456',(string)$storedHash),'password reset stores a valid password hash');
assert_true(!reset_password_with_token($resetToken,'another-test-password-789'),'password reset token cannot be reused');

$before=(int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
audit_event($userId,'integration.test',['source'=>'ci']);
$after=(int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
assert_true($after===$before+1,'audit event is persisted');

$pdo->exec('DROP TABLE audit_logs');
audit_event(null,'integration.audit_unavailable');
assert_true(true,'audit failure does not throw');

echo "All MariaDB integration tests passed.".PHP_EOL;
