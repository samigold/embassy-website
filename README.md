# Embassy of God website

A PHP website with an admin screen at `/admin`. There is no build step and nothing to install beyond PHP.

## Requirements

- PHP 8.1 or newer with `pdo_sqlite`, `mbstring`, `iconv` and `fileinfo` (standard on most hosts). `gd` and `exif` are optional and shrink large photos.
- Apache (or LiteSpeed) with `.htaccess` enabled. For nginx, see below.
- The web server must be able to write to `data/` and `uploads/`.
- HTTPS, so the admin password is not sent in the clear.

## Going live

1. Upload the whole folder to the web host, including the hidden `.htaccess` files.
2. Open the site once. It creates its database, filled with the text from the old static pages.
3. Check that `https://your-site/data/site.sqlite` shows an error page. If it downloads a file, stop: `.htaccess` is not working.
4. Go to `/admin`. It asks for a setup code, which is in `data/setup-code.txt` on the server.
5. Choose a username and password. The code file then deletes itself.

**Forgotten password:** create `data/setup-code.txt` on the server containing a code of your own (at least 8 characters, hard to guess), then open `/admin/setup.php`.

## Backups

Everything edited in the admin lives in `data/site.sqlite` and `uploads/`. Copy both regularly. Git ignores them, so deploying new code never overwrites content.

## Running it locally

    php -S localhost:8000

## nginx

nginx ignores `.htaccess`. Either set the `EMBASSY_DATA_DIR` environment variable to a folder outside the web root, or block the private folders yourself, ahead of the PHP location:

    location ~ ^/(data|includes)/ { deny all; }
    location ~ ^/uploads/.*\.php$ { deny all; }
    location ~ /\. { deny all; }

## Where things are

- `includes/types.php`: what the admin can edit. Add a field here and to the database.
- `includes/schema.sql`, `includes/seed.php`: the database and its first content.
- `includes/migrations.php`: later changes to the database. They run by themselves on the first visit after an update. Add new ones at the end and raise `DB_VERSION` in `includes/db.php`.
- `includes/forms.php`: the public forms and their questions.
- `includes/header.php`, `includes/footer.php`: shared by every public page.
- `admin/vendor/tinymce`: the text editor (TinyMCE 8, GPL 2 or later).
- `css/theme.css`: the look of the website. `css/site.css`: smaller additions to the Hesed template's own styles.
