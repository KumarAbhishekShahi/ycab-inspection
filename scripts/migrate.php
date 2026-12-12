<?php
declare(strict_types=1);
// Applies new files in db/migrations/ in name order. Safe to re-run.
// Local:  docker compose exec app php scripts/migrate.php
// cPanel: Terminal → cd ~/ycab && php scripts/migrate.php   (or run once via a cPanel cron entry)

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$pdo = db();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    filename VARCHAR(190) PRIMARY KEY,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

$applied = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(APP_ROOT . '/db/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        continue;
    }
    $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file));
    foreach (preg_split('/;\s*(\r?\n|$)/', (string) $sql) as $stmt) {
        if (trim($stmt) !== '') {
            $pdo->exec($stmt);
        }
    }
    $pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (?)')->execute([$name]);
    echo "Applied $name\n";
    $count++;
}
echo $count === 0 ? "Nothing to apply — database is up to date.\n" : "Done: $count migration(s).\n";
