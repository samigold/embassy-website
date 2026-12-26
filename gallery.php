<?php
require __DIR__ . '/includes/bootstrap.php';

$albums = rows("SELECT * FROM albums WHERE published = 1 AND photos <> '' ORDER BY album_date DESC, id DESC");
$open = null;
foreach ($albums as $a) {
    if ((int) ($_GET['album'] ?? 0) === $a['id']) {
        $open = $a;
    }
}
if (isset($_GET['album']) && !$open) {
    not_found();
}
$page_title = $open ? $open['title'] : 'Gallery';
$current = 'gallery';
require __DIR__ . '/includes/header.php';
page_header($page_title);
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <?php if ($open): $photos = photo_list($open['photos']) ?>
                <p><a href="gallery.php">All albums</a></p>
                <ul class="photos" data-lightbox>
                    <?php foreach ($photos as $i => $photo): ?>
                    <li><a href="<?= e($photo) ?>"><img src="<?= e($photo) ?>" alt="<?= e($open['title']) ?>, photo <?= $i + 1 ?> of <?= count($photos) ?>" loading="lazy"></a></li>
                    <?php endforeach ?>
                </ul>
                <?php elseif ($albums): ?>
                <?php album_list($albums) ?>
                <?php else: ?>
                <p class="lead">Photos are coming soon.</p>
                <?php endif ?>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
