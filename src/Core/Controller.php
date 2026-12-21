<?php
declare(strict_types=1);

namespace Core;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

abstract class Controller
{
    protected function paginaAtual(): int
    {
        $pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT);

        return is_int($pagina) && $pagina > 0 ? min($pagina, 10000) : 1;
    }

    protected function requirePostCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::exigir();
        }
    }

    /**
     * Verifica se o usuário autenticado é o proprietário do recurso.
     * Usado para prevenir IDOR (Insecure Direct Object Reference).
     *
     * @param int|null $usuarioIdResource ID do usuário dono do recurso no banco
     * @return bool true se o usuário atual é o proprietário ou se não há restrição
     */
    protected function verificarPropriedade(?int $usuarioIdResource): bool
    {
        $usuarioId = (int) (Session::get('usuario_id') ?? 0);
        if ($usuarioId <= 0) {
            return false;
        }

        // Se o recurso não tem usuario_id (dados antigos sem auditoria),
        // permite o acesso (modo permissivo para migração).
        if ($usuarioIdResource === null) {
            return true;
        }

        return $usuarioId === $usuarioIdResource;
    }

    /**
     * Aborta com 403 se o usuário não for o proprietário do recurso.
     *
     * @param int|null $usuarioIdResource ID do usuário dono do recurso no banco
     */
    protected function exigirPropriedade(?int $usuarioIdResource): void
    {
        if (!$this->verificarPropriedade($usuarioIdResource)) {
            http_response_code(403);
            header('Content-Type: text/html; charset=utf-8');
            echo '<h1>403 — Acesso negado</h1><p>Você não tem permissão para acessar este recurso.</p>';
            exit;
        }
    }

    protected function render(string $view, array $data = []): void
    {
        $data['navAtivo'] ??= '';
        extract($data);
        ob_start();
        require __DIR__ . '/../Views/' . $view . '.php';
        $content = (string) ob_get_clean();
        require __DIR__ . '/../Views/layout/layout.php';
    }

    protected function redirect(string $to): void
    {
        header('Location: ' . $to);
        exit;
    }
}