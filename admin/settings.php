<?php
require __DIR__ . '/_layout.php';
require_admin();
$groups = setting_groups();
$fields = array_merge(...array_values($groups));
$values = [];
foreach ($fields as $n => $_) {
    $values[$n] = setting($n);
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = read_fields($fields, ['site_name']);
    if (!$errors) {
        db()->beginTransaction();
        foreach ($values as $n => $v) {
            query('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value', [$n, $v]);
        }
        db()->commit();
        flash('Saved. The website is up to date.');
        redirect('settings.php');
    }
}
admin_top('Settings', 'settings');
?>
<h1>Settings</h1>
<?php show_errors($errors) ?>
<form method="post" class="settings" data-guard>
    <?= csrf_field() ?>
    <?php foreach ($groups as $heading => $group): ?>
    <fieldset><legend><?= $heading ?></legend><?php foreach ($group as $n => $f) render_field($n, $f, $values[$n], $n === 'site_name') ?></fieldset>
    <?php endforeach ?>
    <div class="save"><button class="primary">Save settings</button></div>
</form>
<?php admin_bottom();
