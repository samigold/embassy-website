<?php
require __DIR__ . '/_layout.php';
require_admin();
$error = null;
$link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['stop'])) {
        save_setting('live_until', '0');
        flash('The live button is off.');
        redirect('live.php');
    }
    $link = is_string($_POST['link'] ?? null) ? trim($_POST['link']) : '';
    $video = youtube_video_id($link);
    if ($link !== '' && $video === '') {
        $error = 'That does not look like a YouTube video link. In YouTube, press Share on your live stream and copy the link.';
    } elseif ($video === '' && setting('youtube_channel_id') === '') {
        $error = 'Paste the link to your live stream, or save your YouTube channel ID in Settings first.';
    } else {
        save_setting('live_video', $video);
        save_setting('live_until', (string) (time() + LIVE_HOURS * 3600));
        flash('You are live on the website.');
        redirect('live.php');
    }
}
$channel = setting('youtube_channel_id');
admin_top('Live', 'live');
?>
<div class="bar"><h1>Live</h1><a class="button" href="../live.php" target="_blank">View live page</a></div>
<?php show_errors(array_filter([$error])) ?>
<div class="narrow">
<?php if (is_live()): ?>
    <p><strong>The website is showing you as live.</strong> The Watch Live button is on every page. It turns off by itself at <?= date('g:i A', (int) setting('live_until')) ?>.</p>
    <form method="post"><?= csrf_field() ?><button name="stop" value="1" class="danger">End live</button></form>
<?php else: ?>
    <p>Start your stream on YouTube first, then press Go live to show the Watch Live button on the website.</p>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label for="link">YouTube live link</label>
            <input id="link" name="link" type="text" inputmode="url" spellcheck="false" value="<?= e($link) ?>" aria-describedby="link-help"<?= $channel === '' ? ' required' : '' ?>>
            <p class="help" id="link-help"><?= $channel === '' ? 'On your live stream, press Share and copy the link.' : 'Optional. Leave empty to show whatever your channel is streaming. Paste a link if the player does not find the stream.' ?></p>
        </div>
        <button class="primary" data-busy="Going live…">Go live</button>
    </form>
<?php endif ?>
</div>
<?php admin_bottom();
