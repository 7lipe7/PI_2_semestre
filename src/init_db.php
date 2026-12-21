<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config/database.php';

$c = getConnection();
ensureEsquema($c);

$c->exec("CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    login VARCHAR(60) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// O banco selecionado na DATABASE_URL deve existir no TiDB Cloud.
$c->exec("CREATE TABLE IF NOT EXISTS servicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    nome VARCHAR(80) NOT NULL,
    descricao VARCHAR(255) NULL,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$c->exec("INSERT IGNORE INTO servicos (id, nome, descricao, preco) VALUES
    (1, 'Banho', 'Banho completo com hidratação', 40.00),
    (2, 'Tosa', 'Tosa higiênica ou da raça', 60.00),
    (3, 'Banho e Tosa', 'Banho + tosa completa', 100.00)");

$c->exec("CREATE TABLE IF NOT EXISTS proprietarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    nome VARCHAR(120) NOT NULL,
    celular VARCHAR(20) NOT NULL,
    endereco VARCHAR(255) NOT NULL,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$c->exec("INSERT INTO proprietarios (nome, celular, endereco)
    SELECT 'João Silva', '(19) 99999-9999', ''
    WHERE NOT EXISTS (SELECT 1 FROM proprietarios WHERE celular = '(19) 99999-9999')");
$c->exec("INSERT INTO proprietarios (nome, celular, endereco)
    SELECT 'Maria Souza', '(19) 98888-8888', ''
    WHERE NOT EXISTS (SELECT 1 FROM proprietarios WHERE celular = '(19) 98888-8888')");

$c->exec("CREATE TABLE IF NOT EXISTS cachorros (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    proprietario_id INT UNSIGNED NOT NULL,
    nome VARCHAR(80) NOT NULL,
    raca VARCHAR(80) NULL,
    porte ENUM('pequeno', 'medio', 'grande') NULL,
    pelagem VARCHAR(80) NULL,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cachorro_proprietario
        FOREIGN KEY (proprietario_id) REFERENCES proprietarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cachorro_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$c->exec("INSERT INTO cachorros (proprietario_id, nome, raca, porte, pelagem)
    SELECT p.id, 'Thor', 'Golden Retriever', 'grande', 'longa'
    FROM proprietarios p
    WHERE p.celular = '(19) 99999-9999'
      AND NOT EXISTS (SELECT 1 FROM cachorros WHERE nome = 'Thor' AND proprietario_id = p.id)");
$c->exec("INSERT INTO cachorros (proprietario_id, nome, raca, porte, pelagem)
    SELECT p.id, 'Mel', 'Poodle', 'pequeno', 'cacheada'
    FROM proprietarios p
    WHERE p.celular = '(19) 98888-8888'
      AND NOT EXISTS (SELECT 1 FROM cachorros WHERE nome = 'Mel' AND proprietario_id = p.id)");

$c->exec("CREATE TABLE IF NOT EXISTS agendamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    cachorro_id INT UNSIGNED NOT NULL,
    servico_id INT UNSIGNED NOT NULL,
    data DATE NOT NULL,
    hora TIME NOT NULL,
    status ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL DEFAULT 'agendado',
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_agendamento_cachorro
        FOREIGN KEY (cachorro_id) REFERENCES cachorros (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_agendamento_servico
        FOREIGN KEY (servico_id) REFERENCES servicos (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_agendamento_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    CONSTRAINT uq_agenda_horario UNIQUE (data, hora)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$indicesAgendamentos = $c->query('SHOW INDEX FROM agendamentos')->fetchAll(PDO::FETCH_ASSOC);
$nomesIndicesAgendamentos = array_column($indicesAgendamentos, 'Key_name');
if (!in_array('idx_agendamentos_usuario_status_data_hora', $nomesIndicesAgendamentos, true)) {
    $c->exec(
        'CREATE INDEX idx_agendamentos_usuario_status_data_hora
         ON agendamentos (usuario_id, status, data, hora)'
    );
}
if (!in_array('idx_agendamentos_usuario_data_hora', $nomesIndicesAgendamentos, true)) {
    $c->exec(
        'CREATE INDEX idx_agendamentos_usuario_data_hora
         ON agendamentos (usuario_id, data, hora)'
    );
}
if (in_array('idx_agendamentos_status_data_hora', $nomesIndicesAgendamentos, true)) {
    $c->exec('DROP INDEX idx_agendamentos_status_data_hora ON agendamentos');
}
if (in_array('idx_agendamentos_status_data', $nomesIndicesAgendamentos, true)) {
    $c->exec('DROP INDEX idx_agendamentos_status_data ON agendamentos');
}

$c->exec("CREATE TABLE IF NOT EXISTS historico_agendamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT UNSIGNED NOT NULL,
    status_anterior ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL,
    status_novo ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL,
    alterado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historico_agendamento
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$indicesHistorico = $c->query('SHOW INDEX FROM historico_agendamentos')->fetchAll(PDO::FETCH_ASSOC);
$nomesIndicesHistorico = array_column($indicesHistorico, 'Key_name');
if (!in_array('idx_historico_agendamento_alterado', $nomesIndicesHistorico, true)) {
    $c->exec(
        'CREATE INDEX idx_historico_agendamento_alterado
         ON historico_agendamentos (agendamento_id, alterado_em)'
    );
}

$c->exec("CREATE OR REPLACE VIEW vw_historico_agendamentos AS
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
INNER JOIN agendamentos a ON h.agendamento_id = a.id
INNER JOIN cachorros c ON a.cachorro_id = c.id
INNER JOIN proprietarios p ON c.proprietario_id = p.id
INNER JOIN servicos s ON a.servico_id = s.id");

$c->exec("CREATE TABLE IF NOT EXISTS login_tentativas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(60) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_tentativas_login_ip (login, ip, criado_em)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

echo "Banco de dados inicializado com sucesso.\n";
