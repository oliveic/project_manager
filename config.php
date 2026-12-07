<?php

$autoloadFiles = [
    __DIR__ . '/vendor/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php',
    '/home/u348501652/packs/vendor/autoload.php',
];

$autoloadPaths = [];

foreach ($autoloadFiles as $autoloadFile) {
    if (is_file($autoloadFile)) {
        require_once $autoloadFile;
        $autoloadPaths[] = realpath($autoloadFile) ?: $autoloadFile;
        if (class_exists('Dotenv\Dotenv')) {
            break;
        }
    }
}

$autoloadFound = !empty($autoloadPaths);

$envDirectories = [
    __DIR__,
    dirname(__DIR__),
];

$dotenvVariableNames = [];
$envFileFound = false;
$envFilePath = null;
$dotenvLoaded = false;
$dotenvAvailable = class_exists('Dotenv\Dotenv');

foreach ($envDirectories as $envDirectory) {
    $candidateEnvFile = $envDirectory . '/.env';
    if (is_file($candidateEnvFile)) {
        $envFileFound = true;
        $envFilePath = realpath($candidateEnvFile) ?: $candidateEnvFile;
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
    '[config.php] carregado; autoload=%s; caminhos autoload=%s; .env=%s; caminho .env=%s; Dotenv=%s; APP_ENV=%s; APP_NAME=%s; variaveis .env=%s',
    $autoloadFound ? 'encontrado' : 'ausente',
    $autoloadPaths ? implode(', ', $autoloadPaths) : 'nenhum',
    $envFileFound ? ($dotenvLoaded ? 'carregado' : 'encontrado, mas nao carregado') : 'nao encontrado',
    $envFilePath ?: 'nao encontrado',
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
    echo 'Composer autoload: ' . ($autoloadFound ? implode(', ', $autoloadPaths) : 'ausente') . "\n";
    echo 'Dotenv: ' . ($dotenvAvailable ? 'disponivel' : 'indisponivel') . "\n";
    echo '.env: ' . ($envFileFound ? ($dotenvLoaded ? 'carregado' : 'encontrado, mas nao carregado') : 'nao encontrado') . "\n";
    echo '.env caminho: ' . ($envFilePath ?: 'nao encontrado') . "\n";
    echo 'APP_ENV: ' . (env('APP_ENV') !== null ? 'definida' : 'ausente') . "\n";
    echo 'APP_NAME: ' . (env('APP_NAME') !== null ? 'definida' : 'ausente') . "\n";
    echo 'Variaveis do .env: ' . ($dotenvVariableNames ? implode(', ', $dotenvVariableNames) : 'nenhuma') . "\n";

    foreach (['FIN_SERVER', 'FIN_USER', 'FIN_PASS', 'FIN_DB'] as $variableName) {
        $variableValue = env($variableName);
        echo $variableName . ': ' . ($variableValue !== null && $variableValue !== '' ? 'definida' : 'ausente') . "\n";
    }

    if (!isset($_GET['dbcheck']) || $_GET['dbcheck'] !== '1') {
        echo "Teste do banco: nao executado; use ?dbcheck=1\n";
    } elseif (!extension_loaded('pdo_mysql')) {
        echo "Teste do banco: falhou; extensao pdo_mysql indisponivel\n";
    } else {
        try {
            $pdo = new PDO(
                'mysql:host=' . env('FIN_SERVER') . ';dbname=' . env('FIN_DB') . ';charset=utf8mb4',
                env('FIN_USER'),
                env('FIN_PASS'),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            echo "Conexao com o banco: OK\n";
        } catch (PDOException $exception) {
            error_log('[config.php] falha na conexao FIN; SQLSTATE=' . $exception->getCode());
            echo 'Conexao com o banco: falhou (SQLSTATE ' . $exception->getCode() . ")\n";
            $pdo = null;
        }

        if ($pdo instanceof PDO) {
            try {
                $tableStatement = $pdo->query('SHOW TABLES');
                $tableCount = 0;
                while ($tableStatement->fetch(PDO::FETCH_NUM) !== false) {
                    $tableCount++;
                }
                echo 'SHOW TABLES: OK (' . $tableCount . " tabelas)\n";
            } catch (PDOException $exception) {
                error_log('[config.php] falha em SHOW TABLES; SQLSTATE=' . $exception->getCode());
                echo 'SHOW TABLES: falhou (SQLSTATE ' . $exception->getCode() . ")\n";
            }
        }
    }
}