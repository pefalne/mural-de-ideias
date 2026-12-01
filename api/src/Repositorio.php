<?php

declare(strict_types=1);

namespace Mural;

use PDO;

/**
 * Todo o acesso ao banco fica aqui, com PDO puro e SQL que roda igual em PostgreSQL e SQLite.
 */
final class Repositorio
{
    public const STATUS = ['nova', 'planejada', 'em_andamento', 'feita', 'recusada'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarIdeias(?string $status, string $ordem, string $busca, ?string $votanteHash, int $limite = 100): array
    {
        $where = [];
        $parametros = ['votante' => $votanteHash ?? ''];

        if ($status !== null) {
            $where[] = 'i.status = :status';
            $parametros['status'] = $status;
        }

        if ($busca !== '') {
            $where[] = '(LOWER(i.titulo) LIKE :busca OR LOWER(i.descricao) LIKE :busca2)';
            $termo = '%' . mb_strtolower($busca) . '%';
            $parametros['busca'] = $termo;
            $parametros['busca2'] = $termo;
        }

        $ordenacao = $ordem === 'recentes' ? 'i.id DESC' : 'votos DESC, i.id DESC';

        $sql = $this->selectBase()
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . $ordenacao
            . ' LIMIT ' . max(1, min($limite, 200));

        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return array_map([$this, 'formatar'], $consulta->fetchAll());
    }

    /** @return array<string, mixed>|null */
    public function buscarIdeia(int $id, ?string $votanteHash): ?array
    {
        $consulta = $this->pdo->prepare($this->selectBase() . ' WHERE i.id = :id');
        $consulta->execute(['id' => $id, 'votante' => $votanteHash ?? '']);
        $linha = $consulta->fetch();

        return $linha ? $this->formatar($linha) : null;
    }

    /** @return array<string, mixed> */
    public function criarIdeia(string $titulo, string $descricao, string $autor): array
    {
        $agora = Banco::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO ideias (titulo, descricao, autor, status, criado_em, atualizado_em)
             VALUES (?, ?, ?, ?, ?, ?) RETURNING id'
        );
        $consulta->execute([$titulo, $descricao, $autor, 'nova', $agora, $agora]);
        $id = (int) $consulta->fetchColumn();

        return $this->buscarIdeia($id, null) ?? [];
    }

    /** Registra o voto. Retorna false se esse visitante já tinha votado. */
    public function votar(int $ideiaId, string $votanteHash): bool
    {
        $consulta = $this->pdo->prepare(
            'INSERT INTO votos (ideia_id, votante_hash, criado_em) VALUES (?, ?, ?)
             ON CONFLICT (ideia_id, votante_hash) DO NOTHING'
        );
        $consulta->execute([$ideiaId, $votanteHash, Banco::agora()]);

        return $consulta->rowCount() > 0;
    }

    public function removerVoto(int $ideiaId, string $votanteHash): void
    {
        $consulta = $this->pdo->prepare('DELETE FROM votos WHERE ideia_id = ? AND votante_hash = ?');
        $consulta->execute([$ideiaId, $votanteHash]);
    }

    /** @return list<array<string, mixed>> */
    public function listarComentarios(int $ideiaId): array
    {
        $consulta = $this->pdo->prepare(
            'SELECT id, autor, texto, do_admin, criado_em FROM comentarios WHERE ideia_id = ? ORDER BY id ASC'
        );
        $consulta->execute([$ideiaId]);

        return array_map(static fn (array $c): array => [
            'id' => (int) $c['id'],
            'autor' => (string) $c['autor'],
            'texto' => (string) $c['texto'],
            'doAdmin' => (int) $c['do_admin'] === 1,
            'criadoEm' => (string) $c['criado_em'],
        ], $consulta->fetchAll());
    }

    /** @return array<string, mixed> */
    public function comentar(int $ideiaId, string $autor, string $texto, bool $doAdmin): array
    {
        $agora = Banco::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO comentarios (ideia_id, autor, texto, do_admin, criado_em) VALUES (?, ?, ?, ?, ?) RETURNING id'
        );
        $consulta->execute([$ideiaId, $autor, $texto, $doAdmin ? 1 : 0, $agora]);

        return [
            'id' => (int) $consulta->fetchColumn(),
            'autor' => $autor,
            'texto' => $texto,
            'doAdmin' => $doAdmin,
            'criadoEm' => $agora,
        ];
    }

    public function mudarStatus(int $id, string $status): void
    {
        $agora = Banco::agora();
        $consulta = $this->pdo->prepare(
            'UPDATE ideias SET status = ?, atualizado_em = ?, concluida_em = ? WHERE id = ?'
        );
        $consulta->execute([$status, $agora, $status === 'feita' ? $agora : null, $id]);
    }

    public function excluirIdeia(int $id): void
    {
        // Apaga dependências antes, para não depender de ON DELETE CASCADE no SQLite.
        foreach (['votos', 'comentarios'] as $tabela) {
            $this->pdo->prepare("DELETE FROM {$tabela} WHERE ideia_id = ?")->execute([$id]);
        }
        $this->pdo->prepare('DELETE FROM ideias WHERE id = ?')->execute([$id]);
    }

    /** @return list<array<string, mixed>> ideias feitas, da mais recente para a mais antiga */
    public function novidades(int $limite = 50): array
    {
        $consulta = $this->pdo->prepare(
            $this->selectBase() . " WHERE i.status = 'feita' ORDER BY i.concluida_em DESC, i.id DESC LIMIT " . max(1, $limite)
        );
        $consulta->execute(['votante' => '']);

        return array_map([$this, 'formatar'], $consulta->fetchAll());
    }

    /** @return array<string, int> */
    public function contagemPorStatus(): array
    {
        $contagem = array_fill_keys(self::STATUS, 0);
        foreach ($this->pdo->query('SELECT status, COUNT(*) AS total FROM ideias GROUP BY status') as $linha) {
            $contagem[(string) $linha['status']] = (int) $linha['total'];
        }

        return $contagem;
    }

    public function contarEnvios(string $ipHash, string $desde): int
    {
        $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM envios WHERE ip_hash = ? AND criado_em >= ?');
        $consulta->execute([$ipHash, $desde]);

        return (int) $consulta->fetchColumn();
    }

    public function registrarEnvio(string $ipHash, string $tipo): void
    {
        $this->pdo->prepare('INSERT INTO envios (ip_hash, tipo, criado_em) VALUES (?, ?, ?)')
            ->execute([$ipHash, $tipo, Banco::agora()]);

        // Faxina: registros com mais de um dia não servem mais para nada.
        $this->pdo->prepare('DELETE FROM envios WHERE criado_em < ?')
            ->execute([gmdate('Y-m-d\TH:i:s\Z', time() - 86400)]);
    }

    public function totalIdeias(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM ideias')->fetchColumn();
    }

    private function selectBase(): string
    {
        return 'SELECT i.id, i.titulo, i.descricao, i.autor, i.status, i.criado_em, i.atualizado_em, i.concluida_em,
                (SELECT COUNT(*) FROM votos v WHERE v.ideia_id = i.id) AS votos,
                (SELECT COUNT(*) FROM comentarios c WHERE c.ideia_id = i.id) AS total_comentarios,
                (SELECT COUNT(*) FROM votos m WHERE m.ideia_id = i.id AND m.votante_hash = :votante) AS votei
            FROM ideias i';
    }

    /**
     * @param array<string, mixed> $linha
     * @return array<string, mixed>
     */
    private function formatar(array $linha): array
    {
        return [
            'id' => (int) $linha['id'],
            'titulo' => (string) $linha['titulo'],
            'descricao' => (string) $linha['descricao'],
            'autor' => (string) $linha['autor'],
            'status' => (string) $linha['status'],
            'votos' => (int) $linha['votos'],
            'comentarios' => (int) $linha['total_comentarios'],
            'votei' => (int) $linha['votei'] > 0,
            'criadoEm' => (string) $linha['criado_em'],
            'atualizadoEm' => (string) $linha['atualizado_em'],
            'concluidaEm' => $linha['concluida_em'] !== null ? (string) $linha['concluida_em'] : null,
        ];
    }
}
