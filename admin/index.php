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
            <li><a href="messages.php?id=<?= $m['id'] ?>"><?= e($m['name']) ?></a><?= $m['is_read'] ? '' : ' <span class="tag">New</span>' ?><small><?= e(FORM_NAMES[$m['form']] ?? $m['form']) ?> form, <?= date('M j, g:i A', $m['created_at']) ?></small></li>
            <?php endforeach ?>
        </ul>
    </section>
</div>
<?php
$any = fn(string $table) => row("SELECT id FROM $table LIMIT 1") !== null;
$todo = array_filter([
    'Introduce your pastor or church leader' => setting('leader_name') ? '' : 'settings.php#f-leader_name',
    'Add your phone number and email' => setting('phone') && setting('email') ? '' : 'settings.php#f-email',
    'Add your bank details for giving' => $any('accounts') ? '' : 'edit.php?type=accounts',
    'Create a photo album' => $any('albums') ? '' : 'edit.php?type=albums',
    'List your centres or branches' => $any('centres') ? '' : 'edit.php?type=centres',
    'Add your Telegram or WhatsApp group' => setting('group_link') ? '' : 'settings.php#f-group_link',
    'Add your social media links' => social_links() ? '' : 'settings.php#f-facebook',
]);
if ($todo): ?>
<section class="todo">
    <h2>Parts of the website still hidden</h2>
    <p class="empty">Each one appears on the website as soon as you fill it in. Skip any you do not need.</p>
    <ul class="plain"><?php foreach ($todo as $text => $url): ?><li><a href="<?= $url ?>"><?= $text ?></a></li><?php endforeach ?></ul>
</section>
<?php endif;
admin_bottom();
