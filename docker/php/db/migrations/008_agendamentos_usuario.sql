ALTER TABLE agendamentos
    ADD COLUMN usuario_id INT UNSIGNED NULL AFTER id,
    ADD CONSTRAINT fk_agendamento_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE SET NULL;

-- Atribui dados legados automaticamente somente quando há uma única conta.
-- Com múltiplas contas, a propriedade precisa ser decidida pelo administrador.
UPDATE agendamentos
SET usuario_id = (SELECT MIN(id) FROM usuarios)
WHERE usuario_id IS NULL
  AND (SELECT COUNT(*) FROM usuarios) = 1;
