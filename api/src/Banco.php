<?php

declare(strict_types=1);

namespace Mural;

use PDO;
use RuntimeException;

/**
 * Cria a conexão PDO a partir de DATABASE_URL.
 *
 * Formatos aceitos:
 *   postgres://usuario:senha@host:5432/banco?sslmode=require   (PostgreSQL, ex.: Neon)
 *   postgresql://...                                              (idem)
 *   sqlite:/caminho/para/arquivo.sqlite                           (SQLite em arquivo)
 *   sqlite::memory:                                               (SQLite em memória, testes)
 */
final class Banco
{
    public static function conectar(string $url): PDO
    {
        $opcoes = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (str_starts_with($url, 'sqlite:')) {
            $caminho = substr($url, strlen('sqlite:'));
            if ($caminho !== ':memory:') {
                $pasta = dirname($caminho);
                if (!is_dir($pasta)) {
                    mkdir($pasta, 0775, true);
                }
            }
            $pdo = new PDO('sqlite:' . $caminho, null, null, $opcoes);
            $pdo->exec('PRAGMA foreign_keys = ON');
            return $pdo;
        }

        $partes = parse_url($url);
        if ($partes === false || !in_array($partes['scheme'] ?? '', ['postgres', 'postgresql'], true)) {
            throw new RuntimeException('DATABASE_URL inválida: use postgres://... ou sqlite:...');
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $partes['host'] ?? 'localhost',
            $partes['port'] ?? 5432,
            ltrim($partes['path'] ?? '/postgres', '/')
        );

        // Parâmetros extras da URL (sslmode, options...) viram parte do DSN.
        parse_str($partes['query'] ?? '', $extras);
        foreach ($extras as $chave => $valor) {
            if (is_string($valor) && preg_match('/^[a-z_]+$/', (string) $chave)) {
                $dsn .= ';' . $chave . '=' . $valor;
            }
        }

        return new PDO(
            $dsn,
            isset($partes['user']) ? urldecode($partes['user']) : null,
            isset($partes['pass']) ? urldecode($partes['pass']) : null,
            $opcoes
        );
    }

    public static function driver(PDO $pdo): string
    {
        return (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    /** Data/hora atual em UTC, no formato ISO 8601 usado em todo o banco. */
    public static function agora(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z');
    }
}
