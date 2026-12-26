<?php
declare(strict_types=1);

const SESSION_NAME = 'embassy_admin';
const SETUP_CODE_FILE = DATA_DIR . '/setup-code.txt';
const MIN_PASSWORD = 10;

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name(SESSION_NAME);
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
        'use_strict_mode' => true,
    ]);
}

/** The signed-in admin, or null. Visitors without the cookie never get a session. */
function current_admin(): ?array
{
    if (!isset($_COOKIE[SESSION_NAME])) {
        return null;
    }
    start_session();
    $admin = row('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin_id'] ?? 0]);
    // Tied to the password hash, so changing the password signs out every other device.
    return $admin && hash_equals(sha1($admin['password_hash']), $_SESSION['key'] ?? '') ? $admin : null;
}

function sign_in(array $admin): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION = ['admin_id' => $admin['id'], 'key' => sha1($admin['password_hash']), 'csrf' => bin2hex(random_bytes(32))];
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        redirect('login.php');
    }
    header('Cache-Control: no-store');
    header('X-Frame-Options: SAMEORIGIN');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
    }
    return $admin;
}

function csrf_token(): string
{
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    $given = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($given) || !hash_equals(csrf_token(), $given)) {
        http_response_code(403);
        exit('This form has expired, or the upload was larger than the server allows. Go back, reload the page and try again.');
    }
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

/** Five wrong passwords lock that address out for 15 minutes. */
function too_many_attempts(): bool
{
    query('DELETE FROM login_failures WHERE failed_at < ?', [time() - 900]);
    return (int) query('SELECT COUNT(*) FROM login_failures WHERE ip = ?', [$_SERVER['REMOTE_ADDR']])->fetchColumn() >= 5;
}

function record_failure(): void
{
    query('INSERT INTO login_failures VALUES (?, ?)', [$_SERVER['REMOTE_ADDR'], time()]);
}

function password_problem(string $new, string $repeat): ?string
{
    if (strlen($new) < MIN_PASSWORD) {
        return 'Use a password of at least ' . MIN_PASSWORD . ' characters.';
    }
    if (strlen($new) > 72) {
        return 'Use a password of at most 72 characters.';
    }
    return $new === $repeat ? null : 'The two passwords do not match.';
}

/**
 * The setup screen is open only while data/setup-code.txt exists. It is made
 * automatically until the first admin is created; putting the file back by hand
 * is how a forgotten password is reset. Only someone with file access can do so.
 */
function setup_code(): ?string
{
    if (!is_file(SETUP_CODE_FILE) && !row('SELECT id FROM admins LIMIT 1')) {
        file_put_contents(SETUP_CODE_FILE, bin2hex(random_bytes(8)) . "\n");
        chmod(SETUP_CODE_FILE, 0660);
    }
    $code = is_file(SETUP_CODE_FILE) ? trim((string) file_get_contents(SETUP_CODE_FILE)) : '';
    return strlen($code) >= 8 ? $code : null;
}
