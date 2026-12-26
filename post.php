<?php
require __DIR__ . '/includes/bootstrap.php';

$post = item_or_404('posts');
if ($post['post_date'] > date('Y-m-d') && !current_admin()) {
    not_found();
}
$page_title = $post['title'];
$page_description = $post['summary'];
$current = 'news';
require __DIR__ . '/includes/header.php';
page_header($post['title']);
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <?php if ($post['image']): ?><div class="media-wrap event-thumb"><img src="<?= e($post['image']) ?>" alt=""></div><?php endif ?>
                <p class="post-meta"><?= e(format_date($post['post_date'])) ?><?= $post['author'] ? ' · ' . e($post['author']) : '' ?></p>
                <div class="rich-text"><?= $post['body'] ?></div>
                <p><a href="posts.php">All news</a></p>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
