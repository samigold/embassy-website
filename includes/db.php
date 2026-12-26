<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0770, true);
    }
    $pdo = new PDO('sqlite:' . DATA_DIR . '/site.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');

    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 1) {
        // Take the write lock first, so two first visitors cannot both install.
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 1) {
                $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
                require __DIR__ . '/seed.php';
                seed_content($pdo);
                $pdo->exec('PRAGMA user_version = 1');
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 2) {
        $verse = $pdo->prepare('INSERT OR IGNORE INTO settings (name, value) VALUES (?, ?)');
        $verse->execute(['verse_text', 'The name of the Lord is a strong tower: the righteous runneth into it, and is safe.']);
        $verse->execute(['verse_ref', 'Proverbs 18:10 KJV']);
        $pdo->exec('PRAGMA user_version = 2');
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    return query($sql, $params)->fetch() ?: null;
}

function insert_row(PDO $pdo, string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = "INSERT INTO $table (" . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')';
    $pdo->prepare($sql)->execute($data);
    return (int) $pdo->lastInsertId();
}

function update_row(string $table, int $id, array $data): void
{
    $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($data)));
    query("UPDATE $table SET $set WHERE id = :id", $data + ['id' => $id]);
}
