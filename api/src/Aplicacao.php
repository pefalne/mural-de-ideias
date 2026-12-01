<?php

declare(strict_types=1);

namespace Mural;

use PDO;
use Psr\Http\Message\ResponseInterface as Resposta;
use Psr\Http\Message\ServerRequestInterface as Requisicao;
use Psr\Http\Server\RequestHandlerInterface as Proximo;
use Slim\App;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Factory\AppFactory;
use Slim\Routing\RouteCollectorProxy;
use Throwable;

/**
 * Monta a aplicação Slim com todas as rotas da API.
 */
final class Aplicacao
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    public static function criar(PDO $pdo, Config $config): App
    {
        $app = AppFactory::create();
        $repo = new Repositorio($pdo);
        $token = new Token($config->appSegredo);

        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();

        $erros = $app->addErrorMiddleware(false, false, false);
        $erros->setDefaultErrorHandler(
            static function (Requisicao $req, Throwable $erro) use ($app): Resposta {
                $resposta = $app->getResponseFactory()->createResponse();
                if ($erro instanceof HttpNotFoundException) {
                    return self::json($resposta, ['erro' => 'Rota não encontrada.'], 404);
                }
                if ($erro instanceof HttpMethodNotAllowedException) {
                    return self::json($resposta, ['erro' => 'Método não permitido.'], 405);
                }
                if ($erro instanceof HttpException) {
                    return self::json($resposta, ['erro' => $erro->getMessage()], $erro->getCode());
                }
                error_log('[mural] ' . $erro);
                return self::json($resposta, ['erro' => 'Erro interno. Tente de novo em instantes.'], 500);
            }
        );

        // CORS: adicionado por último para envolver tudo, inclusive respostas de erro.
        $app->add(static function (Requisicao $req, Proximo $proximo) use ($app, $config): Resposta {
            $resposta = $req->getMethod() === 'OPTIONS'
                ? $app->getResponseFactory()->createResponse(204)
                : $proximo->handle($req);

            $origem = $req->getHeaderLine('Origin');
            if (in_array('*', $config->origensCors, true)) {
                $resposta = $resposta->withHeader('Access-Control-Allow-Origin', '*');
            } elseif ($origem !== '' && in_array($origem, $config->origensCors, true)) {
                $resposta = $resposta->withHeader('Access-Control-Allow-Origin', $origem)->withAddedHeader('Vary', 'Origin');
            }

            return $resposta
                ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Visitante')
                ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PATCH, DELETE, OPTIONS')
                ->withHeader('Access-Control-Max-Age', '600');
        });

        $hashVisitante = static function (Requisicao $req) use ($config): ?string {
            $id = $req->getHeaderLine('X-Visitante');
            if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id)) {
                return null;
            }
            return hash('sha256', $config->appSegredo . '|visitante|' . $id);
        };

        $limiteExcedido = static function (Requisicao $req, string $tipo) use ($repo, $config): bool {
            $ip = (string) ($req->getServerParams()['REMOTE_ADDR'] ?? 'desconhecido');
            $ipHash = hash('sha256', $config->appSegredo . '|ip|' . $ip);
            $umaHoraAtras = gmdate('Y-m-d\TH:i:s\Z', time() - 3600);
            if ($repo->contarEnvios($ipHash, $umaHoraAtras) >= $config->limiteEnviosPorHora) {
                return true;
            }
            $repo->registrarEnvio($ipHash, $tipo);
            return false;
        };

        $ehAdmin = static function (Requisicao $req) use ($token): bool {
            $cabecalho = $req->getHeaderLine('Authorization');
            return str_starts_with($cabecalho, 'Bearer ') && $token->valido(substr($cabecalho, 7));
        };

        $app->group('/api', function (RouteCollectorProxy $api) use ($repo, $config, $token, $hashVisitante, $limiteExcedido, $ehAdmin): void {
            $api->get('/saude', static fn (Requisicao $req, Resposta $res): Resposta => self::json($res, ['ok' => true]));

            $api->get('/ideias', static function (Requisicao $req, Resposta $res) use ($repo, $hashVisitante): Resposta {
                $q = $req->getQueryParams();
                $status = isset($q['status']) && in_array($q['status'], Repositorio::STATUS, true) ? (string) $q['status'] : null;
                $ordem = ($q['ordem'] ?? '') === 'recentes' ? 'recentes' : 'votos';
                $busca = mb_substr(Validacao::limpar((string) ($q['busca'] ?? '')), 0, 80);

                return self::json($res, [
                    'ideias' => $repo->listarIdeias($status, $ordem, $busca, $hashVisitante($req)),
                    'contagem' => $repo->contagemPorStatus(),
                ]);
            });

            $api->post('/ideias', static function (Requisicao $req, Resposta $res) use ($repo, $limiteExcedido): Resposta {
                $dados = (array) ($req->getParsedBody() ?? []);
                $titulo = Validacao::limpar((string) ($dados['titulo'] ?? ''));
                $descricao = Validacao::limpar((string) ($dados['descricao'] ?? ''), true);
                $autor = Validacao::limpar((string) ($dados['autor'] ?? ''));

                $problemas = Validacao::ideia($titulo, $descricao, $autor);
                if ($problemas !== []) {
                    return self::json($res, ['erro' => 'Confira os campos.', 'campos' => $problemas], 422);
                }
                if ($limiteExcedido($req, 'ideia')) {
                    return self::json($res, ['erro' => 'Muitos envios em pouco tempo. Espere um pouco e tente de novo.'], 429);
                }

                return self::json($res, ['ideia' => $repo->criarIdeia($titulo, $descricao, $autor)], 201);
            });

            $api->get('/ideias/{id:[0-9]+}', static function (Requisicao $req, Resposta $res, array $args) use ($repo, $hashVisitante): Resposta {
                $ideia = $repo->buscarIdeia((int) $args['id'], $hashVisitante($req));
                if ($ideia === null) {
                    return self::json($res, ['erro' => 'Ideia não encontrada.'], 404);
                }
                return self::json($res, ['ideia' => $ideia, 'comentarios' => $repo->listarComentarios($ideia['id'])]);
            });

            $votar = static function (bool $remover) use ($repo, $hashVisitante) {
                return static function (Requisicao $req, Resposta $res, array $args) use ($repo, $hashVisitante, $remover): Resposta {
                    $hash = $hashVisitante($req);
                    if ($hash === null) {
                        return self::json($res, ['erro' => 'Identificador do visitante ausente ou inválido.'], 400);
                    }
                    $id = (int) $args['id'];
                    if ($repo->buscarIdeia($id, null) === null) {
                        return self::json($res, ['erro' => 'Ideia não encontrada.'], 404);
                    }
                    $remover ? $repo->removerVoto($id, $hash) : $repo->votar($id, $hash);
                    $ideia = $repo->buscarIdeia($id, $hash);

                    return self::json($res, ['votos' => $ideia['votos'] ?? 0, 'votei' => $ideia['votei'] ?? false]);
                };
            };
            $api->post('/ideias/{id:[0-9]+}/votos', $votar(false));
            $api->delete('/ideias/{id:[0-9]+}/votos', $votar(true));

            $api->post('/ideias/{id:[0-9]+}/comentarios', static function (Requisicao $req, Resposta $res, array $args) use ($repo, $limiteExcedido, $ehAdmin): Resposta {
                $id = (int) $args['id'];
                if ($repo->buscarIdeia($id, null) === null) {
                    return self::json($res, ['erro' => 'Ideia não encontrada.'], 404);
                }
                $dados = (array) ($req->getParsedBody() ?? []);
                $texto = Validacao::limpar((string) ($dados['texto'] ?? ''), true);
                $autor = Validacao::limpar((string) ($dados['autor'] ?? ''));

                $problemas = Validacao::comentario($texto, $autor);
                if ($problemas !== []) {
                    return self::json($res, ['erro' => 'Confira os campos.', 'campos' => $problemas], 422);
                }
                $admin = $ehAdmin($req);
                if (!$admin && $limiteExcedido($req, 'comentario')) {
                    return self::json($res, ['erro' => 'Muitos envios em pouco tempo. Espere um pouco e tente de novo.'], 429);
                }

                return self::json($res, ['comentario' => $repo->comentar($id, $admin && $autor === '' ? 'Equipe' : $autor, $texto, $admin)], 201);
            });

            $api->get('/novidades', static fn (Requisicao $req, Resposta $res): Resposta => self::json($res, ['novidades' => $repo->novidades()]));

            $api->post('/admin/login', static function (Requisicao $req, Resposta $res) use ($config, $token): Resposta {
                $senha = (string) (((array) ($req->getParsedBody() ?? []))['senha'] ?? '');
                if ($config->adminSenha === '') {
                    return self::json($res, ['erro' => 'Login do administrador desativado: defina ADMIN_SENHA.'], 503);
                }
                if ($senha === '' || !hash_equals($config->adminSenha, $senha)) {
                    usleep(300_000); // atrasa um pouco tentativas de adivinhação
                    return self::json($res, ['erro' => 'Senha incorreta.'], 401);
                }
                return self::json($res, [
                    'token' => $token->emitir($config->duracaoSessaoSegundos),
                    'expiraEm' => time() + $config->duracaoSessaoSegundos,
                ]);
            });

            $api->group('/admin', function (RouteCollectorProxy $admin) use ($repo): void {
                $admin->get('/sessao', static fn (Requisicao $req, Resposta $res): Resposta => self::json($res, ['ok' => true]));

                $admin->patch('/ideias/{id:[0-9]+}', static function (Requisicao $req, Resposta $res, array $args) use ($repo): Resposta {
                    $id = (int) $args['id'];
                    $status = (string) (((array) ($req->getParsedBody() ?? []))['status'] ?? '');
                    if (!in_array($status, Repositorio::STATUS, true)) {
                        return self::json($res, ['erro' => 'Status inválido.', 'permitidos' => Repositorio::STATUS], 422);
                    }
                    if ($repo->buscarIdeia($id, null) === null) {
                        return self::json($res, ['erro' => 'Ideia não encontrada.'], 404);
                    }
                    $repo->mudarStatus($id, $status);
                    return self::json($res, ['ideia' => $repo->buscarIdeia($id, null)]);
                });

                $admin->delete('/ideias/{id:[0-9]+}', static function (Requisicao $req, Resposta $res, array $args) use ($repo): Resposta {
                    $repo->excluirIdeia((int) $args['id']);
                    return $res->withStatus(204);
                });
            })->add(static function (Requisicao $req, Proximo $proximo) use ($ehAdmin): Resposta {
                if (!$ehAdmin($req)) {
                    return self::json(new \Slim\Psr7\Response(), ['erro' => 'Sessão inválida ou expirada. Entre de novo.'], 401);
                }
                return $proximo->handle($req);
            });
        });

        return $app;
    }

    /** @param array<string, mixed> $dados */
    public static function json(Resposta $resposta, array $dados, int $status = 200): Resposta
    {
        $resposta->getBody()->write((string) json_encode($dados, self::JSON_FLAGS));

        return $resposta
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
