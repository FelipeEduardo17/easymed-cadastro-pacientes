<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

$schema = file_get_contents(dirname(__DIR__) . '/database/schema.mysql.sql');

if ($schema === false) {
    fwrite(STDERR, "[init-db] Arquivo database/schema.mysql.sql não encontrado." . PHP_EOL);
    exit(1);
}

Connection::createMysql(
    Config::dbHost(),
    Config::dbPort(),
    Config::dbName(),
    Config::dbUser(),
    Config::dbPass(),
)->exec($schema);

fwrite(STDOUT, sprintf("[init-db] Banco pronto em %s/%s%s", Config::dbHost(), Config::dbName(), PHP_EOL));