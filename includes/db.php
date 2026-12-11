<?php
// Database connection (PDO). Works with SQLite (default) or MySQL/MariaDB.

function config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config.php';
    }
    return $cfg;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $c = config()['db'];
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if ($c['driver'] === 'mysql') {
        $dsn = 'mysql:host=' . $c['mysql_host'] . ';dbname=' . $c['mysql_name'] . ';charset=utf8mb4';
        $options[PDO::ATTR_EMULATE_PREPARES] = false;
        $pdo = new PDO($dsn, $c['mysql_user'], $c['mysql_pass'], $options);
    } else {
        $path  = $c['sqlite_path'];
        $isNew = !file_exists($path);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        if ($isNew) {
            try {
                run_schema($pdo, 'sqlite');
            } catch (Throwable $ex) {
                // Do not leave a half-built database file behind.
                $pdo = null;
                @unlink($path);
                throw $ex;
            }
        }
    }
    return $pdo;
}

// Runs the .sql schema file for the given driver ('sqlite' or 'mysql').
function run_schema(PDO $pdo, string $driver): void {
    $file = __DIR__ . '/../db/schema.' . $driver . '.sql';
    $sql  = file_get_contents($file);
    $clean = '';
    foreach (preg_split('/\R/', $sql) as $line) {
        if (strpos(ltrim($line), '--') === 0) {
            continue; // skip comment lines
        }
        $clean .= $line . "\n";
    }
    foreach (explode(';', $clean) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}
