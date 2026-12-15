<?php
// Local preview only: mimics the .htaccess "/page -> page.php" rewrite.
//   php -S localhost:8000 .work-redesign/router.php
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = $root . rawurldecode($path);
if ($path !== '/' && !file_exists($file) && is_file($file . '.php')) {
    chdir($root);
    require $file . '.php';
    return true;
}
return false;
