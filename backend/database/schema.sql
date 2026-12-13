-- Esquema do banco de dados (SQLite).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS pacientes (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nome            TEXT NOT NULL,
    cpf             TEXT NOT NULL UNIQUE,
    rg              TEXT NOT NULL,
    nome_genitora   TEXT NOT NULL,
    data_nascimento TEXT NOT NULL,
    telefone        TEXT NOT NULL,
    email           TEXT NOT NULL DEFAULT '',
    convenio        TEXT NOT NULL DEFAULT '',
    criado_em       TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_pacientes_nome ON pacientes (nome);
