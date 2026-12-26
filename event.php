<?php
require __DIR__ . '/includes/bootstrap.php';

$ev = with_occurrence(item_or_404('events'), date('Y-m-d'));
$page_title = $ev['title'];
$page_description = $ev['summary'];
$current = 'events';
require __DIR__ . '/includes/header.php';
page_header('Events');
$meta = ['Age' => $ev['age'], 'Cost' => $ev['cost'], 'Date' => event_date_text($ev), 'Time' => event_time_text($ev), 'Place' => $ev['location']];
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <?php if ($ev['image']): ?><div class="media-wrap event-thumb"><img src="<?= e($ev['image']) ?>" alt=""></div><?php endif ?>
                <div class="event-content">
                    <div class="event-title"><h2 class="display-1"><?= e($ev['title']) ?></h2></div>
                    <div class="rich-text"><?= $ev['body'] ?: '<p>' . lines($ev['summary']) . '</p>' ?></div>
                    <ul class="event-meta">
                        <?php foreach (array_filter($meta) as $label => $value): ?><li><strong><?= $label ?></strong><?= e($value) ?></li><?php endforeach ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
