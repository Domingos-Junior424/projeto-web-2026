-- Estrutura da base de dados (SQLite)
-- Cada prato pertence a uma categoria (1:N)

DROP TABLE IF EXISTS tentativas;
DROP TABLE IF EXISTS mensagens;
DROP TABLE IF EXISTS galeria;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS destaques_dia;
DROP TABLE IF EXISTS pratos;
DROP TABLE IF EXISTS categorias;

CREATE TABLE categorias (
  id    INTEGER PRIMARY KEY AUTOINCREMENT,
  nome  TEXT    NOT NULL UNIQUE,
  ordem INTEGER NOT NULL DEFAULT 0          -- ordem em que aparecem na ementa
);

CREATE TABLE pratos (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  categoria_id   INTEGER NOT NULL REFERENCES categorias(id),
  nome           TEXT    NOT NULL,
  descricao      TEXT    NOT NULL,
  ingredientes   TEXT    NOT NULL DEFAULT '',
  preco          REAL    NOT NULL CHECK (preco >= 0),
  imagem         TEXT,                       -- caminho a partir da raiz do site; NULL = sem imagem
  pode_prato_dia INTEGER NOT NULL DEFAULT 0 CHECK (pode_prato_dia IN (0, 1)),
  e_sopa         INTEGER NOT NULL DEFAULT 0 CHECK (e_sopa IN (0, 1))
);

-- Uma linha por dia e por tipo (a chave impede dois pratos do dia na mesma data)
-- Se o prato for apagado, as datas em que estava escolhido saem com ele
CREATE TABLE destaques_dia (
  data     TEXT    NOT NULL,                 -- "2026-12-10" (ordena-se bem como texto)
  tipo     TEXT    NOT NULL CHECK (tipo IN ('prato', 'sopa')),
  prato_id INTEGER NOT NULL REFERENCES pratos(id) ON DELETE CASCADE,
  PRIMARY KEY (data, tipo)
);

CREATE TABLE reservas (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  nome      TEXT    NOT NULL,
  email     TEXT    NOT NULL,
  telefone  TEXT    NOT NULL,
  data      TEXT    NOT NULL,                 -- "2026-12-20"
  hora      TEXT    NOT NULL,                 -- "19:30"
  servico   TEXT    NOT NULL CHECK (servico IN ('almoco', 'jantar')),
  pessoas   INTEGER NOT NULL CHECK (pessoas BETWEEN 1 AND 20),
  notas     TEXT    NOT NULL DEFAULT '',
  estado    TEXT    NOT NULL DEFAULT 'pendente' CHECK (estado IN ('pendente', 'confirmada', 'cancelada')),
  criado_em TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX idx_reservas_data ON reservas (data, servico);

CREATE TABLE galeria (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  titulo    TEXT    NOT NULL,                 -- também serve de texto alternativo da imagem
  legenda   TEXT    NOT NULL DEFAULT '',
  imagem    TEXT    NOT NULL,                 -- caminho a partir da raiz do site
  ordem     INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE mensagens (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  nome      TEXT    NOT NULL,
  email     TEXT    NOT NULL,
  assunto   TEXT    NOT NULL,
  texto     TEXT    NOT NULL,
  lida      INTEGER NOT NULL DEFAULT 0 CHECK (lida IN (0, 1)),
  criado_em TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE tentativas (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  tipo      TEXT    NOT NULL,                 -- 'login', 'reserva' ou 'mensagem'
  ip        TEXT    NOT NULL,
  criado_em INTEGER NOT NULL                  -- timestamp Unix
);
CREATE INDEX idx_tentativas ON tentativas (tipo, ip, criado_em);
