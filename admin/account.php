<?php
require __DIR__ . '/_layout.php';
$admin = require_admin();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    if (!password_verify($post('current'), $admin['password_hash'])) {
        $error = 'Your current password is not right.';
    } elseif (!($error = password_problem($post('password'), $post('repeat')))) {
        $admin['password_hash'] = password_hash($post('password'), PASSWORD_DEFAULT);
        update_row('admins', $admin['id'], ['password_hash' => $admin['password_hash']]);
        sign_in($admin);
        flash('Password changed. Any other signed-in device has been signed out.');
        redirect('account.php');
    }
}
admin_top('Password', 'account');
?>
<h1>Change password</h1>
<?php show_errors(array_filter([$error])) ?>
<form method="post" class="narrow">
    <?= csrf_field() ?>
    <input type="hidden" autocomplete="username" value="<?= e($admin['username']) ?>">
    <div class="field"><label for="c">Current password</label><input id="c" name="current" type="password" autocomplete="current-password" required></div>
    <div class="field"><label for="p">New password</label><input id="p" name="password" type="password" autocomplete="new-password" minlength="<?= MIN_PASSWORD ?>" required><p class="help">At least <?= MIN_PASSWORD ?> characters.</p></div>
    <div class="field"><label for="r">Repeat new password</label><input id="r" name="repeat" type="password" autocomplete="new-password" required></div>
    <button class="primary">Change password</button>
</form>
<?php admin_bottom();
