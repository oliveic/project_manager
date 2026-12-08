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

    if (isset($_GET['dbcheck']) && $_GET['dbcheck'] === '1') {
        $databaseConfig = [
            'server' => env('FIN_SERVER'),
            'database' => env('FIN_DB'),
            'username' => env('FIN_USER'),
            'password' => env('FIN_PASS'),
        ];

        if (in_array(null, $databaseConfig, true) || in_array('', $databaseConfig, true)) {
            http_response_code(500);
            echo "Teste do banco: falhou; variaveis FIN incompletas\n";
        } elseif (!extension_loaded('pdo_mysql')) {
            http_response_code(500);
            echo "Teste do banco: falhou; extensao pdo_mysql indisponivel\n";
        } else {
            try {
                $pdo = new PDO(
                    'mysql:host=' . $databaseConfig['server'] . ';dbname=' . $databaseConfig['database'] . ';charset=utf8mb4',
                    $databaseConfig['username'],
                    $databaseConfig['password'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $count = $pdo->query('SELECT COUNT(*) FROM `contas`')->fetchColumn();
                echo 'Teste do banco: conexao OK; contas=' . $count . "\n";
            } catch (PDOException $exception) {
                http_response_code(500);
                error_log('[config.php] falha no teste do banco FIN; SQLSTATE=' . $exception->getCode());
                echo 'Teste do banco: falhou; SQLSTATE=' . $exception->getCode() . "\n";
            }
        }
    } else {
        echo "Teste do banco: nao executado; use ?dbcheck=1\n";
    }
}
