<?php

declare(strict_types=1);

namespace Mural\Testes;

use Mural\Aplicacao;
use Mural\Banco;
use Mural\Config;
use Mural\Migrador;
use Mural\Semeador;
use Mural\Token;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * Testes das rotas da API, com SQLite em memória (um banco novo por teste).
 */
final class ApiTest extends TestCase
{
    private const SENHA = 'senha-de-teste';
    private const VISITANTE = 'visitante-teste-0001';

    private PDO $pdo;
    private App $app;

    protected function setUp(): void
    {
        $this->montar(limitePorHora: 50);
    }

    private function montar(int $limitePorHora): void
    {
        $this->pdo = Banco::conectar('sqlite::memory:');
        (new Migrador($this->pdo))->migrar();
        $config = new Config(
            databaseUrl: 'sqlite::memory:',
            adminSenha: self::SENHA,
            appSegredo: 'segredo-de-teste',
            origensCors: ['http://localhost:5173'],
            limiteEnviosPorHora: $limitePorHora,
        );
        $this->app = Aplicacao::criar($this->pdo, $config);
    }

    /**
     * @param array<string, mixed>|null $corpo
     * @param array<string, string> $cabecalhos
     */
    private function requisitar(string $metodo, string $caminho, ?array $corpo = null, array $cabecalhos = []): ResponseInterface
    {
        $url = parse_url($caminho);
        $req = (new ServerRequestFactory())->createServerRequest($metodo, $caminho, ['REMOTE_ADDR' => '203.0.113.7']);
        parse_str($url['query'] ?? '', $query);
        $req = $req->withQueryParams($query);

        if ($corpo !== null) {
            $req = $req
                ->withHeader('Content-Type', 'application/json')
                ->withBody((new StreamFactory())->createStream((string) json_encode($corpo)));
        }
        foreach ($cabecalhos as $nome => $valor) {
            $req = $req->withHeader($nome, $valor);
        }

        return $this->app->handle($req);
    }

    /** @return array<string, mixed> */
    private function json(ResponseInterface $resposta): array
    {
        return (array) json_decode((string) $resposta->getBody(), true);
    }

    private function criarIdeia(string $titulo = 'Exportar dados em CSV'): int
    {
        $resposta = $this->requisitar('POST', '/api/ideias', ['titulo' => $titulo, 'descricao' => 'Descrição de teste', 'autor' => 'Ana']);
        self::assertSame(201, $resposta->getStatusCode());

        return (int) $this->json($resposta)['ideia']['id'];
    }

    private function tokenAdmin(): string
    {
        $resposta = $this->requisitar('POST', '/api/admin/login', ['senha' => self::SENHA]);
        self::assertSame(200, $resposta->getStatusCode());

        return (string) $this->json($resposta)['token'];
    }

    public function testSaudeResponde(): void
    {
        $resposta = $this->requisitar('GET', '/api/saude');
        self::assertSame(200, $resposta->getStatusCode());
        self::assertSame(['ok' => true], $this->json($resposta));
    }

    public function testListarComDadosDeExemplo(): void
    {
        self::assertSame(8, Semeador::semear($this->pdo));
        self::assertSame(0, Semeador::semear($this->pdo), 'semear de novo não deve duplicar');

        $dados = $this->json($this->requisitar('GET', '/api/ideias'));
        self::assertCount(8, $dados['ideias']);
        $votos = array_column($dados['ideias'], 'votos');
        $ordenados = $votos;
        rsort($ordenados);
        self::assertSame($ordenados, $votos, 'padrão é ordenar por mais votadas');
        self::assertSame(2, $dados['contagem']['feita']);
    }

    public function testListarFiltraPorStatusEBusca(): void
    {
        Semeador::semear($this->pdo);

        $feitas = $this->json($this->requisitar('GET', '/api/ideias?status=feita'))['ideias'];
        self::assertCount(2, $feitas);
        self::assertSame(['feita'], array_values(array_unique(array_column($feitas, 'status'))));

        $busca = $this->json($this->requisitar('GET', '/api/ideias?busca=SLACK'))['ideias'];
        self::assertCount(1, $busca);
        self::assertSame('Integração com o Slack', $busca[0]['titulo']);

        $recentes = $this->json($this->requisitar('GET', '/api/ideias?ordem=recentes'))['ideias'];
        self::assertSame('Login com Google', $recentes[0]['titulo']);
    }

    public function testCriarIdeia(): void
    {
        $resposta = $this->requisitar('POST', '/api/ideias', [
            'titulo' => '  Modo apresentação  ',
            'descricao' => "Tela cheia\npara reuniões",
            'autor' => 'Bia',
        ]);

        self::assertSame(201, $resposta->getStatusCode());
        $ideia = $this->json($resposta)['ideia'];
        self::assertSame('Modo apresentação', $ideia['titulo']);
        self::assertSame('nova', $ideia['status']);
        self::assertSame(0, $ideia['votos']);
    }

    public function testCriarIdeiaValidaTamanho(): void
    {
        $curto = $this->requisitar('POST', '/api/ideias', ['titulo' => 'oi']);
        self::assertSame(422, $curto->getStatusCode());
        self::assertArrayHasKey('titulo', $this->json($curto)['campos']);

        $longo = $this->requisitar('POST', '/api/ideias', ['titulo' => 'Título ok', 'descricao' => str_repeat('a', 2001)]);
        self::assertSame(422, $longo->getStatusCode());
        self::assertArrayHasKey('descricao', $this->json($longo)['campos']);
    }

    public function testSaidaEscapaHtml(): void
    {
        $this->criarIdeia('<script>alert(1)</script>');
        $corpo = (string) $this->requisitar('GET', '/api/ideias')->getBody();

        self::assertStringNotContainsString('<script>', $corpo);
        // O "<" sai como sequência unicode escapada, segura até dentro de HTML.
        self::assertStringContainsString(trim((string) json_encode('<script>', JSON_HEX_TAG), '"'), $corpo);
    }

    public function testVotarDuasVezesNaoDuplica(): void
    {
        $id = $this->criarIdeia();
        $cabecalho = ['X-Visitante' => self::VISITANTE];

        $primeiro = $this->json($this->requisitar('POST', "/api/ideias/{$id}/votos", null, $cabecalho));
        $segundo = $this->json($this->requisitar('POST', "/api/ideias/{$id}/votos", null, $cabecalho));

        self::assertSame(['votos' => 1, 'votei' => true], $primeiro);
        self::assertSame(['votos' => 1, 'votei' => true], $segundo);

        $outro = $this->json($this->requisitar('POST', "/api/ideias/{$id}/votos", null, ['X-Visitante' => 'outro-visitante-02']));
        self::assertSame(2, $outro['votos']);

        $ideia = $this->json($this->requisitar('GET', "/api/ideias/{$id}", null, $cabecalho))['ideia'];
        self::assertSame(2, $ideia['votos']);
        self::assertTrue($ideia['votei']);
    }

    public function testRemoverVoto(): void
    {
        $id = $this->criarIdeia();
        $cabecalho = ['X-Visitante' => self::VISITANTE];
        $this->requisitar('POST', "/api/ideias/{$id}/votos", null, $cabecalho);

        $dados = $this->json($this->requisitar('DELETE', "/api/ideias/{$id}/votos", null, $cabecalho));
        self::assertSame(['votos' => 0, 'votei' => false], $dados);
    }

    public function testVotarSemVisitanteERecusado(): void
    {
        $id = $this->criarIdeia();
        self::assertSame(400, $this->requisitar('POST', "/api/ideias/{$id}/votos")->getStatusCode());
        self::assertSame(404, $this->requisitar('POST', '/api/ideias/999/votos', null, ['X-Visitante' => self::VISITANTE])->getStatusCode());
    }

    public function testComentarEListarComentarios(): void
    {
        $id = $this->criarIdeia();
        $resposta = $this->requisitar('POST', "/api/ideias/{$id}/comentarios", ['texto' => 'Apoio demais!', 'autor' => 'Leo']);
        self::assertSame(201, $resposta->getStatusCode());

        $dados = $this->json($this->requisitar('GET', "/api/ideias/{$id}"));
        self::assertSame(1, $dados['ideia']['comentarios']);
        self::assertSame('Apoio demais!', $dados['comentarios'][0]['texto']);
        self::assertFalse($dados['comentarios'][0]['doAdmin']);
    }

    public function testLoginErradoERecusado(): void
    {
        $resposta = $this->requisitar('POST', '/api/admin/login', ['senha' => 'chute']);
        self::assertSame(401, $resposta->getStatusCode());
        self::assertArrayNotHasKey('token', $this->json($resposta));

        self::assertSame(401, $this->requisitar('POST', '/api/admin/login', [])->getStatusCode());
    }

    public function testAdminMudaStatusEVaiParaNovidades(): void
    {
        $id = $this->criarIdeia();
        $token = $this->tokenAdmin();

        $resposta = $this->requisitar('PATCH', "/api/admin/ideias/{$id}", ['status' => 'feita'], ['Authorization' => "Bearer {$token}"]);
        self::assertSame(200, $resposta->getStatusCode());
        $ideia = $this->json($resposta)['ideia'];
        self::assertSame('feita', $ideia['status']);
        self::assertNotNull($ideia['concluidaEm']);

        $novidades = $this->json($this->requisitar('GET', '/api/novidades'))['novidades'];
        self::assertSame([$id], array_column($novidades, 'id'));
    }

    public function testAdminRecusaStatusInvalido(): void
    {
        $id = $this->criarIdeia();
        $resposta = $this->requisitar('PATCH', "/api/admin/ideias/{$id}", ['status' => 'qualquer'], ['Authorization' => 'Bearer ' . $this->tokenAdmin()]);
        self::assertSame(422, $resposta->getStatusCode());
    }

    public function testRotasDeAdminExigemTokenValido(): void
    {
        $id = $this->criarIdeia();

        self::assertSame(401, $this->requisitar('PATCH', "/api/admin/ideias/{$id}", ['status' => 'feita'])->getStatusCode());

        $forjado = (new Token('outro-segredo'))->emitir(3600);
        self::assertSame(401, $this->requisitar('PATCH', "/api/admin/ideias/{$id}", ['status' => 'feita'], ['Authorization' => "Bearer {$forjado}"])->getStatusCode());

        $expirado = (new Token('segredo-de-teste'))->emitir(60, time() - 3600);
        self::assertSame(401, $this->requisitar('GET', '/api/admin/sessao', null, ['Authorization' => "Bearer {$expirado}"])->getStatusCode());

        $ideia = $this->json($this->requisitar('GET', "/api/ideias/{$id}"))['ideia'];
        self::assertSame('nova', $ideia['status']);
    }

    public function testAdminExcluiIdeia(): void
    {
        $id = $this->criarIdeia();
        $this->requisitar('POST', "/api/ideias/{$id}/votos", null, ['X-Visitante' => self::VISITANTE]);

        $resposta = $this->requisitar('DELETE', "/api/admin/ideias/{$id}", null, ['Authorization' => 'Bearer ' . $this->tokenAdmin()]);
        self::assertSame(204, $resposta->getStatusCode());
        self::assertSame(404, $this->requisitar('GET', "/api/ideias/{$id}")->getStatusCode());
    }

    public function testLimiteDeEnviosPorIp(): void
    {
        $this->montar(limitePorHora: 2);

        $this->criarIdeia('Primeira ideia');
        $this->criarIdeia('Segunda ideia');
        $terceira = $this->requisitar('POST', '/api/ideias', ['titulo' => 'Terceira ideia']);

        self::assertSame(429, $terceira->getStatusCode());
    }

    public function testCorsRespondePreflight(): void
    {
        $resposta = $this->requisitar('OPTIONS', '/api/ideias', null, ['Origin' => 'http://localhost:5173']);
        self::assertSame(204, $resposta->getStatusCode());
        self::assertSame('http://localhost:5173', $resposta->getHeaderLine('Access-Control-Allow-Origin'));

        $estranho = $this->requisitar('GET', '/api/saude', null, ['Origin' => 'https://site-estranho.example']);
        self::assertSame('', $estranho->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function testRotaInexistenteDevolveJson404(): void
    {
        $resposta = $this->requisitar('GET', '/api/nao-existe');
        self::assertSame(404, $resposta->getStatusCode());
        self::assertSame('Rota não encontrada.', $this->json($resposta)['erro']);
    }
}
