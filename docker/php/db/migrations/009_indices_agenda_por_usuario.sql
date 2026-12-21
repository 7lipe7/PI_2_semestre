-- Alinha os índices às listagens filtradas por usuário e cursor por data/hora.
SET @idx_usuario_status = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_usuario_status_data_hora'
);
SET @ddl = IF(@idx_usuario_status = 0,
    'CREATE INDEX idx_agendamentos_usuario_status_data_hora ON agendamentos (usuario_id, status, data, hora)',
    'SELECT "idx_agendamentos_usuario_status_data_hora ja existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_antigo = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_status_data'
);
SET @ddl = IF(@idx_antigo > 0,
    'DROP INDEX idx_agendamentos_status_data ON agendamentos',
    'SELECT "indice antigo de status/data nao existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_usuario_data = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_usuario_data_hora'
);
SET @ddl = IF(@idx_usuario_data = 0,
    'CREATE INDEX idx_agendamentos_usuario_data_hora ON agendamentos (usuario_id, data, hora)',
    'SELECT "idx_agendamentos_usuario_data_hora ja existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_historico = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'historico_agendamentos'
      AND INDEX_NAME = 'idx_historico_agendamento_alterado'
);
SET @ddl = IF(@idx_historico = 0,
    'CREATE INDEX idx_historico_agendamento_alterado ON historico_agendamentos (agendamento_id, alterado_em)',
    'SELECT "idx_historico_agendamento_alterado ja existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_antigo = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_status_data_hora'
);
SET @ddl = IF(@idx_antigo > 0,
    'DROP INDEX idx_agendamentos_status_data_hora ON agendamentos',
    'SELECT "indice antigo nao existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
