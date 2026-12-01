<?php

declare(strict_types=1);

namespace Mural;

/**
 * Configuração lida das variáveis de ambiente, com padrões seguros para desenvolvimento.
 */
final class Config
{
    /**
     * @param list<string> $origensCors
     */
    public function __construct(
        public readonly string $databaseUrl,
        public readonly string $adminSenha,
        public readonly string $appSegredo,
        public readonly array $origensCors,
        public readonly int $limiteEnviosPorHora = 10,
        public readonly int $duracaoSessaoSegundos = 43200,
    ) {
    }

    public static function doAmbiente(): self
    {
        $ler = static function (string $nome, string $padrao = ''): string {
            $valor = getenv($nome);
            return ($valor === false || $valor === '') ? $padrao : $valor;
        };

        $origens = array_values(array_filter(array_map(
            'trim',
            explode(',', $ler('CORS_ORIGENS', '*'))
        )));

        return new self(
            databaseUrl: $ler('DATABASE_URL', 'sqlite:' . dirname(__DIR__) . '/var/mural.sqlite'),
            adminSenha: $ler('ADMIN_SENHA'),
            appSegredo: $ler('APP_SEGREDO', 'troque-este-segredo-em-producao'),
            origensCors: $origens === [] ? ['*'] : $origens,
            limiteEnviosPorHora: (int) $ler('LIMITE_ENVIOS_HORA', '10'),
            duracaoSessaoSegundos: (int) $ler('SESSAO_SEGUNDOS', '43200'),
        );
    }
}
