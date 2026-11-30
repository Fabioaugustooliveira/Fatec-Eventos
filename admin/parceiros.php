<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'excluir' && $id) {
        $pdo->prepare("DELETE FROM parceiros WHERE id = ?")->execute([$id]);
        flash('ok', 'Removido.');
    } elseif ($acao === 'alternar' && $id) {
        $pdo->prepare("UPDATE parceiros SET ativo = 1 - ativo WHERE id = ?")->execute([$id]);
        flash('ok', 'Visibilidade atualizada.');
    }
    redirect('parceiros.php');
}

$lista = $pdo->query("SELECT * FROM parceiros ORDER BY tipo, ordem, nome")->fetchAll();
$pageTitle = 'Parceiros e doadores';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1>Parceiros e doadores</h1></div><a class="primary-btn" href="parceiro_form.php">+ Novo</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <p class="admin-hint">Aparecem na aba <b>Parceiros</b> do site. <a href="../parceiros.php" target="_blank" rel="noopener">Ver página pública ↗</a></p>
    <?= flash_show() ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Nome</th><th>Tipo</th><th>Site</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $p): ?>
        <tr>
            <td><strong><?= h($p['nome']) ?></strong><?php if (trim((string)$p['descricao']) !== ''): ?><br><small class="muted"><?= h(mb_strimwidth($p['descricao'], 0, 80, '…')) ?></small><?php endif; ?></td>
            <td><?= $p['tipo'] === 'doador' ? 'Doador' : 'Parceiro' ?></td>
            <td><?= h($p['site']) ?></td>
            <td><?= $p['ativo'] ? 'Visível' : 'Oculto' ?></td>
            <td class="actions">
                <a href="parceiro_form.php?id=<?= (int)$p['id'] ?>">Editar</a>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="acao" value="alternar"><button><?= $p['ativo'] ? 'Ocultar' : 'Mostrar' ?></button></form>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="acao" value="excluir"><button class="danger" data-confirm="Excluir este registro?">Excluir</button></form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="5">Nenhum parceiro ou doador cadastrado. Clique em “+ Novo”.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
