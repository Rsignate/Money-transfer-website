<?php
// Command-line setup:  php setup.php
// Creates the database tables (and, for MySQL, the database itself).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line: php setup.php');
}
require __DIR__ . '/includes/db.php';

$c = config()['db'];
if ($c['driver'] === 'mysql') {
    $server = new PDO(
        'mysql:host=' . $c['mysql_host'] . ';charset=utf8mb4',
        $c['mysql_user'],
        $c['mysql_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $name = str_replace('`', '', $c['mysql_name']);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4');
}
run_schema(db(), $c['driver']);
echo "Database ready (driver: {$c['driver']}).\n";
