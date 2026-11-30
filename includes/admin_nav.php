<?php $atual = basename($_SERVER['PHP_SELF']); ?>
<nav class="admin-nav">
    <a class="<?= $atual === 'index.php' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/index.php">Painel</a>
    <a class="<?= in_array($atual, ['eventos.php', 'evento_form.php', 'atividades.php', 'atividade_form.php'], true) ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/eventos.php">Eventos e atividades</a>
    <a class="<?= $atual === 'inscricoes.php' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/inscricoes.php">Inscrições e pagamentos</a>
    <a class="<?= $atual === 'presenca.php' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/presenca.php">Presença</a>
    <a class="<?= in_array($atual, ['despesas.php', 'despesas_evento.php'], true) ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/despesas.php">Despesas</a>
    <a class="<?= $atual === 'cadastros.php' && ($_GET['tipo'] ?? 'locais') === 'locais' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/cadastros.php?tipo=locais">Locais</a>
    <a class="<?= $atual === 'cadastros.php' && ($_GET['tipo'] ?? '') === 'organizadores' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/cadastros.php?tipo=organizadores">Organizadores</a>
    <a class="<?= in_array($atual, ['parceiros.php', 'parceiro_form.php'], true) ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/parceiros.php">Parceiros</a>
    <a class="<?= $atual === 'usuarios.php' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/usuarios.php">Usuários</a>
    <a class="<?= $atual === 'mensagens.php' ? 'on' : '' ?>" href="<?= BASE_URL ?>/admin/mensagens.php">Mensagens</a>
    <a class="sair" href="<?= BASE_URL ?>/logout.php">Sair</a>
</nav>
