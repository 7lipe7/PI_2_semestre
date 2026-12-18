<?php
// Script de inicialização do banco TiDB Cloud
// Acesse uma vez: http://localhost:8080/init_db
// Isso criará todas as tabelas e inserirá dados iniciais

// A URL do banco TiDB deve ser definida no .env ou no ambiente.
require __DIR__ . '/../config/database.php';

$c = getConnection();

// 1. Selecionar/criar o banco de dados
$c->exec("CREATE DATABASE IF NOT EXISTS petshop");
$c->exec("USE petshop");

// 2. Criar tabela servicos
$c->exec("CREATE TABLE IF NOT EXISTS servicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    descricao VARCHAR(255) NULL,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
$c->exec("INSERT IGNORE INTO servicos (id, nome, descricao, preco) VALUES (1, 'Banho', 'Banho completo com hidratação', 40.00)");
$c->exec("INSERT IGNORE INTO servicos (id, nome, descricao, preco) VALUES (2, 'Tosa', 'Tosa higiênica ou da raça', 60.00)");
$c->exec("INSERT IGNORE INTO servicos (id, nome, descricao, preco) VALUES (3, 'Banho e Tosa', 'Banho + tosa completa', 100.00)");

// 3. Criar tabela proprietarios
$c->exec("CREATE TABLE IF NOT EXISTS proprietarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    celular VARCHAR(20) NOT NULL,
    endereco VARCHAR(255) NOT NULL,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
$c->exec("INSERT IGNORE INTO proprietarios (nome, celular, endereco) VALUES ('João Silva', '(19) 99999-9999', '')");
$c->exec("INSERT IGNORE INTO proprietarios (nome, celular, endereco) VALUES ('Maria Souza', '(19) 98888-8888', '')");

// 4. Criar tabela cachorros
$c->exec("CREATE TABLE IF NOT EXISTS cachorros (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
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
        ON DELETE CASCADE ON UPDATE CASCADE
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
$c->exec("INSERT IGNORE INTO cachorros (proprietario_id, nome, raca, porte, pelagem) VALUES (1, 'Thor', 'Golden Retriever', 'grande', 'longa')");
$c->exec("INSERT IGNORE INTO cachorros (proprietario_id, nome, raca, porte, pelagem) VALUES (2, 'Mel', 'Poodle', 'pequeno', 'cacheada')");

// 5. Criar tabela agendamentos
$c->exec("CREATE TABLE IF NOT EXISTS agendamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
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
    CONSTRAINT uq_agenda_horario UNIQUE (data, hora)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 6. Criar tabela historico_agendamentos
$c->exec("CREATE TABLE IF NOT EXISTS historico_agendamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT UNSIGNED NOT NULL,
    status_anterior ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL,
    status_novo ENUM('agendado', 'andamento', 'concluido', 'cancelado') NOT NULL,
    alterado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historico_agendamento
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 7. Criar trigger de histórico
$c->exec("CREATE TRIGGER IF NOT EXISTS trg_historico_status_agendamento
AFTER UPDATE ON agendamentos
FOR EACH ROW
    INSERT INTO historico_agendamentos
        (agendamento_id, status_anterior, status_novo)
    SELECT NEW.id, OLD.status, NEW.status
    FROM DUAL
    WHERE OLD.status <> NEW.status;
");

// 7. Criar view de histórico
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
INNER JOIN agendamentos a     ON h.agendamento_id = a.id
INNER JOIN cachorros c        ON a.cachorro_id = c.id
INNER JOIN proprietarios p    ON c.proprietario_id = p.id
INNER JOIN servicos s         ON a.servico_id = s.id;
");

// 8. Criar tabela login_tentativas
$c->exec("CREATE TABLE IF NOT EXISTS login_tentativas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(60) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_tentativas_login_ip (login, ip, criado_em)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

// SUCESSO
echo "<h1>Banco de Dados TiDB Inicializado com Sucesso!</h1>";
echo "<p>O banco de dados petshop foi criado com todas as tabelas, índices, trigger e view.</p>";
echo "<p><a href='/'>Voltar ao sistema</a></p>";
