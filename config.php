<?php

require_once '/home/u348501652/packs/vendor/autoload.php';

$envPath = '/home/u348501652/.env';

if (is_file($envPath) && class_exists(Dotenv\Dotenv::class)) {
    Dotenv\Dotenv::createUnsafeImmutable(dirname($envPath))->safeLoad();
}

if (!function_exists('env')) {
    function env($key, $default = null)
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        if (array_key_exists($key, $_SERVER)) {
            return $_SERVER[$key];
        }

        $value = getenv($key);

        return $value === false ? $default : $value;
    }
}
