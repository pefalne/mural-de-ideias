-- Estrutura inicial do Mural de Ideias.
-- Escrito para funcionar em PostgreSQL e SQLite.
-- {{ID}} é trocado pelo Migrador: "SERIAL PRIMARY KEY" no PostgreSQL
-- e "INTEGER PRIMARY KEY AUTOINCREMENT" no SQLite.
-- Datas ficam em texto ISO 8601 (UTC), geradas pela aplicação.

CREATE TABLE ideias (
    id {{ID}},
    titulo VARCHAR(120) NOT NULL,
    descricao TEXT NOT NULL DEFAULT '',
    autor VARCHAR(60) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'nova',
    criado_em VARCHAR(32) NOT NULL,
    atualizado_em VARCHAR(32) NOT NULL,
    concluida_em VARCHAR(32)
);

CREATE INDEX idx_ideias_status ON ideias (status);

CREATE TABLE votos (
    id {{ID}},
    ideia_id INTEGER NOT NULL REFERENCES ideias (id) ON DELETE CASCADE,
    votante_hash CHAR(64) NOT NULL,
    criado_em VARCHAR(32) NOT NULL,
    UNIQUE (ideia_id, votante_hash)
);

CREATE TABLE comentarios (
    id {{ID}},
    ideia_id INTEGER NOT NULL REFERENCES ideias (id) ON DELETE CASCADE,
    autor VARCHAR(60) NOT NULL DEFAULT '',
    texto TEXT NOT NULL,
    do_admin SMALLINT NOT NULL DEFAULT 0,
    criado_em VARCHAR(32) NOT NULL
);

CREATE INDEX idx_comentarios_ideia ON comentarios (ideia_id);

-- Registro de envios por IP (hash) para o limite de envios.
CREATE TABLE envios (
    id {{ID}},
    ip_hash CHAR(64) NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    criado_em VARCHAR(32) NOT NULL
);

CREATE INDEX idx_envios_ip ON envios (ip_hash, criado_em);
