<?php

/*
|--------------------------------------------------------------------------
| https://your-domain/setup.php
|--------------------------------------------------------------------------
|
| Hands the request to Laravel, which serves the token-protected setup page
| (routes/setup.php, App\Http\Controllers\SetupController). The page returns
| 404 unless SETUP_TOKEN is set in .env, and locks itself after one
| successful run. This file exists so servers that only execute real .php
| files (common Nginx setups) still reach the page.
|
*/

$directory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

// Present the request as coming through index.php so the router sees the path "/setup.php".
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/index.php';
$_SERVER['SCRIPT_NAME'] = $directory.'/index.php';
$_SERVER['PHP_SELF'] = $directory.'/index.php';

require __DIR__.'/index.php';
