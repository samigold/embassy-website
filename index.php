<?php
require __DIR__ . '/includes/bootstrap.php';

$events = array_slice(load_events(true), 0, 4);
$posts = rows('SELECT * FROM posts WHERE published = 1 AND post_date <= ? ORDER BY post_date DESC, id DESC LIMIT 2', [date('Y-m-d')]);
$slides = rows("SELECT * FROM slides WHERE published = 1 AND image <> '' ORDER BY sort, id");
$services = rows('SELECT * FROM services WHERE published = 1 ORDER BY sort, id');
$podcasts = array_filter([
    ['Apple Podcasts', setting('apple_podcast')],
    ['Spotify', setting('spotify')],
    ['SoundCloud', setting('soundcloud')],
    ['YouTube', setting('youtube')],
], fn($p) => $p[1] !== '');

$current = 'home';
$page_description = setting('site_description');
require __DIR__ . '/includes/header.php';
?>
    <section class="hero">
        <img class="hero__photo" src="<?= e(setting('hero_image')) ?>" alt="" fetchpriority="high">
        <div class="hero__in">
            <h1><?= lines(setting('hero_heading')) ?></h1>
            <div class="hero__next">
                <?php if ($services): ?>
                <h2><?= e($services[0]['title']) ?></h2>
                <p><?= e($services[0]['time']) ?></p>
                <?php endif ?>
                <a href="events.php" class="btn">Upcoming events</a>
            </div>
        </div>
    </section>

    <section id="about" class="band welcome">
        <div class="welcome__text">
            <h2 class="h4"><?= e(setting('welcome_heading')) ?></h2>
            <p><?= lines(setting('welcome_text')) ?></p>
            <?php if (setting('welcome_link')): ?><a href="<?= href(setting('welcome_link')) ?>" class="btn">More about us</a><?php endif ?>
        </div>
        <ul class="welcome__times">
            <?php foreach ($services as $s): ?>
            <li><h3><?= e($s['title']) ?></h3><p><strong><?= e($s['time']) ?></strong><br><?= lines($s['location']) ?></p></li>
            <?php endforeach ?>
        </ul>
    </section>

    <?php if (setting('verse_text')): ?>
    <section class="band verse">
        <blockquote><p><?= lines(setting('verse_text')) ?></p><cite><?= e(setting('verse_ref')) ?></cite></blockquote>
    </section>
    <?php endif ?>

    <section class="band">
        <h2>Upcoming events</h2>
        <?php if ($events): ?>
        <ul class="gatherings"><?php foreach ($events as $ev) event_card($ev) ?></ul>
        <?php else: ?>
        <p>No upcoming events right now. Please check back soon.</p>
        <?php endif ?>
    </section>

    <?php if ($posts): ?>
    <section class="band">
        <h2>Latest news</h2>
        <div class="news">
            <?php foreach ($posts as $post): $url = 'post.php?slug=' . rawurlencode($post['slug']) ?>
            <article>
                <?php if ($post['image']): ?><a class="post-thumb" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($post['image']) ?>" alt="" loading="lazy"></a><?php endif ?>
                <h3><a href="<?= e($url) ?>"><?= e($post['title']) ?></a></h3>
                <p class="post-meta"><?= e(format_date($post['post_date'])) ?></p>
                <p><?= lines($post['summary']) ?></p>
            </article>
            <?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <section class="band paths">
        <?php foreach (['block1', 'block2'] as $b): if (!setting("{$b}_heading")) continue ?>
        <div>
            <h2><?= e(setting("{$b}_heading")) ?></h2>
            <p><?= lines(setting("{$b}_text")) ?></p>
            <?php if (setting("{$b}_button")): ?><a href="<?= href(setting("{$b}_link")) ?>" class="btn"><?= e(setting("{$b}_button")) ?></a><?php endif ?>
        </div>
        <?php endforeach ?>
    </section>

    <?php if ($slides): ?>
    <!-- photo slideshow -->
    <section class="photo-slides" id="photo-slides" aria-label="Photos" tabindex="0">
        <?php foreach ($slides as $s): ?>
        <figure class="photo-slides__item">
            <?php if ($s['link']): ?><a href="<?= href($s['link']) ?>"><?php endif ?>
            <img src="<?= e($s['image']) ?>" alt="" loading="lazy">
            <?php if ($s['link']): ?></a><?php endif ?>
            <figcaption><?= e($s['title']) ?></figcaption>
        </figure>
        <?php endforeach ?>
    </section>
    <?php if (count($slides) > 1): ?>
    <div class="photo-slides__nav">
        <button type="button" data-step="-1" aria-label="Previous photo"><img src="images/icons/icon-arrow-left.svg" alt="" width="20" height="20"></button>
        <button type="button" data-step="1" aria-label="Next photo"><img src="images/icons/icon-arrow-right.svg" alt="" width="20" height="20"></button>
    </div>
    <script>
    document.querySelectorAll('[data-step]').forEach(function (b) {
        b.addEventListener('click', function () {
            var box = document.getElementById('photo-slides'), n = box.children.length, w = box.clientWidth;
            var next = (Math.round(box.scrollLeft / w) + Number(b.dataset.step) + n) % n;
            box.scrollTo({ left: next * w, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        });
    });
    </script>
    <?php endif ?>
    <?php endif ?>

    <section class="band words">
        <?php if (setting('messages_image')): ?><img class="words__photo" src="<?= e(setting('messages_image')) ?>" alt="" loading="lazy"><?php endif ?>
        <div>
            <h2><?= e(setting('messages_heading')) ?></h2>
            <p><?= lines(setting('messages_text')) ?></p>
            <div class="words__links">
                <?php if (setting('videos_link')): ?><a href="<?= href(setting('videos_link')) ?>" class="btn">Watch our videos</a><?php endif ?>
                <?php if (setting('audio_link')): ?><a href="<?= href(setting('audio_link')) ?>" class="btn">Listen to messages</a><?php endif ?>
            </div>
            <?php if ($podcasts): ?>
            <ul class="words__podcasts">
                <?php foreach ($podcasts as [$label, $url]): ?><li><a href="<?= href($url) ?>"><?= $label ?></a></li><?php endforeach ?>
            </ul>
            <?php endif ?>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
