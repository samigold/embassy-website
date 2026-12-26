<?php
declare(strict_types=1);

const UPLOAD_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
const MAX_IMAGE_WIDTH = 2400;

/** Stores one $_FILES entry and returns its site path. Throws RuntimeException with a message for the admin. */
function save_upload(?array $file): string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('That file is larger than this server allows (' . ini_get('upload_max_filesize') . ').');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The file did not upload. Please try again.');
    }
    // The type comes from the file's contents, never from its name.
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = UPLOAD_TYPES[$type] ?? null;
    if (!$ext) {
        throw new RuntimeException('Only JPG, PNG, GIF and WebP images and PDF files can be uploaded.');
    }
    $base = substr(slugify(pathinfo($file['name'], PATHINFO_FILENAME)), 0, 60) ?: 'file';
    $name = $base . '-' . bin2hex(random_bytes(4)) . ".$ext";
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . "/$name")) {
        throw new RuntimeException('The uploads folder is not writable. Ask your web host to allow writing to it.');
    }
    if ($type === 'image/jpeg') {
        shrink_jpeg(UPLOAD_DIR . "/$name");
    }
    return "uploads/$name";
}

/** Phone photos: turn upright and scale down, so pages stay quick. Left as they are if GD is missing. */
function shrink_jpeg(string $path): void
{
    $size = getimagesize($path);
    if (!function_exists('imagecreatefromjpeg') || !$size || $size[0] * $size[1] > 50_000_000) {
        return;
    }
    $turn = [3 => 180, 6 => -90, 8 => 90][function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1] ?? 0;
    if (!$turn && $size[0] <= MAX_IMAGE_WIDTH) {
        return;
    }
    ini_set('memory_limit', '512M');
    $img = @imagecreatefromjpeg($path);
    if (!$img) {
        return;
    }
    if ($turn) {
        $img = imagerotate($img, $turn, 0);
    }
    if (imagesx($img) > MAX_IMAGE_WIDTH) {
        $img = imagescale($img, MAX_IMAGE_WIDTH);
    }
    imagejpeg($img, $path, 85);
}

/** Uploaded files, newest first, as site paths. */
function uploads(): array
{
    $files = glob(UPLOAD_DIR . '/*.{jpg,png,gif,webp,pdf}', GLOB_BRACE) ?: [];
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    return array_map(fn($f) => 'uploads/' . basename($f), $files);
}

/** Titles of the content that uses a file. */
function media_used_by(string $path): array
{
    $used = [];
    foreach (content_types() as $table => $type) {
        $cols = array_keys(array_filter($type['fields'], fn($f) => in_array($f[1], ['image', 'images', 'rich', 'url'], true)));
        foreach ($cols as $col) {
            foreach (rows("SELECT title FROM $table WHERE instr($col, ?) > 0", [$path]) as $r) {
                $used[] = $r['title'];
            }
        }
    }
    if (row('SELECT name FROM settings WHERE instr(value, ?) > 0', [$path])) {
        $used[] = 'Settings';
    }
    return array_values(array_unique($used));
}
