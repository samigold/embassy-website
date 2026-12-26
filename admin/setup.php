<?php
// Creates the admin, or resets its login. Open only while data/setup-code.txt exists (see includes/auth.php).
require __DIR__ . '/_layout.php';

$code = setup_code();
if (!$code) {
    redirect('login.php');
}
$error = null;
$post = fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim($post('username'));
    if (too_many_attempts()) {
        $error = 'Too many wrong codes. Please wait 15 minutes and try again.';
    } elseif (!hash_equals($code, trim($post('code')))) {
        record_failure();
        $error = 'That setup code does not match the one in the file.';
    } elseif ($username === '') {
        $error = 'Choose a username.';
    } elseif (!($error = password_problem($post('password'), $post('repeat')))) {
        // Remove the code first: if that fails, setup would stay open to anyone who learns it.
        if (!unlink(SETUP_CODE_FILE)) {
            $error = 'The data folder is not writable. Ask your web host to allow writing to it.';
        } else {
            $hash = password_hash($post('password'), PASSWORD_DEFAULT);
            db()->beginTransaction();
            query('DELETE FROM admins'); // there is one admin
            $id = insert_row(db(), 'admins', ['username' => $username, 'password_hash' => $hash]);
            db()->commit();
            sign_in(['id' => $id, 'password_hash' => $hash]);
            flash('You are all set. This is where you manage the website.');
            redirect('index.php');
        }
    }
}
$token = csrf_field();
door('Set up the admin login', $error, function () use ($token, $post) { ?>
    <p>On your web server, open the file <code>data/setup-code.txt</code> and copy the code here. This proves the website is yours.</p>
    <form method="post">
        <?= $token ?>
        <div class="field"><label for="c">Setup code</label><input id="c" name="code" autocomplete="off" required value="<?= e($post('code')) ?>"></div>
        <div class="field"><label for="u">Username</label><input id="u" name="username" autocomplete="username" required value="<?= e($post('username')) ?>"></div>
        <div class="field"><label for="p">Password</label><input id="p" name="password" type="password" autocomplete="new-password" minlength="<?= MIN_PASSWORD ?>" required><p class="help">At least <?= MIN_PASSWORD ?> characters.</p></div>
        <div class="field"><label for="r">Repeat password</label><input id="r" name="repeat" type="password" autocomplete="new-password" required></div>
        <button class="primary">Create login</button>
    </form>
<?php });
