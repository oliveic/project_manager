<?php

$autoloadFiles = [
    __DIR__ . '/vendor/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php',
    '/home/u348501652/packs/vendor/autoload.php',
];

foreach ($autoloadFiles as $autoloadFile) {
    if (is_file($autoloadFile)) {
        require_once $autoloadFile;
        break;
    }
}

$dotenvVariableNames = [];

if (class_exists('Dotenv\Dotenv')) {
    $envDirectories = [
        __DIR__,
        dirname(__DIR__),
    ];

    foreach ($envDirectories as $envDirectory) {
        if (is_file($envDirectory . '/.env')) {
            $loadedVariables = Dotenv\Dotenv::createUnsafeImmutable($envDirectory)->safeLoad();
            $dotenvVariableNames = array_keys($loadedVariables);
            break;
        }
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
echo "Log\n";
error_log(sprintf(
    '[config.php] carregado; APP_ENV=%s; APP_NAME=%s; Dotenv=%s; variaveis .env=%s',
    env('APP_ENV') !== null ? 'definida' : 'ausente',
    env('APP_NAME') !== null ? 'definida' : 'ausente',
    class_exists('Dotenv\Dotenv') ? 'disponivel' : 'indisponivel',
    $dotenvVariableNames ? implode(', ', $dotenvVariableNames) : 'nenhuma'
));