<?php

declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Core\Session;
use Proprietario;

class ProprietarioController extends Controller{
    public function index(array $params = []): void
    {
        $busca = trim((string) ($_GET['busca'] ?? ''));
        $pagina = $this->paginaAtual();
        $clientes = Proprietario::allWithVisitas(
            $busca,
            ($pagina - 1) * Proprietario::ITENS_POR_PAGINA,
            Proprietario::ITENS_POR_PAGINA + 1
        );
        $temProximaPagina = count($clientes) > Proprietario::ITENS_POR_PAGINA;
        if ($temProximaPagina) {
            array_pop($clientes);
        }

        $this->render('proprietarios/index', [
            'clientes'          => $clientes,
            'busca'             => $busca,
            'pagina'            => $pagina,
            'temPaginaAnterior' => $pagina > 1,
            'temProximaPagina'  => $temProximaPagina,
            'navAtivo'          => 'clientes',
        ]);
    }
    public function create(array $params = []): void
    {
        $this->render('proprietarios/index', [
            'clientes'    => Proprietario::allWithVisitas(),
            'busca'       => '',
            'cliente'     => null,
            'formCliente' => null,
            'erro'        => null,
            'modalAberto' => true,
            'navAtivo'    => 'clientes',
        ]);
    }

    public function store(array $params = []): void
    {
        $nome    = trim((string) ($_POST['nome'] ?? ''));
        $celular = trim((string) ($_POST['celular'] ?? ''));
        $obs     = trim((string) ($_POST['observacoes'] ?? ''));
        $endereco = trim((string) ($_POST['endereco'] ?? ''));

        if ($nome === '' || $celular === '' || $endereco === '') {
            $this->render('proprietarios/index', [
                'clientes'    => Proprietario::allWithVisitas(),
                'busca'       => '',
                'cliente'     => ['nome' => $nome, 'celular' => $celular, 'observacoes' => $obs, 'endereco' => $endereco],
                'formCliente' => ['nome' => $nome, 'celular' => $celular, 'observacoes' => $obs, 'endereco' => $endereco],
                'erro'        => 'Nome, celular e endereço são obrigatórios.',
                'modalAberto' => true,
                'navAtivo'    => 'clientes',
            ]);
            return;
        }

        Proprietario::create($nome, $celular, $obs !== '' ? $obs : null, $endereco);

        Session::setFlash('Cliente cadastrado com sucesso.');
        $this->redirect('/clientes');
    }
    
    public function edit(array $params): void
    {
        $cliente = Proprietario::find((int) $params['id']);

        if ($cliente === null) {
            http_response_code(404);
            echo 'Cliente não encontrado.';
            return;
        }

        $this->render('proprietarios/index', [
            'clientes'    => Proprietario::allWithVisitas(),
            'busca'       => '',
            'cliente'     => $cliente,
            'formCliente' => $cliente,
            'erro'        => null,
            'modalAberto' => true,
            'navAtivo'    => 'clientes',
        ]);
    }

    public function destroy(array $params): void
    {
        // ATENÇÃO: CASCADE no banco — exclui os cachorros (e agendamentos) do cliente (entao alertar no front)
        $cliente = Proprietario::find((int) $params['id']);
        if ($cliente === null) {
            http_response_code(404);
            echo 'Cliente não encontrado.';
            return;
        }
        $this->exigirPropriedade($cliente['usuario_id'] ?? null);

        Proprietario::delete((int) $params['id']);

        $this->redirect('/clientes');
    }

    public function update(array $params): void
    {
        $id      = (int) $params['id'];
        $cliente = Proprietario::find($id);
        if ($cliente === null) {
            http_response_code(404);
            echo 'Cliente não encontrado.';
            return;
        }
        $this->exigirPropriedade($cliente['usuario_id'] ?? null);

        $nome    = trim((string) ($_POST['nome'] ?? ''));
        $celular = trim((string) ($_POST['celular'] ?? ''));
        $obs     = trim((string) ($_POST['observacoes'] ?? ''));
        $endereco = trim((string) ($_POST['endereco'] ?? ''));

        if ($nome === '' || $celular === '' || $endereco === '') {
            $this->render('proprietarios/index', [
                'clientes'    => Proprietario::allWithVisitas(),
                'busca'       => '',
                'cliente'     => ['id' => $id, 'nome' => $nome, 'celular' => $celular, 'observacoes' => $obs, 'endereco' => $endereco],
                'formCliente' => ['id' => $id, 'nome' => $nome, 'celular' => $celular, 'observacoes' => $obs, 'endereco' => $endereco],
                'erro'        => 'Nome, celular e endereço são obrigatórios.',
                'modalAberto' => true,
                'navAtivo'    => 'clientes',
            ]);
            return;
        }

        Proprietario::update($id, $nome, $celular, $obs !== '' ? $obs : null, $endereco);

        Session::setFlash('Cliente atualizado com sucesso.');
        $this->redirect('/clientes');
    }
}