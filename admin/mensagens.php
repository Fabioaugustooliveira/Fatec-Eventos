<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

if (isset($_GET['ler'])) {
    $id = filter_var($_GET['ler'], FILTER_VALIDATE_INT);
    if ($id) $pdo->prepare("UPDATE mensagens SET lida = 1 WHERE id = ?")->execute([$id]);
    header('Location: mensagens.php');
    exit;
}

$mensagens = $pdo->query("SELECT * FROM mensagens ORDER BY criado_em DESC")->fetchAll();
$pageTitle = 'Mensagens';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1>Mensagens</h1></div></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <div class="message-list">
    <?php foreach ($mensagens as $m): ?>
        <article class="message <?= !$m['lida'] ? 'unread' : '' ?>">
            <div><strong><?= h($m['nome']) ?></strong><span><?= h($m['email']) ?></span></div>
            <h3><?= h($m['assunto']) ?></h3>
            <p><?= nl2br(h($m['mensagem'])) ?></p>
            <small><?= date('d/m/Y H:i', strtotime($m['criado_em'])) ?></small>
            <?php if (!$m['lida']): ?><a href="?ler=<?= $m['id'] ?>">Marcar como lida</a><?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
