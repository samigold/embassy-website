<?php
require __DIR__ . '/includes/bootstrap.php';

$groups = [];
foreach (rows('SELECT * FROM centres WHERE published = 1 ORDER BY sort, title') as $c) {
    $groups[$c['region']][] = $c;
}
$page_title = 'Our Centres';
$current = 'centres';
require __DIR__ . '/includes/header.php';
page_header('Our Centres');
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <?php if (!$groups): ?><p class="lead">Our centres will be listed here soon.</p><?php endif ?>
                <?php foreach ($groups as $region => $centres): ?>
                <?php if ($region !== ''): ?><h2><?= e($region) ?></h2><?php endif ?>
                <ul class="centres">
                    <?php foreach ($centres as $c): ?>
                    <li>
                        <?php if ($c['image']): ?><img src="<?= e($c['image']) ?>" alt="" loading="lazy"><?php endif ?>
                        <h3><?= e($c['title']) ?></h3>
                        <p>
                            <?= implode('<br>', array_filter([e($c['leader']), e($c['times']), lines($c['address'])])) ?>
                            <?php if ($c['phone']): ?><br><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['phone'])) ?>"><?= e($c['phone']) ?></a><?php endif ?>
                            <?php if ($c['link']): ?><br><a href="<?= href($c['link']) ?>">Visit their page</a><?php endif ?>
                        </p>
                    </li>
                    <?php endforeach ?>
                </ul>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
