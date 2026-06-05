<?php

declare(strict_types=1);

const SESSION_TIMEOUT_SECONDS = 1800;
const REMEMBER_ME_DAYS = 7;
const REMEMBER_COOKIE_NAME = 'btl_admin_remember';
const AUTH_EXPIRED_QUERY_KEY = 'expired';
const AUTH_EXPIRED_QUERY_SIGNAL = 'expired=1';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Load the database helper only when a helper needs PDO. This keeps existing
 * nested-page include behavior intact while allowing auth.php to be required
 * before config/database.php on pages that only need session checks.
 */
function auth_require_database(): void
{
    if (!function_exists('get_pdo')) {
        require_once __DIR__ . '/../config/database.php';
    }
}

function remember_cookie_is_secure(): bool
{
    return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';
}

/**
 * @return array{expires:int,path:string,secure:bool,httponly:bool,samesite:string}
 */
function remember_cookie_options(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => remember_cookie_is_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function set_remember_cookie(string $rawToken, int $expiresAt): void
{
    setcookie(REMEMBER_COOKIE_NAME, $rawToken, remember_cookie_options($expiresAt));
    $_COOKIE[REMEMBER_COOKIE_NAME] = $rawToken;
}

function clear_remember_cookie(): void
{
    setcookie(REMEMBER_COOKIE_NAME, '', remember_cookie_options(time() - 3600));
    unset($_COOKIE[REMEMBER_COOKIE_NAME]);
}

function remember_token_hash(string $rawToken): string
{
    return hash('sha256', $rawToken);
}

function cleanup_expired_remember_tokens(PDO $pdo): void
{
    $statement = $pdo->prepare('DELETE FROM admin_remember_tokens WHERE expires_at <= NOW()');
    $statement->execute();
}

/**
 * Create a revocable remember-me token for an authenticated admin.
 * The raw token is returned only so callers can set the HttpOnly cookie; only
 * hash('sha256', $rawToken) is stored server-side.
 */
function create_remember_token(PDO $pdo, int $adminId): string
{
    cleanup_expired_remember_tokens($pdo);

    $rawToken = bin2hex(random_bytes(32));
    $expiresAt = time() + (REMEMBER_ME_DAYS * 24 * 60 * 60);

    $statement = $pdo->prepare(
        'INSERT INTO admin_remember_tokens (admin_id, token_hash, expires_at) VALUES (:admin_id, :token_hash, FROM_UNIXTIME(:expires_at))'
    );
    $statement->execute([
        'admin_id' => $adminId,
        'token_hash' => remember_token_hash($rawToken),
        'expires_at' => $expiresAt,
    ]);

    set_remember_cookie($rawToken, $expiresAt);

    return $rawToken;
}

function create_remember(PDO $pdo, int $adminId): string
{
    return create_remember_token($pdo, $adminId);
}

function delete_remember_token_hash(PDO $pdo, string $tokenHash): int
{
    $statement = $pdo->prepare('DELETE FROM admin_remember_tokens WHERE token_hash = :token_hash');
    $statement->execute(['token_hash' => $tokenHash]);

    return $statement->rowCount();
}

function clear_remember(?PDO $pdo = null): void
{
    $rawToken = $_COOKIE[REMEMBER_COOKIE_NAME] ?? '';

    if (is_string($rawToken) && preg_match('/^[a-f0-9]{64}$/', $rawToken) === 1) {
        try {
            $pdo ??= (function (): PDO {
                auth_require_database();
                return get_pdo();
            })();
            delete_remember_token_hash($pdo, remember_token_hash($rawToken));
        } catch (Throwable $exception) {
            // Fail closed without exposing connection details to browser users.
        }
    }

    clear_remember_cookie();
}

/**
 * @param array<string,mixed> $admin
 */
function establish_admin_session(array $admin, bool $fromRememberToken = false): void
{
    $adminId = $admin['id'] ?? null;
    $username = $admin['username'] ?? null;
    $displayName = $admin['ho_ten'] ?? null;

    if (!is_numeric($adminId) || !is_string($username) || trim($username) === '' || !is_string($displayName) || trim($displayName) === '') {
        clear_active_admin_session();
        return;
    }

    $now = time();
    $_SESSION['admin'] = [
        'id' => (int) $adminId,
        'username' => $username,
        'ho_ten' => $displayName,
    ];
    $_SESSION['admin_session_metadata'] = [
        'last_activity_at' => $now,
        'expires_at' => $now + SESSION_TIMEOUT_SECONDS,
        'timeout_seconds' => SESSION_TIMEOUT_SECONDS,
        'remembered' => $fromRememberToken,
        'previous_login_at' => isset($admin['previous_login_at']) && $admin['previous_login_at'] !== null ? (string) $admin['previous_login_at'] : null,
        'last_login_at' => isset($admin['last_login_at']) && $admin['last_login_at'] !== null ? (string) $admin['last_login_at'] : null,
    ];
    unset($_SESSION['auth_expired_at'], $_SESSION['remember_restore_blocked']);
}

function clear_active_admin_session(): void
{
    unset($_SESSION['admin'], $_SESSION['admin_session_metadata']);
}

function clear_admin_session(): void
{
    clear_active_admin_session();
    unset($_SESSION['csrf_token'], $_SESSION['auth_expired_at'], $_SESSION['remember_restore_blocked']);
}

/**
 * @return array{last_activity_at:int|null,expires_at:int|null,timeout_seconds:int,timeout_remaining_seconds:int,remembered:bool,previous_login_at:?string,last_login_at:?string}
 */
function admin_session_metadata(): array
{
    $metadata = $_SESSION['admin_session_metadata'] ?? [];
    if (!is_array($metadata)) {
        $metadata = [];
    }

    $lastActivityAt = isset($metadata['last_activity_at']) && is_numeric($metadata['last_activity_at']) ? (int) $metadata['last_activity_at'] : null;
    $expiresAt = isset($metadata['expires_at']) && is_numeric($metadata['expires_at']) ? (int) $metadata['expires_at'] : null;

    return [
        'last_activity_at' => $lastActivityAt,
        'expires_at' => $expiresAt,
        'timeout_seconds' => SESSION_TIMEOUT_SECONDS,
        'timeout_remaining_seconds' => $expiresAt === null ? 0 : max(0, $expiresAt - time()),
        'remembered' => isset($metadata['remembered']) ? (bool) $metadata['remembered'] : false,
        'previous_login_at' => isset($metadata['previous_login_at']) && $metadata['previous_login_at'] !== null ? (string) $metadata['previous_login_at'] : null,
        'last_login_at' => isset($metadata['last_login_at']) && $metadata['last_login_at'] !== null ? (string) $metadata['last_login_at'] : null,
    ];
}

function touch_admin_session_activity(): void
{
    if (!isset($_SESSION['admin_session_metadata']) || !is_array($_SESSION['admin_session_metadata'])) {
        $_SESSION['admin_session_metadata'] = [];
    }

    $now = time();
    $_SESSION['admin_session_metadata']['last_activity_at'] = $now;
    $_SESSION['admin_session_metadata']['expires_at'] = $now + SESSION_TIMEOUT_SECONDS;
    $_SESSION['admin_session_metadata']['timeout_seconds'] = SESSION_TIMEOUT_SECONDS;
}

function active_session_is_expired(): bool
{
    $metadata = admin_session_metadata();
    $lastActivityAt = $metadata['last_activity_at'];

    return $lastActivityAt !== null && (time() - $lastActivityAt) >= SESSION_TIMEOUT_SECONDS;
}

/**
 * @return array{id:int, username:string, ho_ten:string}|null
 */
function validated_session_admin(): ?array
{
    if (!isset($_SESSION['admin']) || !is_array($_SESSION['admin'])) {
        return null;
    }

    $admin = $_SESSION['admin'];

    if (
        !isset($admin['id'], $admin['username'], $admin['ho_ten']) ||
        !is_numeric($admin['id']) ||
        !is_string($admin['username']) ||
        trim($admin['username']) === '' ||
        !is_string($admin['ho_ten']) ||
        trim($admin['ho_ten']) === ''
    ) {
        clear_active_admin_session();
        return null;
    }

    return [
        'id' => (int) $admin['id'],
        'username' => $admin['username'],
        'ho_ten' => $admin['ho_ten'],
    ];
}

function restore_admin_from_remember_token(): ?array
{
    $rawToken = $_COOKIE[REMEMBER_COOKIE_NAME] ?? null;

    if (!is_string($rawToken) || preg_match('/^[a-f0-9]{64}$/', $rawToken) !== 1) {
        if ($rawToken !== null) {
            clear_remember_cookie();
        }
        return null;
    }

    try {
        auth_require_database();
        $pdo = get_pdo();
        cleanup_expired_remember_tokens($pdo);

        $tokenHash = remember_token_hash($rawToken);
        $statement = $pdo->prepare(
            'SELECT art.id AS token_id, art.admin_id, art.expires_at, a.id, a.username, a.ho_ten, a.previous_login_at, a.last_login_at
             FROM admin_remember_tokens art
             INNER JOIN admins a ON a.id = art.admin_id
             WHERE art.token_hash = :token_hash
             LIMIT 1'
        );
        $statement->execute(['token_hash' => $tokenHash]);
        $row = $statement->fetch();

        if (!is_array($row) || !isset($row['admin_id'], $row['expires_at'], $row['id'], $row['username'], $row['ho_ten'])) {
            clear_remember($pdo);
            return null;
        }

        $expiresAt = strtotime((string) $row['expires_at']);
        if ($expiresAt === false || $expiresAt <= time()) {
            delete_remember_token_hash($pdo, $tokenHash);
            clear_remember_cookie();
            return null;
        }

        $admin = [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'ho_ten' => (string) $row['ho_ten'],
            'previous_login_at' => $row['previous_login_at'] ?? null,
            'last_login_at' => $row['last_login_at'] ?? null,
        ];

        $pdo->beginTransaction();
        try {
            session_regenerate_id(true);
            establish_admin_session($admin, true);

            if (validated_session_admin() === null) {
                throw new RuntimeException('Remembered admin session could not be established.');
            }

            if (delete_remember_token_hash($pdo, $tokenHash) !== 1) {
                throw new RuntimeException('Remember token was already consumed.');
            }
            create_remember_token($pdo, (int) $row['admin_id']);

            $pdo->commit();

            return validated_session_admin();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            clear_remember_cookie();
            clear_active_admin_session();
            return null;
        }
    } catch (Throwable $exception) {
        clear_remember_cookie();
        clear_active_admin_session();
        return null;
    }
}

/**
 * Return the current admin session only when the expected keys are present.
 * Partial or malformed session data is treated as unauthenticated.
 *
 * @return array{id:int, username:string, ho_ten:string}|null
 */
function current_admin(): ?array
{
    $admin = validated_session_admin();

    if ($admin !== null) {
        if (active_session_is_expired()) {
            clear_active_admin_session();
            $_SESSION['auth_expired_at'] = time();
            $_SESSION['remember_restore_blocked'] = true;
            return null;
        }

        touch_admin_session_activity();
        return $admin;
    }

    if (!empty($_SESSION['remember_restore_blocked'])) {
        return null;
    }

    return restore_admin_from_remember_token();
}

function is_logged_in(): bool
{
    return current_admin() !== null;
}

function append_expired_query(string $loginPath): string
{
    $separator = strpos($loginPath, '?') !== false ? '&' : '?';
    return $loginPath . $separator . AUTH_EXPIRED_QUERY_SIGNAL;
}

/**
 * Guard protected pages and support both root pages and nested pages by allowing
 * callers to pass the correct relative login path, e.g. '../login.php'.
 */
function require_login(string $loginPath = '../login.php'): void
{
    if (is_logged_in()) {
        return;
    }

    if (isset($_SESSION['auth_expired_at'])) {
        header('Location: ' . append_expired_query($loginPath));
        exit;
    }

    header('Location: ' . $loginPath);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token): bool
{
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * @param array<string,mixed> $payload
 */
function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_auth_expired_response(): void
{
    json_response([
        'ok' => false,
        'authExpired' => true,
        'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
        'loginUrl' => '../login.php?' . AUTH_EXPIRED_QUERY_SIGNAL,
    ], 401);
}

function require_json_login(): void
{
    if (is_logged_in()) {
        return;
    }

    json_auth_expired_response();
}
