<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The application is safest outside this public folder. Some hosts only let PHP read inside it,
// so it can also sit here, where the .htaccess files stop browsers from opening it.
$home = null;
foreach ([dirname(__DIR__), dirname(__DIR__, 2), __DIR__] as $folder) {
    if (@is_file("$folder/leadtechcloud-app/bootstrap/app.php")) {
        $home = "$folder/leadtechcloud-app";
        break;
    }
}

// Plain syntax on purpose: older PHP versions must be able to show the first message.
$problem = null;
if (PHP_VERSION_ID < 80300) {
    $problem = 'This site needs PHP 8.3 or newer. This server is using PHP '.PHP_VERSION.'.';
} elseif ($home === null) {
    $problem = 'The leadtechcloud-app folder was not found. Put it next to this website folder, or inside it if your host does not allow that.';
} elseif (! is_file("$home/.env")) {
    $problem = 'The .env file is missing from the leadtechcloud-app folder.';
} elseif (! is_writable("$home/storage/framework/sessions")) {
    $problem = 'The storage folder in leadtechcloud-app is not writable.';
} elseif ($missing = array_filter(['mbstring', 'intl', 'pdo_sqlite', 'curl'], function ($name) {
    return ! extension_loaded($name);
})) {
    $problem = 'Turn on these PHP extensions: '.implode(', ', $missing).'.';
}

if ($problem !== null) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit($problem);
}

if (file_exists($maintenance = "$home/storage/framework/maintenance.php")) {
    require $maintenance;
}

require "$home/vendor/autoload.php";

$app = require_once "$home/bootstrap/app.php";
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
