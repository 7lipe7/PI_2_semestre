<?php

declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Core\Csrf;
use Core\Session;
use Usuario;
use TentativaLogin;


class AuthController extends Controller
{


    /** Tentativas malsucedidas antes do bloqueio (por login+IP). */
    private const MAX_TENTATIVAS = 5;

    /** Janela, em minutos, na qual as tentativas são contadas. */
    private const JANELA_BLOQUEIO_MIN = 15;

    public function form(array $params = []): void
    {
        $this->renderLimpo('auth/login', [
            'erro'    => Session::getFlash(),
            'usuario' => Session::pegarLoginTentativa(),
            'navAtivo' => '',
        ]);
    }

    public function login(array $params = []): void
    {
        Csrf::exigir();

        $inicioLogin = hrtime(true);
        $login = trim((string) ($_POST['login'] ?? ''));
        $senha = (string) ($_POST['senha'] ?? '');

        // Devolve o que foi digitado ao formulário: sem isso o campo volta
        // vazio e o usuário não percebe que o navegador (autofill) mandou
        // outro valor — foi exatamente o que causou o "não consigo logar".
        Session::guardarLoginTentativa($login);

        if ($login === '' || $senha === '') {
            Session::setFlash('Informe usuário e senha.');

            $this->redirect('/login');
        }

        // Bloqueio de força bruta: conta tentativas malsucedidas recentes
        // do mesmo login vindas do mesmo IP, dentro da janela.
        $ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $inicioContagem = hrtime(true);
        $tentativas = TentativaLogin::contar($login, $ip, self::JANELA_BLOQUEIO_MIN);
        $tempoContagem = (hrtime(true) - $inicioContagem) / 1_000_000;

        if ($tentativas >= self::MAX_TENTATIVAS) {
            // Não dizemos quantas faltam nem distinguimos login existente de
            // inexistente — a mesma mensagem para qualquer motivo de recusa.
            Session::setFlash('Muitas tentativas. Aguarde alguns minutos e tente de novo.');

            $this->redirect('/login');
        }

        $inicioBuscaUsuario = hrtime(true);
        $usuario = Usuario::findByLogin($login);
        $tempoBuscaUsuario = (hrtime(true) - $inicioBuscaUsuario) / 1_000_000;


        if ($usuario === null) {
            // Sem usuário não há hash de verificação — o fluxo abaixo é
            // idêntico para login legítimo e para quem errou: registra a
            // tentativa (bloqueio de força bruta) e informa genericamente
            // "inválido".
            TentativaLogin::registrar($login, $ip);

            Session::setFlash('Usuário ou senha inválidos.');

            $this->redirect('/login');
        }

        $inicioVerificacaoSenha = hrtime(true);
        if (!Usuario::verificarSenha($usuario, $senha)) {
            TentativaLogin::registrar($login, $ip);

            Session::setFlash('Usuário ou senha inválidos.');

            $this->redirect('/login');
        }
        $tempoVerificacaoSenha = (hrtime(true) - $inicioVerificacaoSenha) / 1_000_000;

        // Login confirmado: o histórico de erros é zerado, para que o próximo
        // erro do usuário legítimo comece do zero em vez de herdar as
        // tentativas de um ataque anterior.
        $inicioLimpeza = hrtime(true);
        TentativaLogin::limpar($login, $ip);
        $tempoLimpeza = (hrtime(true) - $inicioLimpeza) / 1_000_000;

        header('Server-Timing: login;dur=' . number_format((hrtime(true) - $inicioLogin) / 1_000_000, 2, '.', '')
            . ', attempts;dur=' . number_format($tempoContagem, 2, '.', '')
            . ', user;dur=' . number_format($tempoBuscaUsuario, 2, '.', '')
            . ', password;dur=' . number_format($tempoVerificacaoSenha, 2, '.', '')
            . ', cleanup;dur=' . number_format($tempoLimpeza, 2, '.', ''));

        // Login confirmado: descarta a tentativa guardada e troca o id
        Session::pegarLoginTentativa();
        Session::regenerar();
        Session::put('usuario_id', (int) $usuario['id']);
        Session::put('usuario_nome', (string) $usuario['nome']);
        Session::marcarAtividade();

        Session::setFlash("Login efetuado com sucesso.\nSeja Bem-vindo(a)!");
        $this->redirect('/');
    }

    public function logout(array $params = []): void
    {
        Csrf::exigir();

        Session::destruir();

        $this->redirect('/login');
    }

    /** Tela sem a sidebar do layout principal. */
    private function renderLimpo(string $view, array $data = []): void
    {
        $data['navAtivo'] ??= '';

        extract($data);

        require __DIR__ . '/../Views/' . $view . '.php';
    }
}
