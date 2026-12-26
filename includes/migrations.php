<?php
declare(strict_types=1);

/** Changes to the database after the first release, by version number. Never edit one that has shipped: add another. */
return [
    2 => function (PDO $pdo): void {
        add_settings($pdo, [
            'verse_text' => 'The name of the Lord is a strong tower: the righteous runneth into it, and is safe.',
            'verse_ref' => 'Proverbs 18:10 KJV',
        ]);
    },
    3 => function (PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE accounts (
                id INTEGER PRIMARY KEY,
                title TEXT NOT NULL,
                kind TEXT NOT NULL DEFAULT 'bank',
                number TEXT NOT NULL,
                holder TEXT NOT NULL DEFAULT '',
                bank TEXT NOT NULL DEFAULT '',
                details TEXT NOT NULL DEFAULT '',
                sort INTEGER NOT NULL DEFAULT 50,
                published INTEGER NOT NULL DEFAULT 1
            );
            CREATE TABLE albums (
                id INTEGER PRIMARY KEY,
                title TEXT NOT NULL,
                album_date TEXT NOT NULL DEFAULT '',
                photos TEXT NOT NULL DEFAULT '',
                published INTEGER NOT NULL DEFAULT 1
            );
            CREATE TABLE centres (
                id INTEGER PRIMARY KEY,
                title TEXT NOT NULL,
                region TEXT NOT NULL DEFAULT '',
                leader TEXT NOT NULL DEFAULT '',
                times TEXT NOT NULL DEFAULT '',
                address TEXT NOT NULL DEFAULT '',
                phone TEXT NOT NULL DEFAULT '',
                link TEXT NOT NULL DEFAULT '',
                image TEXT NOT NULL DEFAULT '',
                sort INTEGER NOT NULL DEFAULT 50,
                published INTEGER NOT NULL DEFAULT 1
            );
            ALTER TABLE slides ADD COLUMN text TEXT NOT NULL DEFAULT '';
            ALTER TABLE events ADD COLUMN registration TEXT NOT NULL DEFAULT '';
            ALTER TABLE events ADD COLUMN register_link TEXT NOT NULL DEFAULT '';
            ALTER TABLE messages ADD COLUMN event_id INTEGER;
            ALTER TABLE messages ADD COLUMN event_title TEXT NOT NULL DEFAULT '';
        ");
        add_settings($pdo, ['pillars' => "Prayer\nThe Word\nWorship\nDiscipleship"]);
        $pdo->exec("INSERT OR IGNORE INTO pages (title, slug, menu_label, body, image, form, in_footer, sort)
            VALUES ('Partner With Us', 'partner', 'Partnership', '<p class=\"lead\">Thank you for standing with us. Fill in this form to tell us how you would like to partner with the ministry.</p>', 'images/header-bgs/connect-header-bg-2000.jpg', 'partner', 1, 11)");
        // Only if the button still goes where the site first sent it.
        $pdo->exec("UPDATE settings SET value = 'page.php?slug=partner' WHERE name = 'block1_link' AND value = 'page.php?slug=volunteer'");
    },
    4 => function (PDO $pdo): void {
        // The template's stock header photos give way to the stage wall. Photos the admin chose stay.
        $pdo->exec("UPDATE pages SET image = '' WHERE image LIKE 'images/header-bgs/%-header-bg-2000.jpg'");
    },
];
