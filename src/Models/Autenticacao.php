<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Autenticacao
{
    /**
     * Busca as tentativas recentes e o usuário em uma única ida ao banco.
     *
     * @return array{tentativas: int, usuario: ?array}
     */
    public static function dadosDeLogin(string $login, string $ip, int $janelaMinutos): array
    {
        $stmt = getConnection()->prepare(
            'SELECT
                t.total AS tentativas,
                u.id,
                u.nome,
                u.login,
                u.senha_hash
             FROM (
                SELECT COUNT(*) AS total
                FROM login_tentativas
                WHERE login = :login_tentativas
                    AND ip = :ip
                    AND criado_em > DATE_SUB(NOW(), INTERVAL :janela MINUTE)
             ) t
             LEFT JOIN usuarios u
                ON u.login = :login_usuario
             LIMIT 1'
        );

        $stmt->execute([
            ':login_tentativas' => $login,
            ':ip'               => $ip,
            ':janela'           => $janelaMinutos,
            ':login_usuario'    => $login,
        ]);

        $dados = $stmt->fetch();
        if ($dados === false) {
            throw new RuntimeException('A consulta de autenticação não retornou resultado.');
        }

        $usuario = $dados['id'] === null
            ? null
            : [
                'id'         => $dados['id'],
                'nome'       => $dados['nome'],
                'login'      => $dados['login'],
                'senha_hash' => $dados['senha_hash'],
            ];

        return [
            'tentativas' => (int) $dados['tentativas'],
            'usuario'    => $usuario,
        ];
    }
}
