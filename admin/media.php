<?php
require __DIR__ . '/_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        $path = is_string($_POST['delete']) ? $_POST['delete'] : '';
        if (in_array($path, uploads(), true)) {
            $used = media_used_by($path);
            if ($used) {
                flash('Not deleted: this file is still used by ' . implode(', ', $used) . '.');
            } else {
                unlink(ROOT . "/$path");
                flash('File deleted.');
            }
        }
        redirect('media.php');
    }
    // Uploads come from admin.js and the text editor, both of which want JSON back.
    header('Content-Type: application/json');
    try {
        echo json_encode(['location' => save_upload($_FILES['file'] ?? null)]);
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'files' => uploads(),
        'pages' => array_map(fn($p) => ['title' => $p['title'], 'value' => 'page.php?slug=' . $p['slug']], rows('SELECT title, slug FROM pages ORDER BY sort, title')),
    ]);
    exit;
}
$files = uploads();
admin_top('Photos & files', 'media');
?>
<div class="bar"><h1>Photos &amp; files</h1><label class="button primary">Upload<input type="file" id="bulk" multiple accept="image/*,application/pdf" hidden></label></div>
<p id="bulk-status" role="status"></p>
<?php if (!$files): ?><p class="empty">Nothing uploaded yet. You can add JPG, PNG, GIF and WebP images, and PDF files such as bulletins.</p><?php endif ?>
<ul class="grid">
    <?php foreach ($files as $f): ?>
    <li>
        <a href="../<?= e($f) ?>" target="_blank"><?php if (str_ends_with($f, '.pdf')): ?><span class="pdf">PDF</span><?php else: ?><img src="../<?= e($f) ?>" alt="" loading="lazy"><?php endif ?></a>
        <small><?= e(basename($f)) ?></small>
        <form method="post"><?= csrf_field() ?><button class="linkish" name="delete" value="<?= e($f) ?>" aria-label="Delete <?= e(basename($f)) ?>" data-confirm="Delete this file? This cannot be undone.">Delete</button></form>
    </li>
    <?php endforeach ?>
</ul>
<?php admin_bottom();
