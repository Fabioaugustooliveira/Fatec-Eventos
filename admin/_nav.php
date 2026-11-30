<?php
// Menu interno do painel. Defina $adminTab antes de incluir.
$adminTab = $adminTab ?? '';
$tabs = [
    'painel'   => ['index.php', 'Painel'],
    'eventos'  => ['eventos.php', 'Eventos e atividades'],
    'usuarios' => ['usuarios.php', 'Usuários'],
    'mensagens'=> ['mensagens.php', 'Mensagens'],
];
?>
<nav class="admin-tabs" aria-label="Painel administrativo">
    <?php foreach ($tabs as $k => [$href, $label]): ?>
        <a class="<?= $adminTab === $k ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/<?= $href ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
