<?php

declare(strict_types=1);

use App\Http\Server\PublicStaticFile;

require __DIR__.'/vendor/autoload.php';

$serverValue = static function (string $key): string {
    $value = $_SERVER[$key] ?? '';

    return is_scalar($value) ? (string) $value : '';
};

$publicPath = (string) getcwd();
$requestUri = $serverValue('REQUEST_URI');

if ((new PublicStaticFile($publicPath))->isServable($requestUri)) {
    return false;
}

$frontController = $publicPath.DIRECTORY_SEPARATOR.'index.php';
$_SERVER['SCRIPT_FILENAME'] = $frontController;
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
unset($_SERVER['PATH_INFO'], $_SERVER['ORIG_PATH_INFO']);

file_put_contents('php://stdout', sprintf(
    "[%s] %s:%s [%s] URI: %s\n",
    date('D M j H:i:s Y'),
    $serverValue('REMOTE_ADDR'),
    $serverValue('REMOTE_PORT'),
    $serverValue('REQUEST_METHOD'),
    addcslashes(PublicStaticFile::decodePath($requestUri), "\0..\37\177"),
));

require_once $frontController;
