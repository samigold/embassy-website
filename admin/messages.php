<?php
require __DIR__ . '/_layout.php';
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$m = $id ? row('SELECT * FROM messages WHERE id = ?', [$id]) : null;
if ($id && !$m) {
    redirect('messages.php');
}
if ($m && $_SERVER['REQUEST_METHOD'] === 'POST') {
    query('DELETE FROM messages WHERE id = ?', [$id]);
    flash('Message deleted.');
    redirect('messages.php');
}
if ($m) {
    query('UPDATE messages SET is_read = 1 WHERE id = ?', [$id]);
}
admin_top('Messages', 'messages');
if ($m): ?>
<p class="crumb"><a href="messages.php">Messages</a></p>
<div class="bar"><h1><?= e($m['name']) ?></h1><a class="button primary" href="mailto:<?= e($m['email']) ?>">Reply by email</a></div>
<dl>
    <dt>Form</dt><dd><?= e(ucfirst($m['form'])) ?></dd>
    <dt>Received</dt><dd><?= date('l, F j, Y, g:i A', $m['created_at']) ?></dd>
    <dt>Email</dt><dd><?= e($m['email']) ?></dd>
    <?php foreach (json_decode($m['fields'], true) as $label => $value): ?><dt><?= e($label) ?></dt><dd><?= lines($value) ?></dd><?php endforeach ?>
</dl>
<form method="post"><?= csrf_field() ?><button class="danger" data-confirm="Delete this message? This cannot be undone.">Delete</button></form>
<?php else:
    $total = (int) query('SELECT COUNT(*) FROM messages')->fetchColumn();
    $pages = max(1, (int) ceil($total / 50));
    $page = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
    $items = rows('SELECT * FROM messages ORDER BY created_at DESC, id DESC LIMIT 50 OFFSET ' . ($page - 1) * 50);
    ?>
<h1>Messages</h1>
<?php if (!$items): ?><p class="empty">Nothing yet. What people send through the website forms appears here.</p><?php else: ?>
<table>
    <thead><tr><th scope="col">From</th><th scope="col">Form</th><th scope="col">Received</th></tr></thead>
    <tbody>
        <?php foreach ($items as $r): ?>
        <tr><td><a href="messages.php?id=<?= $r['id'] ?>"><?= e($r['name']) ?></a><?= $r['is_read'] ? '' : ' <span class="tag">New</span>' ?></td><td><?= e(ucfirst($r['form'])) ?></td><td><?= date('M j, Y, g:i A', $r['created_at']) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>
<p class="pager"><?php if ($page > 1): ?><a href="?p=<?= $page - 1 ?>">Newer</a> <?php endif ?><?php if ($page < $pages): ?><a href="?p=<?= $page + 1 ?>">Older</a><?php endif ?></p>
<?php endif; endif;
admin_bottom();
