-- Mantém o filtro por status e a ordenação/cursor por data e hora no mesmo índice.
CREATE INDEX idx_agendamentos_status_data_hora
    ON agendamentos (status, data, hora);
