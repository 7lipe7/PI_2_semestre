-- Vincula cada agendamento à conta que o criou.
-- IDEMPOTENTE: seguro re-executar em bancos que ja tenham a coluna/constraint.

-- Coluna usuario_id somente quando ainda nao existe.
SET @col_existe = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agendamentos' AND COLUMN_NAME = 'usuario_id'
);

SET @ddl = IF(@col_existe = 0,
    'ALTER TABLE agendamentos ADD COLUMN usuario_id INT UNSIGNED NULL AFTER id',
    'SELECT "coluna usuario_id ja existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK somente quando ainda nao existe.
SET @fk_existe = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agendamentos' AND CONSTRAINT_NAME = 'fk_agendamento_usuario'
);

SET @ddl = IF(@fk_existe = 0,
    'ALTER TABLE agendamentos ADD CONSTRAINT fk_agendamento_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL',
    'SELECT "fk_agendamento_usuario ja existe" AS aviso');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Atribui dados legados automaticamente somente quando ha uma única conta.
-- Com múltiplas contas, a propriedade precisa ser decidida pelo administrador.
UPDATE agendamentos
SET usuario_id = (SELECT MIN(id) FROM usuarios)
WHERE usuario_id IS NULL
  AND (SELECT COUNT(*) FROM usuarios) = 1;
