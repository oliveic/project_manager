<?php

// /home/u348501652/packs/vendor

require_once '/home/u348501652/packs/vendor/autoload.php';

Dotenv\Dotenv::createUnsafeImmutable(__DIR__ . '/../')->load();

echo getenv('APP_ENV');
echo $_ENV['APP_NAME'];