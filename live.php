<?php
require __DIR__ . '/includes/bootstrap.php';

$live = is_live();
if (isset($_GET['status'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    exit(json_encode(['live' => $live]));
}
$player = live_player_url();
$watch = $live && setting('live_video') !== '' ? 'https://www.youtube.com/watch?v=' . setting('live_video')
    : (setting('youtube_channel_id') !== '' ? 'https://www.youtube.com/channel/' . setting('youtube_channel_id') . ($live ? '/live' : '') : setting('youtube'));

$page_title = $live ? 'Live now' : 'Watch Live';
$page_description = 'Watch ' . setting('site_name') . ' services live.';
$current = 'live';
require __DIR__ . '/includes/header.php';
page_header($live ? 'We Are Live' : 'Watch Live');
?>
    <section class="page-content">
        <div class="row">
            <div class="column">
                <?php if (!$live): ?>
                <p class="lead">We are not live right now. This page switches to the live service as soon as it starts.</p>
                <?php if ($services = rows('SELECT * FROM services WHERE published = 1 ORDER BY sort, id')): ?>
                <ul class="live-times">
                    <?php foreach ($services as $s): ?><li><strong><?= e($s['title']) ?></strong><br><?= e($s['time']) ?></li><?php endforeach ?>
                </ul>
                <?php endif ?>
                <?php if ($player): ?><h2>Latest messages.</h2><?php endif ?>
                <?php endif ?>

                <?php if ($player): ?>
                <div class="live-player">
                    <iframe src="<?= e($player) ?>" title="<?= $live ? 'Live service' : 'Latest messages' ?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
                <?php endif ?>
                <?php if ($watch): ?><p><a class="btn btn--primary" href="<?= href($watch) ?>" target="_blank" rel="noopener"><?= $live ? 'Watch on YouTube' : 'Visit our YouTube channel' ?></a></p><?php endif ?>
            </div>
        </div>
    </section>
    <?php if (!$live): ?>
    <script>
    setInterval(function () {
        fetch('live.php?status=1').then(function (r) { return r.json(); }).then(function (s) { if (s.live) location.reload(); }).catch(function () {});
    }, 60000);
    </script>
    <?php endif ?>
<?php require __DIR__ . '/includes/footer.php';
