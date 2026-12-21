<?php

/**
 * Layout principal (MVC).
 *
 *   $content  → HTML da view da página
 *   $navAtivo → item ativo do menu ('home', 'agendamentos', 'pets', 'clientes')
 */

$navAtivo ??= '';

$paginas = [
    'home'         => ['Dashboard', 'Visão geral do pet shop'],
    'agendamentos' => ['Agendamentos', 'Banhos e tosas marcados'],
    'pets'         => ['Pets', 'Cães cadastrados'],
    'clientes'     => ['Clientes', 'Proprietários cadastrados'],
    'servicos'     => ['Serviços', 'Catálogo e valores']

];

[$titulo, $subtitulo] = $paginas[$navAtivo] ?? $paginas['home'];
$notificacaoSucesso = \Core\Session::getFlash();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= \Core\e($titulo) ?> — Amora Banho e Tosa</title>

    <link rel="icon" href="/assets/icon/favicon-amora.ico" type="image/x-icon">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>

    <!-- Bootstrap (SRI: garante que o arquivo do CDN chegou intacto) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" fetchpriority="high" crossorigin="anonymous"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB">

    <!-- CSS do projeto (?v= força o navegador a buscar a versão nova) -->
    <?php
    $cssPath = ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/assets/css/index.css';
    $cssVersion = is_file($cssPath) ? filemtime($cssPath) : '1';
    ?>
    <link rel="stylesheet" href="/assets/css/index.css?v=<?= $cssVersion ?>">
</head>

<body class="admin-body">
    <?php if ($notificacaoSucesso !== null): ?>
        <div class="app-notice" id="appNotice" role="status" aria-live="polite">
            <i data-lucide="circle-check" aria-hidden="true"></i>
            <span><?= \Core\e($notificacaoSucesso) ?></span>
            <button type="button" class="app-notice__close" aria-label="Fechar notificação">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
        </div>
    <?php endif; ?>

    <aside class="sidebar d-flex flex-column min-vh-100 position-fixed top-0 start-0 p-3" aria-label="Navegação principal">

        <div class="sidebar-header d-flex align-items-center gap-3">
            <div class="sidebar-logo" aria-hidden="true">
          <img src="/assets/img/amora.webp" alt="Logo Amora" width="40px">
            </div>

            <div class="sidebar-title">
                <h2>Amora Banho e Tosa</h2>
                <p>Painel de controle</p>
            </div>
        </div>

        <nav class="sidebar-nav d-flex flex-column gap-1">


            <a href="/" class="nav-item d-flex align-items-center gap-3 text-decoration-none<?= $navAtivo === 'home' ? ' active' : '' ?>" <?= $navAtivo === 'home' ? ' aria-current="page"' : '' ?>>
                <i class="nav-icon" data-lucide="layout-dashboard" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>

            <a href="/agendamentos" class="nav-item d-flex align-items-center gap-3 text-decoration-none<?= $navAtivo === 'agendamentos' ? ' active' : '' ?>" <?= $navAtivo === 'agendamentos' ? ' aria-current="page"' : '' ?>>
                <i class="nav-icon" data-lucide="calendar-days" aria-hidden="true"></i>
                <span>Agendamentos</span>
            </a>

            <a href="/pets" class="nav-item d-flex align-items-center gap-3 text-decoration-none<?= $navAtivo === 'pets' ? ' active' : '' ?>" <?= $navAtivo === 'pets' ? ' aria-current="page"' : '' ?>>
                <i class="nav-icon" data-lucide="dog" aria-hidden="true"></i>
                <span>Pets</span>
            </a>
            <a href="/servicos" class="nav-item d-flex align-items-center gap-3 text-decoration-none<?= $navAtivo === 'servicos' ? ' active' : '' ?>" <?= $navAtivo === 'servicos' ? ' aria-current="page"' : '' ?>>
                <i class="nav-icon" data-lucide="scissors" aria-hidden="true"></i>
                <span>Serviços</span>
            </a>

            <a href="/clientes" class="nav-item d-flex align-items-center gap-3 text-decoration-none<?= $navAtivo === 'clientes' ? ' active' : '' ?>" <?= $navAtivo === 'clientes' ? ' aria-current="page"' : '' ?>>
                <i class="nav-icon" data-lucide="users-round" aria-hidden="true"></i>
                <span>Clientes</span>
            </a>

            <form method="post" action="/logout" id="logoutForm">
                <?= \Core\Csrf::campo() ?>
                <button type="button" class="nav-item d-flex align-items-center gap-3 text-decoration-none w-100 border-0 bg-transparent" id="logoutModalOpen">
                    <i class="nav-icon" data-lucide="log-out" aria-hidden="true"></i>
                    <span>Sair</span>
                </button>
            </form>



        </nav>

        <div class="sidebar-footer d-flex gap-2 mt-auto">
            <span>v1.0.01</span>
            <span aria-hidden="true">•</span>
            <span>amora banho e tosa</span>
        </div>

    </aside>

    <div class="cliente-modal-backdrop logout-modal-backdrop hidden" id="logoutModalBackdrop" aria-hidden="true">
        <section class="cliente-modal logout-modal" role="dialog" aria-modal="true" aria-labelledby="logoutModalMessage">
            <button type="button" class="logout-modal__close" id="logoutModalClose" aria-label="Fechar confirmação">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
            <i class="logout-modal__decoration logout-modal__decoration--top" data-lucide="paw-print" aria-hidden="true"></i>
            <div class="logout-modal__icon" aria-hidden="true">
                <i data-lucide="paw-print"></i>
            </div>
            <h2 id="logoutModalMessage">Você tem certeza que deseja sair?</h2>
            <p class="logout-modal__subtitle">Suas alterações não serão salvas.</p>
            <div class="logout-modal__divider"></div>
            <div class="logout-modal__actions">
                <button type="button" class="logout-modal__cancel" id="logoutModalCancel">
                    <i data-lucide="log-in" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="logout-modal__confirm" form="logoutForm">
                    <i data-lucide="log-out" aria-hidden="true"></i>
                    <span>Sair</span>
                </button>
            </div>
        </section>
    </div>

    <div class="cliente-modal-backdrop delete-confirm-backdrop hidden" id="deleteConfirmBackdrop" aria-hidden="true">
        <section class="cliente-modal delete-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="deleteConfirmTitle" aria-describedby="deleteConfirmMessage">
            <div class="delete-confirm-modal__icon" aria-hidden="true">
                <i data-lucide="trash-2"></i>
            </div>
            <h2 id="deleteConfirmTitle"></h2>
            <p id="deleteConfirmMessage"></p>
            <div class="logout-modal__divider"></div>
            <div class="delete-confirm-modal__actions">
                <button type="button" class="cliente-modal__cancel" id="deleteConfirmCancel">Cancelar</button>
                <button type="button" class="delete-confirm-modal__delete" id="deleteConfirmSubmit">Deletar</button>
            </div>
        </section>
    </div>

    <header class="page-header d-flex align-items-center">
        <button type="button" class="sidebar-toggle" aria-label="Abrir menu" aria-expanded="false">
            <i data-lucide="menu"></i>
        </button>

        <div class="page-header__text container-fluid px-0">
            <h1 class="page-header__title"><?= \Core\e($titulo) ?></h1>
            <p class="page-header__subtitle"><?= \Core\e($subtitulo) ?></p>
        </div>

        <?php if ($navAtivo === 'agendamentos' || $navAtivo === 'clientes' || $navAtivo === 'pets' || $navAtivo === 'servicos'): ?>
            <div class="page-header__actions">
                <?php if ($navAtivo === 'agendamentos'): ?>
                    <a href="/agendamentos/historico" class="btn clientes-new-btn page-header__action">
                        <i data-lucide="history"></i>
                        <span>Histórico</span>
                    </a>

                <?php elseif ($navAtivo === 'clientes'): ?>
                    <a href="/clientes/novo" class="btn clientes-new-btn page-header__action">
                        <i data-lucide="plus"></i>
                        <span>Novo cliente</span>
                    </a>
                <?php elseif ($navAtivo === 'pets'): ?>
                    <button type="button" class="btn clientes-new-btn page-header__action" id="novoPetBtn">
                        <i data-lucide="plus"></i>
                        <span>Novo pet</span>
                    </button>
                <?php elseif ($navAtivo === 'servicos'): ?>
                    <button type="button" class="btn clientes-new-btn page-header__action" data-servico-modal-open>
                        <i data-lucide="plus"></i>
                        <span>Novo serviço</span>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </header>

    <?php /** @var string $content HTML gerado por Core\Controller::render(). */ ?>
    <main>
        <?= $content ?>
    </main>

    <!-- Bootstrap JavaScript (SRI) -->
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"></script>

    <!-- Lucide Icons (SRI) -->
    <script defer src="https://unpkg.com/lucide@1.48.0/dist/umd/lucide.min.js" crossorigin="anonymous"
        integrity="sha384-Hh7C333mXel+qppGoFs4qAOXp7h67eur4XsQVF2bvHAM3MQ4DX4cQI7oRCzb98J4"></script>
    <?php
    $adminJsPath = ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/assets/js/admin.js';
    $adminJsVersion = is_file($adminJsPath) ? filemtime($adminJsPath) : '1';
    ?>
    <script src="/assets/js/admin.js?v=<?= $adminJsVersion ?>" defer></script>
</body>

</html>