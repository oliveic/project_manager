<?php

$autoloadFiles = [
    __DIR__ . '/vendor/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php',
    '/home/u348501652/packs/vendor/autoload.php',
];

$autoloadFound = false;

foreach ($autoloadFiles as $autoloadFile) {
    if (is_file($autoloadFile)) {
        require_once $autoloadFile;
        $autoloadFound = true;
        break;
    }
}

$envDirectories = [
    __DIR__,
    dirname(__DIR__),
];

$dotenvVariableNames = [];
$envFileFound = false;
$dotenvLoaded = false;
$dotenvAvailable = class_exists('Dotenv\Dotenv');

foreach ($envDirectories as $envDirectory) {
    if (is_file($envDirectory . '/.env')) {
        $envFileFound = true;
        if ($dotenvAvailable) {
            $loadedVariables = Dotenv\Dotenv::createUnsafeImmutable($envDirectory)->safeLoad();
            $dotenvVariableNames = array_keys($loadedVariables);
            $dotenvLoaded = true;
        }
        break;
    }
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
error_log(sprintf(
    '[config.php] carregado; autoload=%s; .env=%s; Dotenv=%s; APP_ENV=%s; APP_NAME=%s; variaveis .env=%s',
    $autoloadFound ? 'encontrado' : 'ausente',
    $envFileFound ? ($dotenvLoaded ? 'carregado' : 'encontrado, mas nao carregado') : 'nao encontrado',
    $dotenvAvailable ? 'disponivel' : 'indisponivel',
    env('APP_ENV') !== null ? 'definida' : 'ausente',
    env('APP_NAME') !== null ? 'definida' : 'ausente',
    $dotenvVariableNames ? implode(', ', $dotenvVariableNames) : 'nenhuma'
));

$requestedScript = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
$configScript = realpath(__FILE__);

if ($requestedScript !== false && $configScript !== false && $requestedScript === $configScript) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "config.php: executado\n";
    echo 'Composer autoload: ' . ($autoloadFound ? 'encontrado' : 'ausente') . "\n";
    echo 'Dotenv: ' . ($dotenvAvailable ? 'disponivel' : 'indisponivel') . "\n";
    echo '.env: ' . ($envFileFound ? ($dotenvLoaded ? 'carregado' : 'encontrado, mas nao carregado') : 'nao encontrado') . "\n";
    echo 'APP_ENV: ' . (env('APP_ENV') !== null ? 'definida' : 'ausente') . "\n";
    echo 'APP_NAME: ' . (env('APP_NAME') !== null ? 'definida' : 'ausente') . "\n";
    echo 'Variaveis do .env: ' . ($dotenvVariableNames ? implode(', ', $dotenvVariableNames) : 'nenhuma') . "\n";
}