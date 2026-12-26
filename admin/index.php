<?php
require __DIR__ . '/_layout.php';
$admin = require_admin();
$next = array_slice(load_events(true), 0, 5);
$messages = rows('SELECT * FROM messages ORDER BY created_at DESC LIMIT 5');
admin_top('Dashboard');
?>
<h1>Welcome, <?= e($admin['username']) ?></h1>
<p class="quick">
    <a class="button primary" href="edit.php?type=events">Add event</a>
    <a class="button" href="live.php"><?= is_live() ? 'You are live' : 'Go live' ?></a>
    <a class="button" href="edit.php?type=posts">Write post</a>
    <a class="button" href="edit.php?type=pages">Add page</a>
</p>
<div class="columns">
    <section>
        <h2>Coming up</h2>
        <?php if (!$next): ?><p class="empty">No upcoming events.</p><?php endif ?>
        <ul class="plain">
            <?php foreach ($next as $ev): ?>
            <li><a href="edit.php?type=events&amp;id=<?= $ev['id'] ?>"><?= e($ev['title']) ?></a><small><?= e(event_date_text($ev)) ?></small></li>
            <?php endforeach ?>
        </ul>
    </section>
    <section>
        <h2>Latest messages</h2>
        <?php if (!$messages): ?><p class="empty">Nothing yet. What people send through the website forms appears here.</p><?php endif ?>
        <ul class="plain">
            <?php foreach ($messages as $m): ?>
            <li><a href="messages.php?id=<?= $m['id'] ?>"><?= e($m['name']) ?></a><?= $m['is_read'] ? '' : ' <span class="tag">New</span>' ?><small><?= e(ucfirst($m['form'])) ?> form, <?= date('M j, g:i A', $m['created_at']) ?></small></li>
            <?php endforeach ?>
        </ul>
    </section>
</div>
<?php admin_bottom();
