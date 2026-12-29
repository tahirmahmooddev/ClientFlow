<?php
/**
 * Shared security and request helpers.
 *
 * Include this file before rendering output so session cookie settings and
 * redirects can be applied safely.
 */
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Escape untrusted values before placing them in HTML text or attributes. */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirect using a local application path and stop the current request. */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

/** Require a signed-in customer session. */
function require_user(): void
{
    if (empty($_SESSION['id']) || empty($_SESSION['login'])) {
        redirect_to('login.php');
    }
}

/** Require an administrator session (legacy admin session keys supported). */
function require_admin(): void
{
    if (empty($_SESSION['alogin']) || empty($_SESSION['id'])) {
        redirect_to('index.php');
    }
}

/** Read a bounded string from POST data without trusting the submitted type. */
function post_string(string $key, int $maxLength = 5000): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }

    return mb_substr(trim($value), 0, $maxLength, 'UTF-8');
}

/** Create or return the session CSRF token for forms that opt into protection. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/** Validate a submitted CSRF token using a timing-safe comparison. */
function verify_csrf_token(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['_csrf_token'])
        && is_string($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * Verify a password and transparently upgrade legacy plaintext hashes.
 * The table name is allow-listed because SQL identifiers cannot be bound.
 */
function verify_and_upgrade_password(
    mysqli $db,
    string $table,
    int $id,
    string $submitted,
    string $stored
): bool {
    $allowedTables = ['user', 'admin'];
    if (!in_array($table, $allowedTables, true) || $id < 1) {
        return false;
    }

    $hashInfo = password_get_info($stored);
    $isPasswordHash = ($hashInfo['algo'] ?? null) !== null;
    $valid = $isPasswordHash
        ? password_verify($submitted, $stored)
        : hash_equals($stored, $submitted);

    if (!$valid) {
        return false;
    }

    if (!$isPasswordHash || password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        $newHash = password_hash($submitted, PASSWORD_DEFAULT);
        $statement = $db->prepare("UPDATE {$table} SET password = ? WHERE id = ?");
        $statement->bind_param('si', $newHash, $id);
        $statement->execute();
        $statement->close();
    }

    return true;
}
