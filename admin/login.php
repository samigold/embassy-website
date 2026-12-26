<?php
require __DIR__ . '/_layout.php';

if (current_admin()) {
    redirect('index.php');
}
if (!row('SELECT id FROM admins LIMIT 1')) {
    redirect('setup.php');
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (too_many_attempts()) {
        $error = 'Too many wrong passwords. Please wait 15 minutes and try again.';
    } else {
        $admin = row('SELECT * FROM admins WHERE username = ?', [$username]);
        // Always do the hash check, so timing does not reveal which usernames exist.
        $ok = password_verify($password, $admin['password_hash'] ?? '$2y$12$abcdefghijklmnopqrstuuA1xgnU7TNzJ4eEOhWrGUsJpJgUCmdS6');
        if ($admin && $ok) {
            query('DELETE FROM login_failures WHERE ip = ?', [$_SERVER['REMOTE_ADDR']]);
            sign_in($admin);
            redirect('index.php');
        }
        record_failure();
        $error = 'Wrong username or password.';
    }
}
$token = csrf_field(); // starts the session before any output
door('Sign in', $error, function () use ($token) { ?>
    <form method="post">
        <?= $token ?>
        <div class="field"><label for="u">Username</label><input id="u" name="username" autocomplete="username" required autofocus value="<?= e(is_string($_POST['username'] ?? null) ? $_POST['username'] : '') ?>"></div>
        <div class="field"><label for="p">Password</label><input id="p" name="password" type="password" autocomplete="current-password" required></div>
        <button class="primary">Sign in</button>
    </form>
<?php });
