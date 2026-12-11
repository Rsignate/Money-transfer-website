<?php
// App settings. Secrets can be set with environment variables instead of editing this file.
function mt_env(string $key, $default) {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

return [
    'db' => [
        // 'sqlite' works with zero setup. Use 'mysql' for MySQL/MariaDB (XAMPP, MAMP, etc.).
        'driver'      => mt_env('MT_DB_DRIVER', 'sqlite'),
        'sqlite_path' => __DIR__ . '/data/moneytransfer.sqlite',
        'mysql_host'  => mt_env('MT_DB_HOST', '127.0.0.1'),
        'mysql_name'  => mt_env('MT_DB_NAME', 'moneyTransfer'),
        'mysql_user'  => mt_env('MT_DB_USER', 'root'),
        'mysql_pass'  => mt_env('MT_DB_PASS', ''),
    ],
    // Used to derive the key that encrypts recipient mobile numbers at rest.
    // CHANGE THIS before using the app, and never commit your real key.
    'app_key' => mt_env('MT_APP_KEY', 'change-this-to-a-long-random-string-before-use'),

    'starting_balance_cents' => 100000, // $1,000.00 of DEMO money for each new account
    'fee_percent'            => 1.0,    // 1% transfer fee
    'min_fee_cents'          => 50,     // minimum fee of $0.50
    'max_transfer_cents'     => 100000, // maximum $1,000.00 per transfer
];
