<?php

declare(strict_types=1);

namespace Mural;

use PDO;

/**
 * Dados de exemplo (fictícios) para a tela não começar vazia.
 * Só roda se o banco ainda não tiver nenhuma ideia.
 */
final class Semeador
{
    private const IDEIAS = [
        ['Modo escuro automático', 'Seguir o tema do sistema operacional, sem precisar trocar na mão toda vez.', 'Marina', 'feita', 42, ['Usei hoje à noite, ficou ótimo!']],
        ['Exportar relatórios em CSV', 'Poder baixar a lista filtrada para abrir na planilha e montar meus próprios gráficos.', 'Carlos R.', 'em_andamento', 37, ['Seria ótimo ter também em XLSX.', 'CSV já resolve 90% dos casos.']],
        ['Atalhos de teclado', 'N para nova ideia, / para buscar, J e K para navegar. Quem usa o dia todo agradece.', 'Lia', 'planejada', 29, []],
        ['Notificação quando a ideia mudar de status', 'Um e-mail simples avisando que a ideia que votei entrou em andamento ou foi lançada.', 'Thiago', 'planejada', 51, ['Com opção de desligar, por favor.']],
        ['Aplicativo para celular', 'Uma versão instalável (PWA) para acompanhar as ideias pelo celular.', '', 'nova', 18, []],
        ['Integração com o Slack', 'Postar num canal sempre que chegar uma ideia nova ou alguém comentar.', 'Equipe Suporte', 'nova', 12, []],
        ['Busca com filtro por data', 'Achar ideias enviadas num período específico, tipo "último mês".', 'Ana Paula', 'feita', 23, []],
        ['Login com Google', 'Entrar com a conta Google para não precisar criar senha nova.', 'Rafa', 'recusada', 9, ['Por enquanto o mural segue anônimo para votar, sem cadastro.']],
    ];

    public static function semear(PDO $pdo): int
    {
        $repo = new Repositorio($pdo);
        if ($repo->totalIdeias() > 0) {
            return 0;
        }

        $diaBase = time() - 40 * 86400;
        foreach (self::IDEIAS as $i => [$titulo, $descricao, $autor, $status, $votos, $comentarios]) {
            $ideia = $repo->criarIdeia($titulo, $descricao, $autor);
            $id = (int) $ideia['id'];
            $quando = gmdate('Y-m-d\TH:i:s\Z', $diaBase + $i * 4 * 86400);
            $concluida = $status === 'feita' ? gmdate('Y-m-d\TH:i:s\Z', $diaBase + ($i * 4 + 3) * 86400) : null;
            $pdo->prepare('UPDATE ideias SET status = ?, criado_em = ?, atualizado_em = ?, concluida_em = ? WHERE id = ?')
                ->execute([$status, $quando, $quando, $concluida, $id]);

            for ($v = 0; $v < $votos; $v++) {
                $repo->votar($id, hash('sha256', 'semente|' . $id . '|' . $v));
            }
            foreach ($comentarios as $c => $texto) {
                $repo->comentar($id, $c === 0 && $status === 'recusada' ? 'Equipe' : 'Visitante', $texto, $status === 'recusada');
            }
        }

        return count(self::IDEIAS);
    }
}
