<?php
/**
 * Simple migration runner.
 *
 * Usage:  php scripts/migrate.php
 *
 * It reads sql/migrations/*.sql in filename order and applies each file
 * exactly once, recording it in the schema_migrations table.
 */

declare(strict_types=1);

require __DIR__ . '/../config/db.php';

if (!($pdo instanceof PDO)) {
    fwrite(STDERR, "Database connection failed: {$dbError}\n");
    exit(1);
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL UNIQUE,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB'
);

$applied = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/../sql/migrations/*.sql') ?: [];
sort($files);

if (!$files) {
    echo "No migration files found.\n";
    exit(0);
}

$ran = 0;

foreach ($files as $file) {
    $name = basename($file);

    if (in_array($name, $applied, true)) {
        echo "skip  {$name} (already applied)\n";
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Cannot read {$name}\n");
        exit(1);
    }

    // Drop full-line comments, then split on semicolons.
    $lines = [];
    foreach (preg_split('/\R/', $sql) as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $lines[] = $line;
    }
    $clean    = implode("\n", $lines);
    $segments = array_filter(array_map('trim', explode(';', $clean)), fn ($s) => $s !== '');

    echo "apply {$name} (" . count($segments) . " statements)\n";

    foreach ($segments as $i => $statement) {
        try {
            $pdo->exec($statement);
        } catch (Throwable $e) {
            fwrite(STDERR, "FAILED at statement " . ($i + 1) . ":\n" . $e->getMessage() . "\n");
            fwrite(STDERR, "Statement: " . substr($statement, 0, 200) . "\n");
            exit(1);
        }
    }

    $stmt = $pdo->prepare('INSERT INTO schema_migrations (filename) VALUES (?)');
    $stmt->execute([$name]);
    echo "done  {$name}\n";
    $ran++;
}

echo $ran === 0 ? "Database already up to date.\n" : "Applied {$ran} migration(s).\n";
