-- Mantém o filtro por status e a ordenação/cursor por data e hora no mesmo índice.
CREATE INDEX IF NOT EXISTS idx_agendamentos_status_data_hora
    ON agendamentos (status, data, hora);

-- O índice novo contém o prefixo (status, data), então substitui o anterior.
DROP INDEX IF EXISTS idx_agendamentos_status_data ON agendamentos;
