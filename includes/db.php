<?php
declare(strict_types=1);

// The last number in migrations.php
const DB_VERSION = 4;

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

    $version = fn() => (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version() < DB_VERSION) {
        // Take the write lock first, so two visitors cannot both install or upgrade.
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            if ($version() < 1) {
                $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
                require __DIR__ . '/seed.php';
                seed_content($pdo);
                $pdo->exec('PRAGMA user_version = 1');
            }
            foreach (require __DIR__ . '/migrations.php' as $number => $migrate) {
                if ($version() < $number) {
                    $migrate($pdo);
                    $pdo->exec("PRAGMA user_version = $number");
                }
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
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

/** Adds settings that do not exist yet; never replaces what the admin has saved. */
function add_settings(PDO $pdo, array $settings): void
{
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings (name, value) VALUES (?, ?)');
    foreach ($settings as $name => $value) {
        $st->execute([$name, $value]);
    }
}
