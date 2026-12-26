<?php
require __DIR__ . '/_layout.php';
require_admin();
$key = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$type = content_types()[$key] ?? redirect('index.php');
$items = rows("SELECT * FROM $key ORDER BY {$type['order']}");
admin_top($type['many'], $key);
?>
<div class="bar"><h1><?= $type['many'] ?></h1><a class="button primary" href="edit.php?type=<?= $key ?>">Add <?= $type['one'] ?></a></div>
<?php if (!$items): ?>
<p class="empty">Nothing here yet.<?= $key === 'slides' ? ' The home page always starts with the main heading from Settings. Banners you add here rotate after it.' : ($key === 'albums' || $key === 'centres' || $key === 'accounts' ? ' It appears on the website and in the menu once you add one.' : '') . ($key === 'posts' ? ' News appears in the website menu once you publish a post.' : '') ?></p>
<?php else: ?>
<table>
    <thead><tr><th scope="col"><?= $type['fields']['title'][0] ?></th><th scope="col"><?= $type['column'][0] ?></th><th scope="col">Status</th></tr></thead>
    <tbody>
        <?php foreach ($items as $r): ?>
        <tr>
            <td><a href="edit.php?type=<?= $key ?>&amp;id=<?= $r['id'] ?>"><?= e($r['title']) ?></a></td>
            <td><?= e($type['column'][1]($r)) ?></td>
            <td><?= !$r['published'] ? '<span class="tag draft">Draft</span>' : ($key === 'posts' && $r['post_date'] > date('Y-m-d') ? '<span class="tag draft">Scheduled</span>' : 'Published') ?></td>
        </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?php endif;
admin_bottom();
