<?php

declare (strict_types = 1);

namespace Controllers;

use Cachorro;
use Proprietario;
use Core\Controller;
use Core\Session;

class CachorroController extends Controller
{

    public function index(array $params = []): void
    {
        $busca = trim((string) ($_GET['busca'] ?? ''));
        $pagina = $this->paginaAtual();
        $pets = Cachorro::all(
            $busca,
            ($pagina - 1) * Cachorro::ITENS_POR_PAGINA,
            Cachorro::ITENS_POR_PAGINA + 1
        );
        $temProximaPagina = count($pets) > Cachorro::ITENS_POR_PAGINA;
        if ($temProximaPagina) {
            array_pop($pets);
        }

        $this->render('pets/index', [
            'pets'          => $pets,
            'proprietarios' => Proprietario::all(),
            'busca'         => $busca,
            'pagina'        => $pagina,
            'temPaginaAnterior' => $pagina > 1,
            'temProximaPagina' => $temProximaPagina,
            'navAtivo'      => 'pets',
        ]);
    }

    public function create(array $params = []): void
    {
        $this->render('pets/index', [
            'pets'          => Cachorro::all(),
            'proprietarios' => Proprietario::all(),
            'busca'         => '',
            'petModalAberto' => true,
            'navAtivo'      => 'pets',
        ]);
    }

    public function store(array $params = []): void
    {
        $nome           = trim((string) ($_POST['nome'] ?? ''));
        $proprietarioId = (int) ($_POST['proprietario_id'] ?? 0);
        $raca           = trim((string) ($_POST['raca'] ?? ''));
        $porte          = trim((string) ($_POST['porte'] ?? ''));
        $pelagem        = trim((string) ($_POST['pelagem'] ?? ''));
        $observacoes    = trim((string) ($_POST['observacoes'] ?? ''));

        if ($nome === '' || $proprietarioId <= 0 || $porte === '') {
            $this->render('pets/index', [
                'pets'            => Cachorro::all(),
                'proprietarios'  => Proprietario::all(),
                'busca'          => '',
                'petModalAberto' => true,
                'erro'           => 'Tutor, nome do pet e porte são obrigatórios.',
                'navAtivo'       => 'pets',
            ]);
            return;
        }

        $porte = in_array($porte, ['pequeno', 'medio', 'grande'], true) ? $porte : null;

        Cachorro::create(
            $proprietarioId,
            $nome,
            $raca !== '' ? $raca : null,
            $porte,
            $pelagem !== '' ? $pelagem : null,
            $observacoes !== '' ? $observacoes : null
        );

        Session::setFlash('Pet cadastrado com sucesso.');
        $this->redirect('/pets');

    }
    public function edit(array $params): void
    {
        $pet = Cachorro::find((int) $params['id']);

        if ($pet === null) {
            http_response_code(404);
            echo 'Cachorro não encontrado.';
            return;
        }

        $this->render('pets/index', [
            'pets'            => Cachorro::all(),
            'proprietarios'  => Proprietario::all(),
            'busca'          => '',
            'petEditAberto'  => true,
            'petEdit'        => $pet,
            'erro'           => null,
            'navAtivo'       => 'pets',
        ]);
    }


    public function destroy(array $params): void
    {
        //  CASCADE no banco — excluir o cachorro apaga os agendamentos dele !!!
        $pet = Cachorro::find((int) $params['id']);
        if ($pet === null) {
            http_response_code(404);
            echo 'Cachorro não encontrado.';
            return;
        }
        $this->exigirPropriedade($pet['usuario_id'] ?? null);

        Cachorro::delete((int) $params['id']);

        $this->redirect('/pets');
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $pet = Cachorro::find($id);
        if ($pet === null) {
            http_response_code(404);
            echo 'Cachorro não encontrado.';
            return;
        }
        $this->exigirPropriedade($pet['usuario_id'] ?? null);

        $nome           = trim((string) ($_POST['nome'] ?? ''));
        $proprietarioId = (int) ($_POST['proprietario_id'] ?? 0);
        $raca           = trim((string) ($_POST['raca'] ?? ''));
        $porte          = trim((string) ($_POST['porte'] ?? ''));
        $pelagem        = trim((string) ($_POST['pelagem'] ?? ''));
        $observacoes    = trim((string) ($_POST['observacoes'] ?? ''));

        if ($nome === '' || $proprietarioId <= 0 || $porte === '') {
            $this->render('pets/index', [
                'pets'            => Cachorro::all(),
                'proprietarios'  => Proprietario::all(),
                'busca'          => '',
                'petModalAberto' => true,
                'erro'           => 'Tutor, nome do pet e porte são obrigatórios.',
                'navAtivo'       => 'pets',
            ]);
            return;
        }

        $porte = in_array($porte, ['pequeno', 'medio', 'grande'], true) ? $porte : null;

        Cachorro::update(
            $id,
            $proprietarioId,
            $nome,
            $raca !== '' ? $raca : null,
            $porte,
            $pelagem !== '' ? $pelagem : null,
            $observacoes !== '' ? $observacoes : null
        );

        Session::setFlash('Pet atualizado com sucesso.');
        $this->redirect('/pets');
    }


}
