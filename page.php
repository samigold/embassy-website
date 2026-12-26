<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/forms.php';

$page = item_or_404('pages');
$form = isset(public_forms()[$page['form']]) ? $page['form'] : '';
$error = null;
if ($form && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = handle_form($form);
    if (!$error) {
        redirect('page.php?slug=' . rawurlencode($page['slug']) . '&sent=1#form');
    }
}

$page_title = $page['menu_label'] ?: $page['title'];
$page_description = $page['description'];
$current = $page['slug'];
require __DIR__ . '/includes/header.php';
page_header($page['title'], $page['image']);
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <div class="rich-text"><?= $page['body'] ?></div>

                <?php if ($page['show_team'] && $team = rows('SELECT * FROM team WHERE published = 1 ORDER BY sort, id')): ?>
                <h2>Meet Our Team.</h2>
                <div class="row block-large-1-2 block-tab-full church-staff">
                    <?php foreach ($team as $member): ?>
                    <div class="column church-staff__item">
                        <div class="church-staff__header">
                            <?php if ($member['image']): ?><div class="church-staff__picture"><img src="<?= e($member['image']) ?>" alt=""></div><?php endif ?>
                            <h4 class="church-staff__name"><?= e($member['title']) ?> <span class="church-staff__position"><?= e($member['position']) ?></span></h4>
                        </div>
                        <p><?= lines($member['bio']) ?></p>
                    </div>
                    <?php endforeach ?>
                </div>
                <?php endif ?>

                <?php if ($form === 'contact'): ?>
                <div class="row">
                    <div class="column large-6 tab-full">
                        <h3>Main Office.</h3>
                        <p><?= lines(setting('address')) ?><?php if (setting('office_hours')): ?><br><?= lines(setting('office_hours')) ?><?php endif ?></p>
                    </div>
                    <?php if (setting('email') || setting('phone')): ?>
                    <div class="column large-6 tab-full">
                        <h3>Contact Info.</h3>
                        <p>
                            <?php if (setting('email')): ?><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><br><?php endif ?>
                            <?php if (setting('phone')): ?>Phone: <?= e(setting('phone')) ?><?php endif ?>
                        </p>
                    </div>
                    <?php endif ?>
                </div>
                <h2>Get In Touch.</h2>
                <?php endif ?>

                <?php if ($form) render_form($form, $error) ?>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
