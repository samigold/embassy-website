<?php
require __DIR__ . '/includes/bootstrap.php';

$events = array_slice(load_events(true), 0, 4);
$posts = rows('SELECT * FROM posts WHERE published = 1 AND post_date <= ? ORDER BY post_date DESC, id DESC LIMIT 2', [date('Y-m-d')]);
$slides = rows("SELECT * FROM slides WHERE published = 1 AND image <> '' ORDER BY sort, id");
$social = social_links();
$podcasts = array_filter([
    'apple-podcast' => ['Apple Podcast', setting('apple_podcast')],
    'spotify' => ['Spotify', setting('spotify')],
    'soundcloud' => ['SoundCloud', setting('soundcloud')],
    'youtube' => ['Youtube', setting('youtube')],
], fn($p) => $p[1] !== '');

$current = 'home';
$page_description = setting('site_description');
require __DIR__ . '/includes/header.php';
?>
    <!-- hero -->
    <section class="s-hero" data-parallax="scroll" data-image-src="<?= e(setting('hero_image')) ?>" data-natural-width="3000" data-natural-height="2000" data-position-y="center">
        <div class="hero-left-bar"></div>
        <div class="row hero-content">
            <div class="column large-full hero-content__text">
                <h1><?= lines(setting('hero_heading')) ?></h1>
                <div class="hero-content__buttons">
                    <a href="events.php" class="btn btn--stroke">Upcoming Events</a>
                    <?php if (setting('welcome_link')): ?><a href="<?= href(setting('welcome_link')) ?>" class="btn btn--stroke">About Us</a><?php endif ?>
                </div>
            </div>
        </div>
        <?php if ($social): ?>
        <ul class="hero-social">
            <li class="hero-social__title">Follow Us</li>
            <?php foreach ($social as [$label, $url]): ?><li><a href="<?= href($url) ?>"><?= $label ?></a></li><?php endforeach ?>
        </ul>
        <?php endif ?>
        <div class="hero-scroll"><a href="#about" class="scroll-link smoothscroll">Scroll For More</a></div>
    </section>

    <!-- about -->
    <section id="about" class="s-about">
        <div class="row row-y-center about-content">
            <div class="column large-half medium-full">
                <h3 class="subhead"><?= e(setting('welcome_heading')) ?></h3>
                <p class="lead"><?= lines(setting('welcome_text')) ?></p>
                <?php if (setting('welcome_link')): ?><a href="<?= href(setting('welcome_link')) ?>" class="btn btn--primary btn--about">More About Us</a><?php endif ?>
            </div>
            <div class="column large-half medium-full">
                <ul class="about-sched">
                    <?php foreach (rows('SELECT * FROM services WHERE published = 1 ORDER BY sort, id') as $s): ?>
                    <li><h4><?= e($s['title']) ?></h4><p><?= e($s['time']) ?><br><?= lines($s['location']) ?></p></li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
    </section>

    <!-- connect -->
    <section class="s-connect">
        <div class="row connect-content">
            <?php foreach (['block1', 'block2'] as $b): if (!setting("{$b}_heading")) continue ?>
            <div class="column large-half tab-full">
                <h3 class="display-1"><?= e(setting("{$b}_heading")) ?></h3>
                <p><?= lines(setting("{$b}_text")) ?></p>
                <?php if (setting("{$b}_button")): ?><a href="<?= href(setting("{$b}_link")) ?>" class="btn btn--primary h-full-width"><?= e(setting("{$b}_button")) ?></a><?php endif ?>
            </div>
            <?php endforeach ?>
        </div>
    </section>

    <!-- events -->
    <section class="s-events">
        <div class="row events-header"><div class="column"><h2 class="subhead">Upcoming Events.</h2></div></div>
        <?php if (!$events): ?><div class="row"><div class="column"><p>No upcoming events right now. Please check back soon.</p></div></div><?php endif ?>
        <div class="row block-large-1-2 block-900-full events-list">
            <?php foreach ($events as $ev) event_card($ev) ?>
            <?php if (count($events) === 1 && $events[0]['image']): ?>
            <div class="column events-list__item"><div class="event-image"><img src="<?= e($events[0]['image']) ?>" alt=""></div></div>
            <?php endif ?>
        </div>
        <?php if ($posts): ?>
        <div class="row events-header"><div class="column"><h2 class="subhead">Latest News.</h2></div></div>
        <div class="row block-large-1-2 block-900-full events-list">
            <?php foreach ($posts as $post): ?>
            <div class="column events-list__item">
                <h3 class="display-1 events-list__item-title"><a href="post.php?slug=<?= rawurlencode($post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                <p class="post-meta"><?= e(format_date($post['post_date'])) ?></p>
                <p><?= lines($post['summary']) ?></p>
            </div>
            <?php endforeach ?>
        </div>
        <?php endif ?>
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

    <!-- messages -->
    <section class="s-series">
        <div class="series-img" style="background-image: url('<?= e(str_replace(["'", '(', ')', '\\'], '', setting('messages_image'))) ?>');"></div>
        <div class="row row-y-center series-content">
            <div class="column large-half medium-full">
                <h3 class="subhead">Messages</h3>
                <h2><?= e(setting('messages_heading')) ?></h2>
                <p><?= lines(setting('messages_text')) ?></p>
            </div>
            <div class="column large-half medium-full">
                <div class="series-content__buttons">
                    <?php if (setting('videos_link')): ?><a href="<?= href(setting('videos_link')) ?>" class="btn btn--large h-full-width">Watch our Videos</a><?php endif ?>
                    <?php if (setting('audio_link')): ?><a href="<?= href(setting('audio_link')) ?>" class="btn btn--large h-full-width">Listen To Messages</a><?php endif ?>
                </div>
                <?php if ($podcasts): ?>
                <div class="series-content__subscribe">
                    <p>Never miss a message. Subscribe to our YouTube and Podcast channels.</p>
                    <ul class="series-content__subscribe-links">
                        <?php foreach ($podcasts as $key => [$label, $url]): ?><li class="ss-<?= $key ?>"><a href="<?= href($url) ?>"><?= $label ?></a></li><?php endforeach ?>
                    </ul>
                </div>
                <?php endif ?>
            </div>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
