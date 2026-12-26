<?php
require __DIR__ . '/_layout.php';
require_admin();
$key = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$type = content_types()[$key] ?? redirect('index.php');
$fields = $type['fields'];
$required = ['title', 'start_date', 'post_date', 'number'];
$id = (int) ($_GET['id'] ?? 0);
$item = $id ? row("SELECT * FROM $key WHERE id = ?", [$id]) : ['published' => 1, 'sort' => 50, 'post_date' => date('Y-m-d')];
if (!$item) {
    flash('That ' . $type['one'] . ' no longer exists.');
    redirect("list.php?type=$key");
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete']) && $id) {
        query("DELETE FROM $key WHERE id = ?", [$id]);
        flash('Deleted "' . $item['title'] . '".');
        redirect("list.php?type=$key");
    }
    [$data, $errors] = read_fields($fields, $required);
    if (!empty($data['end_date']) && $data['end_date'] < $data['start_date']) {
        $errors[] = 'Last day cannot be before the date.';
    }
    if (($data['registration'] ?? '') === 'link' && $data['register_link'] === '') {
        $errors[] = 'Add the registration link, or choose the form on this website.';
    }
    if (!$errors) {
        if (isset($fields['slug'])) {
            $data['slug'] = unique_slug($key, $data['slug'] ?: slugify($data['title']), $id);
        }
        if ($id) {
            update_row($key, $id, $data);
        } else {
            $id = insert_row(db(), $key, $data);
        }
        flash($data['published'] ? 'Saved. The website is up to date.' : 'Saved as a draft.');
        redirect("edit.php?type=$key&id=$id");
    }
    $item = $data + $item; // keep what was typed
}

// Text and media fill the main column; the rest sits beside it.
$main = array_filter($fields, fn($f, $n) => in_array($f[1], ['textarea', 'rich', 'images'], true) || $n === 'title', ARRAY_FILTER_USE_BOTH);
$aside = array_diff_key($fields, $main);
admin_top(($id ? 'Edit ' : 'Add ') . $type['one'], $key);
?>
<p class="crumb"><a href="list.php?type=<?= $key ?>"><?= $type['many'] ?></a></p>
<div class="bar">
    <h1><?= $id ? 'Edit ' : 'Add ' ?><?= $type['one'] ?></h1>
    <?php if ($id && isset($type['view'])): ?><a class="button" target="_blank" href="../<?= $type['view'] ?>?slug=<?= rawurlencode((string) row("SELECT slug FROM $key WHERE id = ?", [$id])['slug']) ?>">View on website</a><?php endif ?>
</div>
<?php show_errors($errors) ?>
<?php if ($key === 'events' && $id && $n = (int) query('SELECT COUNT(*) FROM messages WHERE event_id = ?', [$id])->fetchColumn()): ?>
<p><a href="messages.php?event=<?= $id ?>"><?= $n ?> registered: see the list</a></p>
<?php endif ?>
<form method="post" class="editor" data-guard>
    <?= csrf_field() ?>
    <div class="editor-main"><?php foreach ($main as $n => $f) render_field($n, $f, $item[$n] ?? '', in_array($n, $required, true)) ?></div>
    <div class="editor-side"><?php foreach ($aside as $n => $f) render_field($n, $f, $item[$n] ?? '', in_array($n, $required, true)) ?></div>
    <div class="save">
        <button class="primary">Save</button>
        <?php if ($id): ?><button name="delete" value="1" class="danger" formnovalidate data-confirm="Delete this <?= $type['one'] ?>? This cannot be undone.">Delete</button><?php endif ?>
    </div>
</form>
<?php if (isset($fields['body'])): ?><script src="vendor/tinymce/tinymce.min.js"></script><?php endif;
admin_bottom();
