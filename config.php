<?php

require_once '/home/u348501652/packs/vendor/autoload.php';

$envPath = '/home/u348501652/.env';
$envFileFound = is_file($envPath);
$dotenvAvailable = class_exists(Dotenv\Dotenv::class);
$dotenvLoaded = false;

if ($envFileFound && $dotenvAvailable) {
    Dotenv\Dotenv::createUnsafeImmutable(dirname($envPath))->safeLoad();
    $dotenvLoaded = true;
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

$requestedScript = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
$configScript = realpath(__FILE__);

if ($requestedScript !== false && $configScript !== false && $requestedScript === $configScript) {
    header('Content-Type: text/plain; charset=utf-8');

    if (!$envFileFound || !$dotenvAvailable || !$dotenvLoaded) {
        http_response_code(500);
    }

    echo "config.php: executado\n";
    echo "Composer autoload: carregado\n";
    echo 'Dotenv: ' . ($dotenvAvailable ? 'disponivel' : 'indisponivel') . "\n";
    echo '.env: ' . ($envFileFound ? 'encontrado fora de public_html' : 'nao encontrado no caminho configurado') . "\n";
    echo 'Carregamento do .env: ' . ($dotenvLoaded ? 'concluido' : 'nao concluido') . "\n";
}
