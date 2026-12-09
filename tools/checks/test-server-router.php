<?php

$public = 'C:/xampp/htdocs/EQM-System/public';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file($public.$path)) {
    return false;
}
$_SERVER['DB_DATABASE'] = $_ENV['DB_DATABASE'] = 'mems_test';
$_SERVER['SCRIPT_FILENAME'] = $public.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $public.'/index.php';
