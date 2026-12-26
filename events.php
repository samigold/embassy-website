<?php
require __DIR__ . '/includes/bootstrap.php';

$past = isset($_GET['past']);
$events = load_events(!$past);
$per_page = 10;
$pages = max(1, (int) ceil(count($events) / $per_page));
$page = min($pages, max(1, (int) ($_GET['p'] ?? 1)));

$page_title = $past ? 'Past Events' : 'Upcoming Events';
$current = 'events';
require __DIR__ . '/includes/header.php';
page_header($page_title);
?>
    <section class="page-content">
        <?php if ($events): ?>
        <div class="row"><div class="column"><ul class="gatherings">
            <?php foreach (array_slice($events, ($page - 1) * $per_page, $per_page) as $ev) event_card($ev) ?>
        </ul></div></div>
        <?php endif ?>
        <?php if (!$events): ?><div class="row"><div class="column"><p class="lead"><?= $past ? 'No past events.' : 'No upcoming events right now. Please check back soon.' ?></p></div></div><?php endif ?>
        <?php pagination($page, $pages, 'events.php?' . ($past ? 'past=1&' : '') . 'p=') ?>
        <?php if ($past): ?>
        <div class="row"><div class="column"><p><a href="events.php">See upcoming events</a></p></div></div>
        <?php elseif (load_events(false)): ?>
        <div class="row"><div class="column"><p><a href="events.php?past=1">See past events</a></p></div></div>
        <?php endif ?>
    </section>
<?php require __DIR__ . '/includes/footer.php';
