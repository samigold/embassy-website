<?php
require __DIR__ . '/includes/bootstrap.php';

$today = date('Y-m-d');
$per_page = 10;
$total = (int) query('SELECT COUNT(*) FROM posts WHERE published = 1 AND post_date <= ?', [$today])->fetchColumn();
$pages = max(1, (int) ceil($total / $per_page));
$page = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$posts = rows('SELECT * FROM posts WHERE published = 1 AND post_date <= ? ORDER BY post_date DESC, id DESC LIMIT ' . $per_page . ' OFFSET ' . ($page - 1) * $per_page, [$today]);

$page_title = 'News';
$current = 'news';
require __DIR__ . '/includes/header.php';
page_header('News');
?>
    <section class="page-content">
        <div class="row wide block-large-1-2 block-900-full events-list">
            <?php foreach ($posts as $post): $url = 'post.php?slug=' . rawurlencode($post['slug']) ?>
            <div class="column events-list__item">
                <?php if ($post['image']): ?><a class="post-thumb" href="<?= e($url) ?>"><img src="<?= e($post['image']) ?>" alt=""></a><?php endif ?>
                <h3 class="display-1 events-list__item-title"><a href="<?= e($url) ?>"><?= e($post['title']) ?></a></h3>
                <p class="post-meta"><?= e(format_date($post['post_date'])) ?></p>
                <p><?= lines($post['summary']) ?></p>
            </div>
            <?php endforeach ?>
        </div>
        <?php if (!$posts): ?><div class="row"><div class="column"><p class="lead">No news yet. Please check back soon.</p></div></div><?php endif ?>
        <?php pagination($page, $pages, 'posts.php?p=') ?>
    </section>
<?php require __DIR__ . '/includes/footer.php';
