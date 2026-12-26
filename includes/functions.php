<?php
declare(strict_types=1);

function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Escaped text, keeping the line breaks the admin typed. */
function lines(mixed $s): string
{
    return nl2br(e(trim((string) $s)));
}

/** A link safe to put in href: blocks javascript: and other odd schemes. */
function href(?string $url): string
{
    $url = trim((string) $url);
    if (preg_match('~^([a-z][a-z0-9+.-]*):~i', $url, $m) && !in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true)) {
        return '#';
    }
    return e($url);
}

function setting(string $name): string
{
    static $all = null;
    $all ??= array_column(rows('SELECT name, value FROM settings'), 'value', 'name');
    return $all[$name] ?? '';
}

function slugify(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', str_replace(["'", '’'], '', $s)) ?: '';
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
}

function redirect(string $to): never
{
    header("Location: $to", true, 303);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    $page_title = 'Page not found';
    require ROOT . '/includes/header.php';
    page_header('Page not found');
    echo '<section class="page-content"><div class="row"><div class="column"><p class="lead">That page does not exist or has been removed.</p><p><a class="btn btn--primary" href="index.php">Back to home</a></p></div></div></section>';
    require ROOT . '/includes/footer.php';
    exit;
}

/** One published item by ?slug=. A signed-in admin can also preview drafts. */
function item_or_404(string $table): array
{
    $slug = $_GET['slug'] ?? '';
    $item = is_string($slug) ? row("SELECT * FROM $table WHERE slug = ?", [$slug]) : null;
    if (!$item || (!$item['published'] && !current_admin())) {
        not_found();
    }
    return $item;
}

function page_header(string $title, string $image = ''): void
{
    // Without a photo, the page opens on the church's stage wall, drawn in theme.css.
    $style = $image ? ' style="background-image: url(\'' . e(str_replace(["'", '(', ')', '\\'], '', $image)) . '\')"' : '';
    ?>
    <section class="page-header<?= $image ? '' : ' page-header--wall' ?>"<?= $style ?>>
        <div class="row page-header__content">
            <div class="column"><h1><?= e($title) ?></h1></div>
        </div>
    </section>
    <?php
}

function format_date(string $ymd): string
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
    return $d ? $d->format('l, F j, Y') : '';
}

/** Loads events with `date` and `until` set to their next (or last) occurrence. */
function load_events(bool $upcoming): array
{
    $today = date('Y-m-d');
    $out = [];
    foreach (rows('SELECT * FROM events WHERE published = 1') as $ev) {
        $ev = with_occurrence($ev, $today);
        if (($ev['until'] >= $today) === $upcoming) {
            $out[] = $ev;
        }
    }
    usort($out, fn($a, $b) => [$a['date'], $a['start_time']] <=> [$b['date'], $b['start_time']]);
    return $upcoming ? $out : array_reverse($out);
}

/**
 * One-off event: end_date is the last day. Weekly event: each occurrence is a
 * single day, and end_date (optional) is when the series stops.
 */
function with_occurrence(array $ev, string $today): array
{
    $ev['date'] = $ev['start_date'];
    if ($ev['repeats'] !== 'weekly') {
        $ev['until'] = max($ev['end_date'], $ev['start_date']);
        return $ev;
    }
    $target = $ev['end_date'] !== '' ? min($today, $ev['end_date']) : $today;
    if ($ev['date'] < $target) {
        $start = new DateTimeImmutable($ev['start_date']);
        $days = (int) $start->diff(new DateTimeImmutable($target))->days;
        $next = $start->modify('+' . (int) ceil($days / 7) * 7 . ' days');
        if ($ev['end_date'] !== '' && $next->format('Y-m-d') > $ev['end_date']) {
            $next = $next->modify('-7 days');
        }
        $ev['date'] = $next->format('Y-m-d');
    }
    $ev['until'] = $ev['date'];
    return $ev;
}

function event_date_text(array $ev): string
{
    if ($ev['repeats'] === 'weekly') {
        return 'Every ' . date('l', strtotime($ev['start_date'])) . ', next on ' . date('F j, Y', strtotime($ev['date']));
    }
    return format_date($ev['start_date']) . ($ev['until'] > $ev['start_date'] ? ' – ' . format_date($ev['until']) : '');
}

function event_time_text(array $ev): string
{
    $fmt = fn($t) => $t === '' ? '' : date('g:iA', strtotime($t));
    return implode(' - ', array_filter([$fmt($ev['start_time']), $fmt($ev['end_time'])]));
}

function event_card(array $ev): void
{
    $url = 'event.php?slug=' . rawurlencode($ev['slug']);
    ?>
    <li class="gathering">
        <p class="gathering__when"><?= e(event_date_text($ev)) ?><?php if ($t = event_time_text($ev)): ?><br><?= e($t) ?><?php endif ?></p>
        <div>
            <h3><a href="<?= e($url) ?>"><?= e($ev['title']) ?></a></h3>
            <p><?= lines($ev['summary']) ?></p>
        </div>
        <p class="gathering__where"><?php if ($ev['image']): ?><img src="<?= e($ev['image']) ?>" alt="" loading="lazy"><?php endif ?><?= e($ev['location']) ?></p>
        <?php if ($register = register_url($ev)): ?><p class="gathering__go"><a class="btn" href="<?= href($register) ?>">Register now</a></p><?php endif ?>
    </li>
    <?php
}

function social_links(): array
{
    $links = [];
    foreach (['facebook' => 'Facebook', 'twitter' => 'Twitter', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'telegram' => 'Telegram', 'tiktok' => 'TikTok'] as $key => $label) {
        if (setting($key) !== '') {
            $links[$key] = [$label, setting($key)];
        }
    }
    return $links;
}

/** Where to register for an event, or '' when it has no registration or is over. */
function register_url(array $ev): string
{
    if ($ev['until'] < date('Y-m-d')) {
        return '';
    }
    return match ($ev['registration']) {
        'form' => 'event.php?slug=' . rawurlencode($ev['slug']) . '#form',
        'link' => $ev['register_link'],
        default => '',
    };
}

/** Site paths of an album's photos. */
function photo_list(string $photos): array
{
    return array_values(array_filter(array_map('trim', explode("\n", $photos))));
}

/** Giving details with a copy button for each. */
function account_list(array $accounts): void
{
    echo '<ul class="accounts">';
    foreach ($accounts as $a): ?>
        <li>
            <h3><?= e($a['title']) ?></h3>
            <p class="accounts__number"><span><?= e($a['number']) ?></span> <button type="button" class="btn" data-copy="<?= e($a['number']) ?>" aria-label="Copy <?= e($a['title']) ?> details">Copy</button></p>
            <p><?= implode('<br>', array_filter([e($a['holder']), e($a['bank']), lines($a['details'])])) ?></p>
        </li>
    <?php endforeach;
    echo '</ul>';
}

/** Pagination in the template's own style. */
function pagination(int $page, int $pages, string $url): void
{
    if ($pages < 2) {
        return;
    }
    echo '<div class="row"><div class="column large-full"><nav class="pgn"><ul>';
    if ($page > 1) {
        echo '<li><a class="pgn__prev" href="' . e($url . ($page - 1)) . '">Prev</a></li>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        echo $i === $page
            ? "<li><span class=\"pgn__num current\">$i</span></li>"
            : '<li><a class="pgn__num" href="' . e($url . $i) . "\">$i</a></li>";
    }
    if ($page < $pages) {
        echo '<li><a class="pgn__next" href="' . e($url . ($page + 1)) . '">Next</a></li>';
    }
    echo '</ul></nav></div></div>';
}

/** Album covers linking to each album. */
function album_list(array $albums): void
{
    echo '<ul class="albums">';
    foreach ($albums as $a): $photos = photo_list($a['photos']) ?>
        <li><a href="gallery.php?album=<?= $a['id'] ?>">
            <img src="<?= e($photos[0]) ?>" alt="" loading="lazy">
            <strong><?= e($a['title']) ?></strong>
            <span><?= count($photos) ?> <?= count($photos) === 1 ? 'photo' : 'photos' ?></span>
        </a></li>
    <?php endforeach;
    echo '</ul>';
}
