<?php

declare(strict_types=1);

/**
 * Aplica as migrações pendentes.
 * Uso: php bin/migrar.php [--semear]
 *   --semear  insere as ideias de exemplo se o banco estiver vazio
 */

use Mural\Banco;
use Mural\Config;
use Mural\Migrador;
use Mural\Semeador;

require __DIR__ . '/../vendor/autoload.php';

$config = Config::doAmbiente();

// O banco pode demorar alguns segundos para aceitar conexões (ex.: Docker subindo).
$pdo = null;
for ($tentativa = 1; $tentativa <= 15; $tentativa++) {
    try {
        $pdo = Banco::conectar($config->databaseUrl);
        break;
    } catch (PDOException $erro) {
        fwrite(STDERR, "Banco indisponível (tentativa {$tentativa}/15): {$erro->getMessage()}\n");
        sleep(2);
    }
}
if ($pdo === null) {
    fwrite(STDERR, "Não foi possível conectar ao banco.\n");
    exit(1);
}

$aplicadas = (new Migrador($pdo))->migrar();
echo $aplicadas === []
    ? "Nenhuma migração pendente.\n"
    : 'Migrações aplicadas: ' . implode(', ', $aplicadas) . "\n";

if (in_array('--semear', $argv, true)) {
    $total = Semeador::semear($pdo);
    echo $total > 0 ? "{$total} ideias de exemplo inseridas.\n" : "Banco já tem ideias; exemplos não inseridos.\n";
}
