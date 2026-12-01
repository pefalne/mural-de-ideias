<?php

declare(strict_types=1);

namespace Mural;

use PDO;

/**
 * Aplica os arquivos .sql da pasta migracoes/ em ordem, uma única vez cada.
 * A única diferença tratada entre PostgreSQL e SQLite é o tipo da chave primária.
 */
final class Migrador
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $pasta = __DIR__ . '/../migracoes',
    ) {
    }

    /** @return list<string> nomes das migrações aplicadas nesta execução */
    public function migrar(): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migracoes (nome VARCHAR(200) PRIMARY KEY, aplicada_em VARCHAR(32) NOT NULL)'
        );

        $feitas = $this->pdo->query('SELECT nome FROM migracoes')->fetchAll(PDO::FETCH_COLUMN);
        $arquivos = glob(rtrim($this->pasta, '/') . '/*.sql') ?: [];
        sort($arquivos);

        $aplicadas = [];
        foreach ($arquivos as $arquivo) {
            $nome = basename($arquivo);
            if (in_array($nome, $feitas, true)) {
                continue;
            }

            $sql = $this->adaptar((string) file_get_contents($arquivo));

            $this->pdo->beginTransaction();
            try {
                foreach ($this->separarComandos($sql) as $comando) {
                    $this->pdo->exec($comando);
                }
                $registro = $this->pdo->prepare('INSERT INTO migracoes (nome, aplicada_em) VALUES (?, ?)');
                $registro->execute([$nome, Banco::agora()]);
                $this->pdo->commit();
            } catch (\Throwable $erro) {
                $this->pdo->rollBack();
                throw $erro;
            }
            $aplicadas[] = $nome;
        }

        return $aplicadas;
    }

    private function adaptar(string $sql): string
    {
        $id = Banco::driver($this->pdo) === 'pgsql'
            ? 'SERIAL PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        return str_replace('{{ID}}', $id, $sql);
    }

    /** @return list<string> */
    private function separarComandos(string $sql): array
    {
        $semComentarios = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        return array_values(array_filter(array_map('trim', explode(';', $semComentarios))));
    }
}
