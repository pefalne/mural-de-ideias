<?php

declare(strict_types=1);

use Mural\Aplicacao;
use Mural\Banco;
use Mural\Config;

require __DIR__ . '/../vendor/autoload.php';

// Servidor embutido do PHP: entrega arquivos estáticos que existirem em public/.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$config = Config::doAmbiente();
Aplicacao::criar(Banco::conectar($config->databaseUrl), $config)->run();
