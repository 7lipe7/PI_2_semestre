<?php

declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Core\Session;
use Agendamento;

class HomeController extends Controller
{
    public function index(array $params = []): void
    {
        $hoje = date('Y-m-d');

        // $_GET pode chegar como array (ex.: ?data[]=...): só aceita string
        $dataInformada = $_GET['data'] ?? null;
        $data = $this->dataSelecionada(is_string($dataInformada) ? $dataInformada : null) ?? $hoje;

        $inicioConsulta = hrtime(true);
        $agendamentos = Agendamento::byData($data, (int) (Session::get('usuario_id') ?? 0));
        $tempoConsulta = (hrtime(true) - $inicioConsulta) / 1_000_000;

        header('Server-Timing: agenda;dur=' . number_format($tempoConsulta, 2, '.', ''));

        $this->render('home/home', [
            'agendamentos'    => $agendamentos,
            'resumo'          => Agendamento::resumoPorStatus($agendamentos),
            'dataSelecionada' => $data,
            'dataHoje'        => $hoje,
            'dataAnterior'    => date('Y-m-d', strtotime($data . ' -1 day')),
            'dataProxima'     => date('Y-m-d', strtotime($data . ' +1 day')),
            'ehHoje'          => $data === $hoje,
            'navAtivo'        => 'home',
        ]);
    }

    /**
     * Valida o ?data=Y-m-d vindo da URL (navegação ontem/amanhã do dashboard).
     * Retorna null quando ausente ou inválida — a agenda volta a mostrar hoje.
     */
    private function dataSelecionada(?string $data): ?string
    {
        $data = trim((string) $data);

        if ($data === '') {
            return null;
        }

        $valida = \DateTime::createFromFormat('Y-m-d', $data);

        return ($valida && $valida->format('Y-m-d') === $data) ? $data : null;
    }
}
