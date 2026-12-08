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

    $dbCheck = isset($_GET['dbcheck']) && is_string($_GET['dbcheck'])
        ? strtoupper($_GET['dbcheck'])
        : '';
    $databaseProfile = $dbCheck === '1' ? 'FIN' : $dbCheck;

    if (in_array($databaseProfile, ['FIN', 'MPS', 'PROJ'], true)) {
        $databaseConfig = [
            'server' => env($databaseProfile . '_SERVER'),
            'database' => env($databaseProfile . '_DB'),
            'username' => env($databaseProfile . '_USER'),
            'password' => env($databaseProfile . '_PASS'),
        ];

        if (in_array(null, $databaseConfig, true) || in_array('', $databaseConfig, true)) {
            http_response_code(500);
            echo 'Teste do banco ' . $databaseProfile . ": falhou; variaveis incompletas\n";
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

                if ($databaseProfile === 'FIN') {
                    $count = $pdo->query('SELECT COUNT(*) FROM `contas`')->fetchColumn();
                    echo 'Teste do banco FIN: conexao OK; contas=' . $count . "\n";
                } elseif ($databaseProfile === 'MPS') {
                    $count = $pdo->query('SELECT COUNT(*) FROM `pf`')->fetchColumn();
                    echo 'Teste do banco MPS: conexao OK; pf=' . $count . "\n";
                } else {
                    $count = $pdo->query('SELECT COUNT(*) FROM `projetos`')->fetchColumn();
                    echo 'Teste do banco PROJ: conexao OK; projetos=' . $count . "\n";
                }
            } catch (PDOException $exception) {
                http_response_code(500);
                error_log('[config.php] falha no teste do banco ' . $databaseProfile . '; SQLSTATE=' . $exception->getCode());
                echo 'Teste do banco ' . $databaseProfile . ': falhou; SQLSTATE=' . $exception->getCode() . "\n";
            }
        }
    } else {
        echo "Teste do banco: nao executado; use ?dbcheck=FIN, ?dbcheck=MPS ou ?dbcheck=PROJ\n";
    }
}
