<?php
require __DIR__ . '/includes/bootstrap.php';

$accounts = rows('SELECT * FROM accounts WHERE published = 1 ORDER BY sort, id');
$page_title = 'Give';
$current = 'give';
require __DIR__ . '/includes/header.php';
page_header('Give');
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <?php if (setting('giving_text')): ?><p class="lead"><?= lines(setting('giving_text')) ?></p><?php endif ?>
                <?php if (!$accounts): ?><p>Please contact us for ways to give.</p><?php endif ?>
                <?php foreach (['bank' => 'Bank transfer', 'other' => 'Other ways to give', 'crypto' => 'Give in crypto'] as $kind => $heading):
                    if ($group = array_filter($accounts, fn($a) => $a['kind'] === $kind)): ?>
                <h2><?= $heading ?></h2>
                <?php if ($kind === 'crypto'): ?><p>Send only on the network shown. Money sent on another network cannot be recovered.</p><?php endif ?>
                <?php account_list($group); endif; endforeach ?>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
