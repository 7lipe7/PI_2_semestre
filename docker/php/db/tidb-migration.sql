-- ============================================================
-- MIGRACAO: MySQL local (Docker) -> TiDB Cloud Serverless
-- Projeto: PetShop (PHP + PDO)
-- COMO USAR: rode no banco TiDB (ex: mysql -h ... -P 4000 -u ... -p... petshop < tidb-migration.sql)
-- ============================================================

SET NAMES utf8mb4;

-- TABELAS
CREATE TABLE IF NOT EXISTS usuarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome       VARCHAR(120) NOT NULL,
    login      VARCHAR(60) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    criado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proprietarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(120) NOT NULL,
    celular       VARCHAR(20) NOT NULL,
    endereco      VARCHAR(255) NOT NULL,
    observacoes   TEXT NULL,
    criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(80) NOT NULL,
    descricao   VARCHAR(255) NULL,
    preco       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ativo       TINYINT(1) NOT NULL DEFAULT 1,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cachorros (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    proprietario_id INT UNSIGNED NOT NULL,
    nome            VARCHAR(80) NOT NULL,
    raca            VARCHAR(80) NULL,
    porte           ENUM('pequeno', 'medio', 'grande') NULL,
    pelagem         VARCHAR(80) NULL,
    observacoes     TEXT NULL,
    criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cachorro_proprietario
        FOREIGN KEY (proprietario_id) REFERENCES proprietarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agendamentos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT UNSIGNED NULL,
    cachorro_id INT UNSIGNED NOT NULL,
    servico_id  INT UNSIGNED NOT NULL,
    data        DATE NOT NULL,
    hora        TIME NOT NULL,
    status      ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL DEFAULT 'agendado',
    observacoes TEXT NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_agendamento_cachorro
        FOREIGN KEY (cachorro_id) REFERENCES cachorros (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_agendamento_servico
        FOREIGN KEY (servico_id) REFERENCES servicos (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_agendamento_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE SET NULL,
    CONSTRAINT uq_agenda_horario UNIQUE (data, hora)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historico_agendamentos (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agendamento_id    INT UNSIGNED NOT NULL,
    status_anterior   ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL,
    status_novo       ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL,
    alterado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historico_agendamento
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_tentativas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login       VARCHAR(60) NOT NULL,
    ip          VARCHAR(45) NOT NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_tentativas_login_ip (login, ip, criado_em)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INDICES DE BUSCA / LISTAGEM
CREATE INDEX idx_proprietarios_nome ON proprietarios (nome);
CREATE INDEX idx_cachorros_nome ON cachorros (nome);
CREATE INDEX idx_cachorros_proprietario_id ON cachorros (proprietario_id);
CREATE INDEX idx_agendamentos_status_data_hora ON agendamentos (status, data, hora);
CREATE INDEX idx_agendamentos_cachorro_id_status ON agendamentos (cachorro_id, status);
CREATE INDEX idx_agendamentos_servico_id ON agendamentos (servico_id);

-- DADOS INICIAIS
INSERT IGNORE INTO servicos (id, nome, descricao, preco) VALUES
    (1, 'Banho',         'Banho completo com hidratação', 40.00),
    (2, 'Tosa',          'Tosa higiênica ou da raça', 60.00),
    (3, 'Banho e Tosa',  'Banho + tosa completa', 100.00);

INSERT IGNORE INTO proprietarios (nome, celular, endereco) VALUES
    ('João Silva', '(19) 99999-9999', ''),
    ('Maria Souza', '(19) 98888-8888', '');

INSERT IGNORE INTO cachorros (proprietario_id, nome, raca, porte, pelagem) VALUES
    (1, 'Thor', 'Golden Retriever', 'grande', 'longa'),
    (2, 'Mel',  'Poodle',           'pequeno', 'cacheada');

-- VIEW: historico completo com nomes
CREATE OR REPLACE VIEW vw_historico_agendamentos AS
SELECT
    h.id AS historico_id,
    a.id AS agendamento_id,
    c.nome AS cachorro,
    p.nome AS proprietario,
    s.nome AS servico,
    h.status_anterior,
    h.status_novo,
    h.alterado_em
FROM historico_agendamentos h
INNER JOIN agendamentos a     ON h.agendamento_id = a.id
INNER JOIN cachorros c        ON a.cachorro_id = c.id
INNER JOIN proprietarios p    ON c.proprietario_id = p.id
INNER JOIN servicos s         ON a.servico_id = s.id;

-- FIM DA MIGRACAO