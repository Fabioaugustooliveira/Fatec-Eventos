<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Fatec Ourinhos - Eventos';
$current = basename($_SERVER['PHP_SELF']);
$eAdmin = !empty($_SESSION['admin_id']);
$usuarioHeader = $eAdmin ? null : usuario_atual();
$primeiroNome = $usuarioHeader ? explode(' ', trim($usuarioHeader['nome']))[0] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
        <img class="brand-logo" src="<?= BASE_URL ?>/assets/img/logo-fatec-eventos.png" alt="Fatec Eventos Ourinhos">
    </a>

    <nav class="main-nav" id="mainNav">
        <a class="<?= $current === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Início</a>
        <a class="<?= $current === 'eventos.php' || $current === 'evento.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/eventos.php">Eventos</a>
        <?php if (!$eAdmin): ?>
        <a class="<?= $current === 'minhas_inscricoes.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/minhas_inscricoes.php">Minhas inscrições</a>
        <a class="<?= in_array($current, ['certificados.php', 'validar.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>/certificados.php">Certificados</a>
        <?php endif; ?>
        <a class="<?= $current === 'parceiros.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/parceiros.php">Parceiros</a>
        <a class="<?= $current === 'sobre.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/sobre.php">Sobre</a>
        <a class="<?= $current === 'contato.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/contato.php">Contato</a>
    </nav>

    <div class="header-actions">
        <button class="icon-btn" id="searchBtn" aria-label="Pesquisar">⌕</button>
        <?php if ($eAdmin): ?>
            <a class="login-btn" href="<?= BASE_URL ?>/admin/index.php">Painel</a>
        <?php elseif ($usuarioHeader): ?>
            <a class="login-btn" href="<?= BASE_URL ?>/minhas_inscricoes.php" title="<?= h($usuarioHeader['nome']) ?>">♙ <?= h($primeiroNome) ?></a>
            <a class="header-sair" href="<?= BASE_URL ?>/logout.php">Sair</a>
        <?php else: ?>
            <a class="login-btn" href="<?= BASE_URL ?>/login.php">♙ Entrar</a>
        <?php endif; ?>
        <button class="nav-toggle" id="navToggle" aria-label="Abrir menu" aria-controls="mainNav" aria-expanded="false">☰</button>
    </div>
</header>

<div class="search-panel" id="searchPanel">
    <form action="<?= BASE_URL ?>/eventos.php" method="get">
        <input type="search" name="busca" placeholder="Pesquisar eventos...">
        <button>Pesquisar</button>
    </form>
</div>
