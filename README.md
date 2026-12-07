# Mural de Ideias

[![CI](https://img.shields.io/github/actions/workflow/status/pefalne/mural-de-ideias/ci.yml?branch=main&label=CI)](https://github.com/pefalne/mural-de-ideias/actions/workflows/ci.yml) [![CodeQL](https://img.shields.io/github/actions/workflow/status/pefalne/mural-de-ideias/codeql.yml?branch=main&label=CodeQL)](https://github.com/pefalne/mural-de-ideias/actions/workflows/codeql.yml) ![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4) ![Vue 3](https://img.shields.io/badge/Vue-3-42b883) [![Licença MIT](https://img.shields.io/badge/licen%C3%A7a-MIT-blue)](LICENSE)

**No ar:** https://muraldeideias.vercel.app (API em https://mural-de-ideias-api.vercel.app/api/saude, banco Postgres na Neon).

Quadro público de sugestões para o seu produto, no estilo Canny ou Fider, só que seu e hospedado onde você quiser.

Visitantes mandam ideias, votam e comentam sem precisar criar conta. O administrador muda o status de cada ideia (nova, planejada, em andamento, feita, recusada), e o que fica pronto aparece sozinho na página de **Novidades**, que funciona como changelog.

![Tela do Mural de Ideias](docs/mural.png)

## O que tem

- **Ideias**: envio com título, detalhes e nome (opcional, pode ser anônimo).
- **Votos**: um voto por ideia por visitante. O navegador guarda um id anônimo e o banco guarda só o hash dele. Dá para tirar o voto.
- **Comentários** em cada ideia. Comentários do admin aparecem com o selo "Equipe".
- **Filtros** por status, ordenação por mais votadas ou mais recentes e busca por texto. Os filtros ficam na URL, então o link filtrado pode ser compartilhado.
- **Novidades**: linha do tempo das ideias feitas, agrupadas por mês.
- **Admin**: login com a senha da variável `ADMIN_SENHA` e sessão por token assinado (HMAC-SHA256, sem estado no servidor). O admin muda status e exclui ideias.
- **Proteções básicas**: limite de envios por IP guardado no banco (com o IP em hash), validação de tamanho dos campos, escape de saída (JSON com `JSON_HEX_*` e nenhum `v-html` no front), CORS configurável.
- **Interface** escura com amarelo (#0B0F12 e #FFD60A), fontes Bricolage Grotesque, Instrument Sans e JetBrains Mono, feita para funcionar bem no celular, com estados de carregando, vazio e erro.

## Stack

| Parte | Tecnologia |
|---|---|
| API (`api/`) | PHP 8.4, Slim Framework 4, PDO puro (sem ORM), PHPUnit 11 |
| Banco | PostgreSQL em produção (Neon grátis) e SQLite no desenvolvimento e nos testes |
| Site (`web/`) | Vue 3 (Composition API, `<script setup>`), Vite, TypeScript, Vue Router, Vitest |
| Desenvolvimento local | Docker Compose (PostgreSQL 16 + API + site) |
| Publicação grátis | Vercel (site estático + API em função serverless com o runtime `vercel-php`) e Neon (PostgreSQL) |

## Rodar com Docker (desenvolvimento)

Você só precisa do Docker:

```bash
docker compose up --build
```

- Site: http://localhost:5173
- API: http://localhost:8080/api/saude
- Senha do admin: `admin123` (troque com `ADMIN_SENHA=outra docker compose up --build`)

Na primeira subida a API aplica as migrações e insere 8 ideias de exemplo. O banco fica no volume `dados-banco`. Para começar do zero, use `docker compose down -v`.

## Rodar sem Docker

Precisa de PHP 8.4 ou mais novo (para rodar os testes; a API em si funciona no 8.3) (com `pdo_sqlite` e `mbstring`), Composer e Node 20.

```bash
# API com SQLite em api/var/mural.sqlite
cd api
composer install
php bin/migrar.php --semear
ADMIN_SENHA=admin123 CORS_ORIGENS=http://localhost:5173 composer servir   # http://localhost:8080

# Site, em outro terminal
cd web
npm install
VITE_API_URL=http://localhost:8080 npm run dev                             # http://localhost:5173
```

## Testes

```bash
# API (PHPUnit, SQLite em memória)
cd api && composer test

# Mesma coisa sem PHP instalado, usando os containers oficiais:
docker run --rm -v "$PWD/api":/app -w /app composer:2 install
docker run --rm -v "$PWD/api":/app -w /app php:8.4-cli vendor/bin/phpunit

# Site (Vitest) e build de produção (inclui checagem de tipos com vue-tsc)
cd web && npm test && npm run build
```

Os testes da API cobrem listar (com filtro, busca e ordenação), criar, validar tamanho, escapar HTML na saída, votar duas vezes sem duplicar, tirar voto, comentar, login errado recusado, admin mudando status (e a ideia indo para Novidades), token forjado ou expirado recusado, exclusão, limite por IP, CORS e 404 em JSON.

## Publicar de graça (Vercel + Neon)

São dois projetos na Vercel, criados a partir do mesmo repositório: um para a API e outro para o site. Os dois cabem no plano Hobby, que é grátis, e o banco fica no plano grátis da Neon. O Docker serve só para desenvolvimento.

> Por que dois projetos: o runtime `vercel-php` procura o `composer.json` na raiz do projeto e as funções na pasta `api/` dessa raiz. Com a raiz da API apontando para `api/`, o `composer.json` fica no lugar certo e o ponto de entrada é `api/api/index.php`.

### 1. Banco na Neon

1. Crie uma conta em https://neon.tech e um projeto (região São Paulo, `sa-east-1`, se estiver disponível).
2. Copie a *connection string*. Ela tem o formato `postgres://usuario:senha@ep-xxxx.sa-east-1.aws.neon.tech/neondb?sslmode=require`.
3. Rode as migrações (e, se quiser, os exemplos) uma vez, da sua máquina:

   ```bash
   cd api
   composer install
   DATABASE_URL='postgres://...sua-url...' php bin/migrar.php --semear
   ```

   Se o seu PHP não tiver `pdo_pgsql`, rode com Docker a partir da raiz do repositório:

   ```bash
   docker compose build api
   docker compose run --rm --no-deps -e DATABASE_URL='postgres://...sua-url...' api php bin/migrar.php --semear
   ```

   Rode o mesmo comando sempre que surgir uma migração nova em `api/migracoes/`. Ele só aplica o que ainda falta.

   Se a Neon mandar a URL com `&channel_binding=require` e a conexão falhar, tire esse trecho.

### 2. API na Vercel

1. Em https://vercel.com, clique em **Add New → Project** e importe o repositório.
2. Em **Root Directory**, escolha `api`. Em **Framework Preset**, deixe **Other**.
3. Em **Environment Variables**, cadastre:

   | Variável | Valor |
   |---|---|
   | `DATABASE_URL` | a URL da Neon |
   | `ADMIN_SENHA` | a senha do painel |
   | `APP_SEGREDO` | um valor longo e aleatório (`openssl rand -hex 32`) |
   | `CORS_ORIGENS` | o endereço do site, ex.: `https://mural-de-ideias.vercel.app` (preencha depois do passo 3) |

4. Faça o deploy e teste `https://SEU-PROJETO-API.vercel.app/api/saude`. A resposta deve ser `{"ok":true}`.

O `api/vercel.json` já configura o runtime `vercel-php@0.8.0` (PHP 8.4) e manda todas as rotas para `api/index.php`. O `composer install` roda no build da Vercel.

### 3. Site na Vercel

1. Crie outro projeto a partir do mesmo repositório, com **Root Directory** igual a `web`. A Vercel reconhece o Vite.
2. Cadastre `VITE_API_URL` com o endereço da API, sem barra no fim, ex.: `https://mural-de-ideias-api.vercel.app`.
3. Faça o deploy. O `web/vercel.json` já faz o redirecionamento das rotas do Vue para o `index.html`.
4. Volte no projeto da API, coloque o endereço do site em `CORS_ORIGENS` e faça um novo deploy.

> O `vercel-php` é um runtime mantido pela comunidade, não pela Vercel. Se ele parar de funcionar um dia, a API roda igual em qualquer hospedagem com PHP 8.3 ou mais novo (`public/` como raiz) ou com o `api/Dockerfile`.

## Variáveis de ambiente

| Variável | Onde | Padrão | Para quê |
|---|---|---|---|
| `DATABASE_URL` | API | `sqlite:api/var/mural.sqlite` | `postgres://...` ou `sqlite:caminho` |
| `ADMIN_SENHA` | API | vazio (login desligado) | senha do painel de administração |
| `APP_SEGREDO` | API | valor de desenvolvimento | assina o token do admin e gera os hashes de visitante e IP. **Troque em produção.** |
| `CORS_ORIGENS` | API | `*` | origens liberadas, separadas por vírgula |
| `LIMITE_ENVIOS_HORA` | API | `10` | ideias + comentários por IP por hora |
| `SESSAO_SEGUNDOS` | API | `43200` | duração da sessão do admin |
| `VITE_API_URL` | site (no build) | `http://localhost:8080` | endereço da API |

O arquivo `.env.example` tem todas elas. A API lê as variáveis do ambiente e não carrega `.env` sozinha.

## API

Todas as rotas ficam em `/api`. O visitante é identificado pelo cabeçalho `X-Visitante`, e o admin por `Authorization: Bearer <token>`.

| Método | Rota | O que faz |
|---|---|---|
| GET | `/api/saude` | verificação de saúde |
| GET | `/api/ideias?status=&ordem=votos\|recentes&busca=` | lista as ideias e a contagem por status |
| POST | `/api/ideias` | cria uma ideia `{titulo, descricao?, autor?}` |
| GET | `/api/ideias/{id}` | mostra a ideia com os comentários |
| POST / DELETE | `/api/ideias/{id}/votos` | vota ou tira o voto |
| POST | `/api/ideias/{id}/comentarios` | comenta `{texto, autor?}` |
| GET | `/api/novidades` | lista as ideias feitas (changelog) |
| POST | `/api/admin/login` | `{senha}` → `{token}` |
| GET | `/api/admin/sessao` | confere se o token vale |
| PATCH | `/api/admin/ideias/{id}` | muda o status `{status}` |
| DELETE | `/api/admin/ideias/{id}` | exclui a ideia |

## Estrutura de pastas

```
mural-de-ideias/
├── api/                    API em PHP
│   ├── api/index.php       ponto de entrada na Vercel (repassa para public/index.php)
│   ├── bin/migrar.php      aplica as migrações (--semear insere os exemplos)
│   ├── migracoes/          SQL compatível com PostgreSQL e SQLite
│   ├── public/index.php    ponto de entrada HTTP
│   ├── src/                Aplicacao (rotas), Repositorio (PDO), Migrador, Token, Validacao...
│   ├── tests/              PHPUnit
│   ├── vercel.json         runtime vercel-php
│   └── Dockerfile          imagem para desenvolvimento local
├── web/                    site em Vue
│   ├── src/components/     BotaoVoto, CartaoIdeia, SeloStatus, EstadoTela, FormNovaIdeia
│   ├── src/views/          Mural, Ideia, Novidades, Admin
│   ├── src/lib/            cliente da API, votos otimistas, formatações
│   ├── tests/              Vitest
│   ├── vercel.json         site estático na Vercel
│   └── Dockerfile          build + nginx para desenvolvimento local
├── docs/                   imagens do README
├── docker-compose.yml
├── .env.example
└── LICENSE
```

### Compatibilidade entre PostgreSQL e SQLite

O SQL das migrações é o mesmo para os dois bancos. O `Migrador` troca só o marcador `{{ID}}` pelo tipo de chave primária de cada um (`SERIAL` ou `INTEGER ... AUTOINCREMENT`). As datas ficam em texto ISO 8601 (UTC), geradas pela aplicação, e as consultas usam só recursos que os dois bancos têm: `RETURNING`, `ON CONFLICT DO NOTHING` e `LOWER(...) LIKE`.

## Licença

[MIT](LICENSE) © Pedro Alves
