<?php
require __DIR__ . '/includes/bootstrap.php';

$events = array_slice(load_events(true), 0, 4);
$posts = rows('SELECT * FROM posts WHERE published = 1 AND post_date <= ? ORDER BY post_date DESC, id DESC LIMIT 2', [date('Y-m-d')]);
$services = rows('SELECT * FROM services WHERE published = 1 ORDER BY sort, id');
$accounts = rows('SELECT * FROM accounts WHERE published = 1 ORDER BY sort, id');
$albums = rows("SELECT * FROM albums WHERE published = 1 AND photos <> '' ORDER BY album_date DESC, id DESC LIMIT 3");
$centres = (int) query('SELECT COUNT(*) FROM centres WHERE published = 1')->fetchColumn();
$contact = row("SELECT slug FROM pages WHERE slug = 'contact' AND published = 1");
$pillars = array_filter(array_map('trim', explode("\n", setting('pillars'))));
$banners = array_merge(
    [['title' => setting('hero_heading'), 'text' => '', 'image' => setting('hero_image'), 'link' => '']],
    rows("SELECT * FROM slides WHERE published = 1 AND image <> '' ORDER BY sort, id")
);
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
    <section class="hero"<?= count($banners) > 1 ? ' data-banners' : '' ?>>
        <?php foreach ($banners as $n => $b): ?>
        <div class="hero__slide<?= $n === 0 ? ' is-on' : '' ?>">
            <img class="hero__photo" src="<?= e($b['image']) ?>" alt="" <?= $n === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            <div class="hero__in">
                <div>
                    <?php $tag = $n === 0 ? 'h1' : 'h2' ?>
                    <<?= $tag ?> class="hero__title<?= mb_strlen($b['title']) > 45 ? ' hero__title--long' : '' ?>"><?= lines($b['title']) ?></<?= $tag ?>>
                    <?php if ($b['text']): ?><p class="hero__text"><?= lines($b['text']) ?></p><?php endif ?>
                </div>
                <div class="hero__next">
                    <?php if ($n === 0 && $services): ?>
                    <h2><?= e($services[0]['title']) ?></h2>
                    <p><?= e($services[0]['time']) ?></p>
                    <?php endif ?>
                    <?php if ($b['link']): ?><a href="<?= href($b['link']) ?>" class="btn">Learn more</a><?php else: ?><a href="#about" class="btn">About us</a><?php endif ?>
                    <a href="#contact" class="btn">Contact us</a>
                </div>
            </div>
        </div>
        <?php endforeach ?>
        <?php if (count($banners) > 1): ?>
        <div class="hero__controls">
            <button type="button" data-go="-1">Previous</button>
            <button type="button" data-play>Pause</button>
            <button type="button" data-go="1">Next</button>
        </div>
        <?php endif ?>
    </section>

    <?php if (setting('leader_name')): $bio = preg_split("/\n\s*\n/", trim(setting('leader_bio')), 2) ?>
    <section id="leader" class="band leader">
        <?php if (setting('leader_photo')): ?><img src="<?= e(setting('leader_photo')) ?>" alt="<?= e(setting('leader_name')) ?>" loading="lazy"><?php endif ?>
        <div>
            <h2><?= e(setting('leader_name')) ?></h2>
            <?php if (setting('leader_title')): ?><p class="leader__title"><?= e(setting('leader_title')) ?></p><?php endif ?>
            <?php if ($bio[0]): ?><p class="leader__bio"><?= lines($bio[0]) ?></p><?php endif ?>
            <?php if (isset($bio[1])): ?>
            <details><summary>Read more</summary><p><?= lines($bio[1]) ?></p></details>
            <?php endif ?>
            <?php if (setting('leader_video')): ?><p><a class="btn" href="<?= href(setting('leader_video')) ?>">Watch a message</a></p><?php endif ?>
            <ul class="words__podcasts">
                <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X', 'tiktok' => 'TikTok'] as $key => $label): if (setting("leader_$key")): ?>
                <li><a href="<?= href(setting("leader_$key")) ?>"><?= $label ?></a></li>
                <?php endif; endforeach ?>
            </ul>
        </div>
    </section>
    <?php endif ?>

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

    <?php if ($pillars): ?><ul class="pillars" aria-label="What we stand for"><?php foreach ($pillars as $p): ?><li><?= e($p) ?></li><?php endforeach ?></ul><?php endif ?>

    <?php if (setting('verse_text')): ?>
    <section class="band verse">
        <blockquote><p><?= lines(setting('verse_text')) ?></p><cite><?= e(setting('verse_ref')) ?></cite></blockquote>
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

    <section id="events" class="band">
        <h2>Upcoming events</h2>
        <?php if ($events): ?>
        <ul class="gatherings"><?php foreach ($events as $ev) event_card($ev) ?></ul>
        <?php else: ?>
        <p>No upcoming events right now. Please check back soon.</p>
        <?php endif ?>
        <p class="band__more"><a href="events.php">See all events</a></p>
    </section>

    <?php if (setting('group_link')): ?>
    <section class="band invite">
        <h2><?= e(setting('group_text') ?: 'Join our group') ?></h2>
        <a class="btn" href="<?= href(setting('group_link')) ?>"><?= e(setting('group_button') ?: 'Join group') ?></a>
    </section>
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

    <?php if ($accounts): $bank = array_filter($accounts, fn($a) => $a['kind'] === 'bank') ?: $accounts ?>
    <section id="give" class="band give">
        <h2>Support our mission</h2>
        <?php if (setting('giving_text')): ?><p class="give__text"><?= lines(setting('giving_text')) ?></p><?php endif ?>
        <?php account_list($bank) ?>
        <?php if (count($accounts) > count($bank)): ?><p class="band__more"><a class="btn" href="give.php">More ways to give</a></p><?php endif ?>
    </section>
    <?php endif ?>

    <?php if ($albums): ?>
    <section class="band">
        <h2>Gallery</h2>
        <?php album_list($albums) ?>
        <p class="band__more"><a href="gallery.php">See all photos</a></p>
    </section>
    <?php endif ?>

    <?php if ($centres): ?>
    <section class="band invite">
        <h2>Find a centre near you</h2>
        <a class="btn" href="centres.php">View our centres</a>
    </section>
    <?php endif ?>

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

    <section id="contact" class="band contact">
        <h2>Contact us</h2>
        <div>
            <p><?= lines(setting('address')) ?></p>
            <?php if (setting('phone')): ?><p><a href="tel:<?= e(preg_replace('/[^\d+]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p><?php endif ?>
            <?php if (setting('email')): ?><p><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p><?php endif ?>
            <?php if ($contact): ?><p><a class="btn" href="page.php?slug=contact">Send us a message</a></p><?php endif ?>
        </div>
    </section>
<?php require __DIR__ . '/includes/footer.php';
