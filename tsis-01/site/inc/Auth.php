<?php
/**
 * Auth: owner login with password_verify against the hash in config.php,
 * limit of 5 wrong passwords per IP per 15 minutes (table login_attempts), session handling (NFR-05).
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class Auth
{
    public const OK = 'ok';
    public const WRONG = 'wrong';
    public const BLOCKED = 'blocked';
    public const NOT_CONFIGURED = 'not_configured';

    public function __construct(private PDO $db, private string $passwordHash)
    {
    }

    public static function fromConfig(): self
    {
        return new self(db(), (string) config('admin_password_hash', ''));
    }

    public function check(): bool
    {
        start_session();
        return !empty($_SESSION['admin']);
    }

    /** Guard for every admin page and every admin POST (AC-06): not logged in → login page, nothing runs. */
    public function requireLogin(): void
    {
        send_no_store();
        if ($this->check()) {
            return;
        }
        redirect(url('admin/login.php', session_expired() ? ['expired' => '1'] : []));
    }

    /**
     * @return array{status: string, minutes: int}
     */
    public function attempt(string $password, string $ip): array
    {
        $this->purgeOld();
        $now = time();
        $wait = $this->secondsBlocked($ip, $now);
        if ($wait > 0) {
            // AC-07: blocked even with the right password.
            return ['status' => self::BLOCKED, 'minutes' => (int) ceil($wait / 60)];
        }
        if ($this->passwordHash === '') {
            return ['status' => self::NOT_CONFIGURED, 'minutes' => 0];
        }
        // Review finding 1: save this try BEFORE the slow password check, then count.
        // Parallel requests cannot all pass the check before any failure is saved.
        $attemptId = $this->recordFailure($ip);
        if ($this->countRecent($ip, $now) > LOGIN_MAX_FAILURES) {
            $this->deleteAttempt($attemptId);
            $wait = max(1, $this->secondsBlocked($ip, $now));
            return ['status' => self::BLOCKED, 'minutes' => (int) ceil($wait / 60)];
        }
        if (password_verify($password, $this->passwordHash)) {
            $this->clearFailures($ip);
            start_session();
            session_regenerate_id(true);               // new session id at login
            $_SESSION = ['admin' => true, 'last_activity' => $now];
            Csrf::rotate();
            return ['status' => self::OK, 'minutes' => 0];
        }

        $wait = $this->secondsBlocked($ip, $now);
        if ($wait > 0) {
            return ['status' => self::BLOCKED, 'minutes' => (int) ceil($wait / 60)];
        }
        return ['status' => self::WRONG, 'minutes' => 0];
    }

    public function logout(): void
    {
        start_session();
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
    }

    /**
     * Seconds left in the block: 5 failures within 15 minutes block the IP
     * until 15 minutes after the newest of those 5 (review finding 2).
     */
    private function secondsBlocked(string $ip, int $now): int
    {
        $stmt = $this->db->prepare(
            'SELECT attempted_at FROM login_attempts WHERE ip = :ip AND attempted_at > :since '
            . 'ORDER BY attempted_at DESC LIMIT ' . LOGIN_MAX_FAILURES
        );
        $stmt->execute([':ip' => $ip, ':since' => gmdate('Y-m-d H:i:s', $now - LOGIN_BLOCK_SECONDS)]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($rows) < LOGIN_MAX_FAILURES) {
            return 0;
        }
        $newest = strtotime(reset($rows) . ' UTC');
        return $newest === false ? LOGIN_BLOCK_SECONDS : max(0, $newest + LOGIN_BLOCK_SECONDS - $now);
    }

    private function recordFailure(string $ip): int
    {
        $stmt = $this->db->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (:ip, :at)');
        $stmt->execute([':ip' => $ip, ':at' => utc_now()]);
        return (int) $this->db->lastInsertId();
    }

    private function countRecent(string $ip, int $now): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND attempted_at > :since');
        $stmt->execute([':ip' => $ip, ':since' => gmdate('Y-m-d H:i:s', $now - LOGIN_BLOCK_SECONDS)]);
        return (int) $stmt->fetchColumn();
    }

    private function deleteAttempt(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM login_attempts WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /** Privacy page: failed attempts are kept for about one day. Called on login and on the dashboard. */
    public function purgeOld(): void
    {
        $purge = $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at < :before');
        $purge->execute([':before' => utc_now(-86400)]);
    }

    private function clearFailures(string $ip): void
    {
        $stmt = $this->db->prepare('DELETE FROM login_attempts WHERE ip = :ip');
        $stmt->execute([':ip' => $ip]);
    }
}
