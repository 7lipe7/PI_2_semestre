<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Agendamento
{
    public const ITENS_POR_PAGINA = 20;
    public const HISTORICO_POR_PAGINA = 20;

    /** Lista canônica dos status aceitos (usada também pelo controller). */
    public const STATUS = ['agendado', 'andamento', 'concluido', 'cancelado'];

    /** Rótulo exibido de cada status nas telas. */
    public const ROTULOS = [
        'agendado'  => 'Agendado',
        'andamento' => 'Em andamento',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
    ];

    /** Ícone (lucide) que representa cada status. */
    public const ICONES = [
        'agendado'  => 'calendar-check-2',
        'andamento' => 'activity',
        'concluido' => 'check-circle',
        'cancelado' => 'x-circle',
    ];

    /**
     * Categorias do seletor da listagem de agendamentos.
     * Tudo que ainda está por fazer cai em "proximos" (status agendado);
     * as outras três categorias são o próprio status.
     */
    public const CATEGORIAS = [
        'proximos'  => ['rotulo' => 'Agendado próximo', 'icone' => 'calendar-clock'],
        'andamento' => ['rotulo' => 'Em andamento', 'icone' => 'activity'],
        'concluido' => ['rotulo' => 'Concluídos', 'icone' => 'check-circle'],
        'cancelado' => ['rotulo' => 'Cancelados', 'icone' => 'x-circle'],
    ];

    /**
     * Normaliza o status vindo do banco: minúsculas e sem espaço.
     * Valor desconhecido vira "agendado" (nunca quebra a tela).
     */
    public static function normalizarStatus(mixed $status): string
    {
        $status = strtolower(trim((string) $status));

        return in_array($status, self::STATUS, true) ? $status : 'agendado';
    }

    /** Rótulo amigável de um status. */
    public static function rotulo(string $status): string
    {
        return self::ROTULOS[self::normalizarStatus($status)];
    }

    /** Ícone (lucide) de um status. */
    public static function icone(string $status): string
    {
        return self::ICONES[self::normalizarStatus($status)];
    }

    /** Categoria do agendamento no seletor da listagem. */
    public static function categoriaDe(array $agendamento): string
    {
        $status = self::normalizarStatus($agendamento['status'] ?? 'agendado');

        return $status === 'agendado' ? 'proximos' : $status;
    }

    /** Total de cada status numa lista de agendamentos (usado no resumo do dia). */
    public static function resumoPorStatus(array $agendamentos): array
    {
        $resumo = array_fill_keys(self::STATUS, 0);

        foreach ($agendamentos as $agendamento) {
            $resumo[self::normalizarStatus($agendamento['status'] ?? 'agendado')]++;
        }

        return $resumo;
    }

    /**
     * Transições rápidas exibidas no card da agenda (dashboard).
     * O histórico dessas mudanças é gravado junto com a atualização do status.
     */
    public static function acoesDe(string $status): array
    {
        $acoes = [
            'agendado' => [
                ['status' => 'andamento', 'rotulo' => 'Iniciar atendimento', 'icone' => 'play'],
                ['status' => 'concluido', 'rotulo' => 'Concluir', 'icone' => 'check'],
            ],
            'andamento' => [
                ['status' => 'concluido', 'rotulo' => 'Concluir atendimento', 'icone' => 'check'],
            ],
            'concluido' => [],
            'cancelado' => [],
        ];

        return $acoes[self::normalizarStatus($status)];
    }

    /**
     * Atualiza apenas o status (ação rápida do card).
     */
    public static function updateStatus(int $id, int $usuarioId, string $status): bool
    {
        return self::atualizarComHistorico(
            $id,
            $usuarioId,
            $status,
            static function (PDO $pdo) use ($id, $usuarioId, $status): void {
                $stmt = $pdo->prepare(
                    'UPDATE agendamentos
                     SET status = :status
                     WHERE id = :id AND usuario_id = :usuario_id'
                );
                $stmt->execute([
                    ':id' => $id,
                    ':usuario_id' => $usuarioId,
                    ':status' => $status,
                ]);
            }
        );
    }

    /**
     * Verifica se a data + hora já estão ocupadas.
     * Na edição, passe o id do próprio agendamento para ignorá-lo na checagem.
     */
    public static function horarioOcupado(string $data, string $hora, ?int $ignorarId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM agendamentos WHERE data = :data AND hora = :hora';
        $params = [':data' => $data, ':hora' => $hora];

        if ($ignorarId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $ignorarId;
        }

        $stmt = getConnection()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Busca uma página sem contar/ler todo o conjunto de resultados.
     *
     * @param array{data: string, hora: string}|null $cursor
     */
    public static function pagina(
        ?string $status,
        int $usuarioId,
        ?array $cursor = null,
        bool $anteriores = false
    ): array {
        $condicoes = ['a.usuario_id = :usuario_id'];
        $parametros = [':usuario_id' => $usuarioId];

        if ($status !== null) {
            $condicoes[] = 'a.status = :status';
            $parametros[':status'] = $status;
        }

        if ($cursor !== null) {
            $operador = $anteriores ? '<' : '>';
            $condicoes[] = "(a.data {$operador} :cursor_data OR "
                . "(a.data = :cursor_data_igual AND a.hora {$operador} :cursor_hora))";
            $parametros[':cursor_data'] = $cursor['data'];
            $parametros[':cursor_data_igual'] = $cursor['data'];
            $parametros[':cursor_hora'] = $cursor['hora'];
        }

        $ordem = $anteriores ? 'DESC' : 'ASC';
        $sql = 'SELECT
                    a.id,
                    a.data,
                    a.hora,
                    a.status,
                    a.observacoes,
                    c.nome AS cachorro_nome,
                    p.nome AS proprietario_nome,
                    s.nome AS servico_nome,
                    s.preco AS servico_preco
                FROM agendamentos a
                INNER JOIN cachorros c
                    ON c.id = a.cachorro_id
                INNER JOIN proprietarios p
                    ON p.id = c.proprietario_id
                INNER JOIN servicos s
                    ON s.id = a.servico_id';

        if ($condicoes !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $condicoes);
        }

        $sql .= " ORDER BY a.data {$ordem}, a.hora {$ordem}"
            . ' LIMIT ' . (self::ITENS_POR_PAGINA + 1);

        $stmt = getConnection()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll();
    }

    public static function find(int $id, int $usuarioId): ?array
    {
        $stmt = getConnection()->prepare(
            'SELECT
                a.*,
                c.nome AS cachorro_nome,
                p.nome AS proprietario_nome,
                s.nome AS servico_nome
            FROM agendamentos a
            INNER JOIN cachorros c
                ON c.id = a.cachorro_id
            INNER JOIN proprietarios p
                ON p.id = c.proprietario_id
            INNER JOIN servicos s
                ON s.id = a.servico_id
            WHERE a.id = :id AND a.usuario_id = :usuario_id
            LIMIT 1;'
        );

        $stmt->execute([
            ':id' => $id,
            ':usuario_id' => $usuarioId,
        ]);

        $agendamento = $stmt->fetch();

        return $agendamento ? $agendamento : null;
    }

    /**
     * Agenda de um dia específico (usado pelo dashboard da home).
     * Mesmos joins do all(), mas filtrando pela data.
     */
    public static function byData(string $data, int $usuarioId): array
    {
        $stmt = getConnection()->prepare(
            'SELECT
                a.id,
                a.hora,
                a.status,
                c.nome AS cachorro_nome,
                p.nome AS proprietario_nome,
                s.nome AS servico_nome
            FROM agendamentos a
            INNER JOIN cachorros c
                ON c.id = a.cachorro_id
            INNER JOIN proprietarios p
                ON p.id = c.proprietario_id
            INNER JOIN servicos s
                ON s.id = a.servico_id
            WHERE a.data = :data AND a.usuario_id = :usuario_id
            ORDER BY a.hora'
        );

        $stmt->execute([
            ':data' => $data,
            ':usuario_id' => $usuarioId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Marca um novo horário.
     * ATENÇÃO: se a data+hora já estiverem ocupadas, o MySQL recusa
     * (constraint UNIQUE de data+hora) e o PDO lança PDOException —
     * quem trata esse caso é o controller.
     */
    public static function create(
        int $cachorroId,
        int $servicoId,
        string $data,
        string $hora,
        int $usuarioId,
        ?string $observacoes = null,
        string $status = 'agendado'
    ): int {
        $stmt = getConnection()->prepare(
                'INSERT INTO agendamentos
                     (cachorro_id, servico_id, usuario_id, data, hora, status, observacoes)
                 VALUES
                     (:cachorro_id, :servico_id, :usuario_id, :data, :hora, :status, :observacoes)'
        );

        $stmt->execute([
            ':cachorro_id' => $cachorroId,
            ':servico_id'  => $servicoId,
            ':usuario_id'  => $usuarioId,
            ':data'        => $data,
            ':hora'        => $hora,
            ':status'      => $status,
            ':observacoes' => $observacoes,
        ]);

        return (int) getConnection()->lastInsertId();
    }

    /**
     * Atualiza um agendamento.
     */
    public static function update(
        int $id,
        int $usuarioId,
        int $cachorroId,
        int $servicoId,
        string $data,
        string $hora,
        ?string $observacoes,
        string $status
    ): bool {
        return self::atualizarComHistorico($id, $usuarioId, $status, static function (PDO $pdo) use (
            $id,
            $usuarioId,
            $cachorroId,
            $servicoId,
            $data,
            $hora,
            $observacoes,
            $status
        ): void {
            $stmt = $pdo->prepare(
                'UPDATE agendamentos
                 SET cachorro_id = :cachorro_id,
                     servico_id  = :servico_id,
                     data        = :data,
                     hora         = :hora,
                     status      = :status,
                     observacoes = :observacoes
                 WHERE id = :id AND usuario_id = :usuario_id'
            );

            $stmt->execute([
                ':id'          => $id,
                ':usuario_id'  => $usuarioId,
                ':cachorro_id' => $cachorroId,
                ':servico_id'  => $servicoId,
                ':data'        => $data,
                ':hora'        => $hora,
                ':status'      => $status,
                ':observacoes' => $observacoes,
            ]);
        });
    }

    private static function atualizarComHistorico(
        int $id,
        int $usuarioId,
        string $status,
        callable $atualizar
    ): bool {
        $pdo = getConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT status FROM agendamentos
                 WHERE id = :id AND usuario_id = :usuario_id
                 FOR UPDATE'
            );
            $stmt->execute([':id' => $id, ':usuario_id' => $usuarioId]);
            $statusAnterior = $stmt->fetchColumn();

            if ($statusAnterior === false) {
                $pdo->rollBack();
                return false;
            }

            $atualizar($pdo);

            if ($statusAnterior !== $status) {
                $stmt = $pdo->prepare(
                    'INSERT INTO historico_agendamentos
                     (agendamento_id, status_anterior, status_novo)
                     VALUES (:agendamento_id, :status_anterior, :status_novo)'
                );
                $stmt->execute([
                    ':agendamento_id' => $id,
                    ':status_anterior' => $statusAnterior,
                    ':status_novo' => $status,
                ]);
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // uso da view vw_historico_agendamentos, que traz os dados de cachorro, proprietário e serviço
    public static function historico(int $usuarioId, int $offset = 0): array
    {
        $offset = max(0, $offset);
        $stmt = getConnection()->prepare(
            'SELECT h.*
             FROM vw_historico_agendamentos h
             INNER JOIN agendamentos a ON a.id = h.agendamento_id
             WHERE a.usuario_id = :usuario_id
             ORDER BY h.alterado_em DESC, h.historico_id DESC
             LIMIT ' . (self::HISTORICO_POR_PAGINA + 1) . ' OFFSET ' . $offset
        );
        $stmt->execute([':usuario_id' => $usuarioId]);

        return $stmt->fetchAll();
    }

    public static function delete(int $id, int $usuarioId): bool
    {
        $stmt = getConnection()->prepare(
            'DELETE FROM agendamentos
             WHERE id = :id AND usuario_id = :usuario_id'
        );

        $stmt->execute([
            ':id' => $id,
            ':usuario_id' => $usuarioId,
        ]);

        return $stmt->rowCount() > 0;
    }
}