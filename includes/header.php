<?php
// Set before including: $page_title, and optionally $page_description, $current ('home', 'events', 'news' or a page slug).
$current ??= '';
$any = fn(string $sql, array $params = []) => row("SELECT id FROM $sql LIMIT 1", $params) !== null;
$menu = [[0, 'home', 'Home', 'index.php'], [20, 'events', 'Events', 'index.php#events']];
if (is_live() || setting('youtube_channel_id') !== '') {
    $menu[] = [25, 'live', is_live() ? 'Live now' : 'Live', 'live.php'];
}
if ($any('accounts WHERE published = 1')) {
    $menu[] = [26, 'give', 'Give', 'index.php#give'];
}
if ($any("albums WHERE published = 1 AND photos <> ''")) {
    $menu[] = [27, 'gallery', 'Gallery', 'gallery.php'];
}
if ($any('centres WHERE published = 1')) {
    $menu[] = [28, 'centres', 'Centres', 'centres.php'];
}
if ($any('posts WHERE published = 1 AND post_date <= ?', [date('Y-m-d')])) {
    $menu[] = [30, 'news', 'News', 'posts.php'];
}
foreach (rows('SELECT * FROM pages WHERE published = 1 AND in_menu = 1') as $p) {
    // About and Contact have a section on the home page, which leads on to the full page.
    $url = in_array($p['slug'], ['about', 'contact'], true) ? 'index.php#' . $p['slug'] : 'page.php?slug=' . rawurlencode($p['slug']);
    $menu[] = [$p['sort'], $p['slug'], $p['menu_label'] ?: $p['title'], $url];
}
usort($menu, fn($a, $b) => $a[0] <=> $b[0]);
?>
<!DOCTYPE html>
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    <title><?= e(empty($page_title) ? setting('site_name') : $page_title . ' - ' . setting('site_name')) ?></title>
    <meta name="description" content="<?= e($page_description ?? '') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/site.css">
    <link rel="stylesheet" href="css/theme.css">
    <script src="js/modernizr.js"></script>

    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png">
    <link rel="shortcut icon" type="image/x-icon" href="favicon.ico">
    <link rel="manifest" href="site.webmanifest">
    <meta name="theme-color" content="#0b0605">
</head>

<body id="top">

    <div id="preloader">
        <div id="loader" class="dots-jump"><div></div><div></div><div></div></div>
    </div>

    <header class="s-header">
        <div class="header-logo">
            <a class="site-logo" href="index.php"><img src="<?= e(setting('logo')) ?>" alt="<?= e(setting('site_name')) ?>"></a>
        </div>
        <nav class="header-nav-wrap">
            <ul class="header-nav">
                <?php foreach ($menu as [, $key, $label, $url]): ?>
                <li<?= $key === $current ? ' class="current"' : '' ?>><a href="<?= e($current === 'home' ? str_replace('index.php#', '#', $url) : $url) ?>"><?= e($label) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
        <a class="header-menu-toggle" href="#0"><span>Menu</span></a>
    </header>
    <?php if (is_live() && $current !== 'live'): ?><a class="live-button" href="live.php">Watch Live</a><?php endif ?>
