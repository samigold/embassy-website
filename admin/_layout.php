<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/types.php';
require_once __DIR__ . '/../includes/media.php';
require_once __DIR__ . '/../includes/forms.php';

function admin_top(string $title, string $current = ''): void
{
    $unread = (int) query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    $flash = flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf" content="<?= csrf_token() ?>">
    <title><?= e($title) ?> - Admin</title>
    <link rel="stylesheet" href="admin.css">
    <link rel="icon" href="../favicon.ico">
    <meta name="theme-color" content="#3b0d11">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="side">
    <a class="brand" href="index.php"><img src="../images/logo.png" alt=""><span><?= e(setting('site_name')) ?></span></a>
    <nav>
        <?php foreach (content_types() as $key => $type): ?>
        <a href="list.php?type=<?= $key ?>"<?= $current === $key ? ' aria-current="page"' : '' ?>><?= $type['many'] ?></a>
        <?php endforeach ?>
        <hr>
        <a href="live.php"<?= $current === 'live' ? ' aria-current="page"' : '' ?>>Live<?= is_live() ? ' <b>On</b>' : '' ?></a>
        <a href="media.php"<?= $current === 'media' ? ' aria-current="page"' : '' ?>>Photos &amp; files</a>
        <a href="messages.php"<?= $current === 'messages' ? ' aria-current="page"' : '' ?>>Messages<?= $unread ? " <b>$unread</b>" : '' ?></a>
        <a href="settings.php"<?= $current === 'settings' ? ' aria-current="page"' : '' ?>>Settings</a>
        <a href="account.php"<?= $current === 'account' ? ' aria-current="page"' : '' ?>>Password</a>
        <hr>
        <a href="../index.php" target="_blank">View website</a>
        <form method="post" action="logout.php"><?= csrf_field() ?><button class="linkish">Sign out</button></form>
    </nav>
</header>
<main id="main">
    <?php if ($flash): ?><p class="note ok" role="status"><?= e($flash) ?></p><?php endif ?>
    <?php
}

function admin_bottom(): void
{
    echo "</main>\n<script src=\"admin.js\"></script>\n</body>\n</html>\n";
}

/** Bare page for signing in and first-time setup. */
function door(string $title, ?string $error, callable $body): void
{
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="door">
<main>
    <img src="../images/logo.png" alt="" width="110">
    <h1><?= e($title) ?></h1>
    <?php if ($error): ?><p class="note bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?php $body() ?>
</main>
</body>
</html>
    <?php
}

function show_errors(array $errors): void
{
    if ($errors) {
        echo '<div class="note bad" role="alert">' . implode('<br>', array_map('e', $errors)) . '</div>';
    }
}

/** Image path as seen from inside /admin. */
function admin_src(string $path): string
{
    return preg_match('~^(https?:)?//~', $path) ? $path : "../$path";
}

function render_field(string $name, array $f, mixed $value, bool $required = false): void
{
    [$label, $kind] = $f;
    $help = $f[2] ?? '';
    $id = "f-$name";
    $attrs = "id=\"$id\" name=\"$name\"" . ($help ? " aria-describedby=\"$id-help\"" : '') . ($required ? ' required' : '');
    echo "<div class=\"field field-$kind\">";
    if ($kind === 'check') {
        echo "<label class=\"check\"><input type=\"checkbox\" value=\"1\" $attrs" . ($value ? ' checked' : '') . '> ' . e($label) . '</label>';
    } else {
        echo "<label for=\"$id\">" . e($label) . '</label>';
    }
    switch ($kind) {
        case 'check':
            break;
        case 'textarea':
        case 'rich':
            echo "<textarea $attrs rows=\"" . ($kind === 'rich' ? 20 : 4) . '"' . ($kind === 'rich' ? ' class="rich"' : '') . '>' . e($value) . '</textarea>';
            break;
        case 'select':
            echo "<select $attrs>";
            foreach ($f[3] as $k => $text) {
                echo '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>';
            }
            echo '</select>';
            break;
        case 'images':
            echo '<div data-photos><ul class="grid">';
            foreach (photo_list((string) $value) as $p) {
                echo '<li data-path="' . e($p) . '"><img src="' . e(admin_src($p)) . '" alt="" loading="lazy"></li>';
            }
            echo "</ul><input type=\"hidden\" name=\"$name\" value=\"" . e($value) . '">'
                . "<input type=\"file\" id=\"$id\" multiple accept=\"image/*\"><p class=\"picker-status\" role=\"status\"></p></div>";
            break;
        case 'image':
            echo '<div class="picker" data-picker><img src="' . ($value ? e(admin_src($value)) : '') . '" alt=""' . ($value ? '' : ' hidden') . '>'
                . "<input type=\"hidden\" name=\"$name\" value=\"" . e($value) . '">'
                . "<div class=\"picker-actions\"><input type=\"file\" id=\"$id\" accept=\"image/*\">"
                . '<button type="button" data-choose>Choose existing</button><button type="button" data-clear' . ($value ? '' : ' hidden') . '>Remove</button></div>'
                . '<p class="picker-status" role="status"></p></div>';
            break;
        default:
            $type = ['date' => 'date', 'time' => 'time', 'number' => 'number', 'email' => 'email'][$kind] ?? 'text';
            echo "<input type=\"$type\" $attrs value=\"" . e($value) . '">';
    }
    if ($help) {
        echo "<p class=\"help\" id=\"$id-help\">" . e($help) . '</p>';
    }
    echo '</div>';
}
