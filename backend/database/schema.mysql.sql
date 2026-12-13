-- Esquema do banco de dados (MySQL).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS pacientes (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(120) NOT NULL,
    cpf             CHAR(11)     NOT NULL,
    rg              VARCHAR(20)  NOT NULL,
    nome_genitora   VARCHAR(120) NOT NULL,
    data_nascimento DATE         NOT NULL,
    telefone        VARCHAR(11)  NOT NULL,
    email           VARCHAR(120) NOT NULL DEFAULT '',
    convenio        VARCHAR(60)  NOT NULL DEFAULT '',
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_pacientes_cpf UNIQUE (cpf),
    INDEX idx_pacientes_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;