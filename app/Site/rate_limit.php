<?php
// A committed reservation counts even if authentication or the external judge fails.
function reserveRequest(PDO $pdo, string $key, int $maximum, int $seconds): int
{
    $key = hash('sha256', $key);
    $pdo->exec('DELETE FROM request_limits WHERE expires_at < UNIX_TIMESTAMP() ORDER BY expires_at LIMIT 32');
    $pdo->beginTransaction();
    try {
        $row = $pdo->prepare("INSERT INTO request_limits (bucket_key,hits,expires_at)
            VALUES (?, '[]', UNIX_TIMESTAMP() + ?) ON DUPLICATE KEY UPDATE bucket_key = VALUES(bucket_key)");
        $row->execute([$key, $seconds]);
        $read = $pdo->prepare('SELECT hits, UNIX_TIMESTAMP() AS db_time FROM request_limits WHERE bucket_key = ? FOR UPDATE');
        $read->execute([$key]);
        $state = $read->fetch(PDO::FETCH_ASSOC);
        $now = (int) $state['db_time'];
        $hits = array_values(array_filter(json_decode($state['hits'], true, 512, JSON_THROW_ON_ERROR),
            static fn ($time) => $time > $now - $seconds));
        if (count($hits) >= $maximum) {
            $pdo->commit();
            return max(1, $hits[0] + $seconds - $now);
        }
        $hits[] = $now;
        $save = $pdo->prepare('UPDATE request_limits SET hits = ?, expires_at = ? WHERE bucket_key = ?');
        $save->execute([json_encode($hits), $now + $seconds, $key]);
        $pdo->commit();
        return 0;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
}

function limitSignIn(PDO $pdo, string $email, string $portal): void
{
    try {
        $wait = reserveRequest($pdo, 'login-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 60, 300);
        if (!$wait) {
            $wait = reserveRequest($pdo, 'login:' . $portal . ':' . strtolower(trim($email)), 10, 300);
        }
    } catch (Throwable $error) {
        error_log('Sign-in rate limiter unavailable: ' . get_class($error));
        http_response_code(503);
        exit('Sign-in temporarily unavailable. Please try again later.');
    }
    if ($wait) {
        header('Retry-After: ' . $wait);
        http_response_code(429);
        exit("Too many sign-in attempts. Please try again in $wait seconds.");
    }
}
