<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {
    csrf_check();
    $id = filter_var($_POST['excluir'], FILTER_VALIDATE_INT);
    if ($id) {
        $tem = $pdo->prepare("SELECT COUNT(*) FROM inscricoes WHERE evento_id = ?");
        $tem->execute([$id]);
        if ((int)$tem->fetchColumn() > 0) {
            flash('erro', 'Este evento já tem inscrições e não pode ser excluído (isso apagaria certificados). Use "Ocultar" no cadastro do evento.');
        } else {
            $pdo->prepare("DELETE FROM eventos WHERE id = ?")->execute([$id]);
            flash('ok', 'Evento excluído.');
        }
    }
    redirect('eventos.php');
}

$eventos = $pdo->query("SELECT e.*,
        (SELECT COUNT(*) FROM atividades a WHERE a.evento_id = e.id) AS qtd_atividades,
        (SELECT COUNT(*) FROM inscricoes i WHERE i.evento_id = e.id AND i.status IN ('pago','aguardando')) AS ocupadas
    FROM eventos e ORDER BY e.data_evento DESC, e.hora DESC")->fetchAll();
$pageTitle = 'Gerenciar Eventos';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1>Eventos e atividades</h1></div><a class="primary-btn" href="evento_form.php">+ Novo evento</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <?= flash_show() ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Evento</th><th>Data</th><th>Local</th><th>Valor</th><th>Vagas</th><th>Atividades</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($eventos as $e): ?>
        <tr>
            <td><strong><?= h($e['titulo']) ?></strong></td>
            <td><?= dmy($e['data_evento']) ?> <?= date('H:i', strtotime($e['hora'])) ?></td>
            <td><?= h($e['local']) ?></td>
            <td><?= (float)$e['valor'] > 0 ? money($e['valor']) : 'Gratuito' ?></td>
            <td><a href="inscricoes.php?evento_id=<?= (int)$e['id'] ?>"><?= (int)$e['ocupadas'] ?><?= (int)$e['vagas'] > 0 ? ' / ' . (int)$e['vagas'] : '' ?></a></td>
            <td><a class="pill" href="atividades.php?evento_id=<?= (int)$e['id'] ?>"><?= (int)$e['qtd_atividades'] ?> · gerenciar</a></td>
            <td><?= $e['ativo'] ? 'Ativo' : 'Oculto' ?></td>
            <td class="actions">
                <a href="atividades.php?evento_id=<?= (int)$e['id'] ?>">Atividades</a>
                <a href="presenca.php?evento_id=<?= (int)$e['id'] ?>">Presença</a>
                <a href="despesas_evento.php?evento_id=<?= (int)$e['id'] ?>">Despesas</a>
                <a href="evento_form.php?id=<?= (int)$e['id'] ?>">Editar</a>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="excluir" value="<?= (int)$e['id'] ?>"><button class="danger" data-confirm="Excluir este evento, suas atividades e despesas?">Excluir</button></form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$eventos): ?><tr><td colspan="8">Nenhum evento cadastrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
