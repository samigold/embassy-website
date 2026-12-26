<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/forms.php';

$ev = with_occurrence(item_or_404('events'), date('Y-m-d'));
$register = register_url($ev);
$has_form = $register !== '' && $ev['registration'] === 'form';
$error = null;
if ($has_form && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = handle_form('register', $ev);
    if (!$error) {
        redirect('event.php?slug=' . rawurlencode($ev['slug']) . '&sent=1#form');
    }
}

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
                    <?php if ($has_form): ?>
                    <h2>Register</h2>
                    <?php render_form('register', $error, 'Thank you. You are registered, and we look forward to seeing you.') ?>
                    <?php elseif ($register): ?>
                    <p><a class="btn" href="<?= href($register) ?>">Register now</a></p>
                    <?php elseif ($ev['registration']): ?>
                    <p>Registration has closed.</p>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
