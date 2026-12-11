<?php
// Router for PHP's built-in development server:  php -S localhost:8000 router.php
// Blocks direct access to private folders and files (the built-in server ignores .htaccess).
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(data|includes|db)(/|$)#', $path) || preg_match('#^/(config|setup|router)\.php$#', $path)
    || preg_match('#\.(sqlite|sql|md)$#', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
return false;
