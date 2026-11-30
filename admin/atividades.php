<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inscricoes.php';
requireAdmin();
$pdo = db();

$eventoId = filter_input(INPUT_GET, 'evento_id', FILTER_VALIDATE_INT);
$st = $pdo->prepare("SELECT * FROM eventos WHERE id = ?");
$st->execute([$eventoId]);
$evento = $st->fetch();
if (!$evento) die('Evento não encontrado.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aid = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';
    $chk = $pdo->prepare("SELECT * FROM atividades WHERE id = ? AND evento_id = ?");
    $chk->execute([$aid, $eventoId]);
    $a = $chk->fetch();

    if ($a && $acao === 'alternar') {
        $pdo->prepare("UPDATE atividades SET ativo = ? WHERE id = ?")->execute([$a['ativo'] ? 0 : 1, $aid]);
        flash('ok', $a['ativo'] ? 'Atividade ocultada do site.' : 'Atividade publicada.');
    } elseif ($a && $acao === 'excluir') {
        $pdo->prepare("DELETE FROM atividades WHERE id = ?")->execute([$aid]);
        flash('ok', 'Atividade excluída.');
    }
    redirect('atividades.php?evento_id=' . $eventoId);
}

$st = $pdo->prepare("SELECT * FROM atividades WHERE evento_id = ? ORDER BY ordem ASC, id ASC");
$st->execute([$eventoId]);
$atividades = $st->fetchAll();

$pageTitle = 'Atividades - ' . $evento['titulo'];
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top">
        <div><span class="eyebrow">PROGRAMAÇÃO DO CURSO</span><h1><?= h($evento['titulo']) ?></h1></div>
        <a class="primary-btn" href="atividade_form.php?evento_id=<?= (int)$eventoId ?>">+ Nova atividade</a>
    </div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <p class="admin-hint">O participante escolhe as atividades que quer fazer na inscrição. Elas não têm preço (o pagamento é pelo curso inteiro) e cada uma tem horário e vagas próprios. Cadastre quantas precisar.
        <a href="../evento.php?id=<?= (int)$eventoId ?>" target="_blank" rel="noopener">Ver página pública ↗</a></p>
    <?= flash_show() ?>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Atividade</th><th>Data</th><th>Horário</th><th>Local</th><th>Vagas (ocupadas)</th><th>Ordem</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($atividades as $a): ?>
        <tr>
            <td><strong><?= h($a['titulo']) ?></strong><?php if (trim((string)$a['descricao']) !== ''): ?><br><small class="muted"><?= h(mb_strimwidth($a['descricao'], 0, 90, '…')) ?></small><?php endif; ?></td>
            <td><?= !empty($a['data_atividade']) ? dmy($a['data_atividade']) : '—' ?></td>
            <td><?= !empty($a['hora']) ? date('H:i', strtotime($a['hora'])) : '—' ?></td>
            <td><?= trim((string)($a['local'] ?? '')) !== '' ? h($a['local']) : '<small class="muted">do evento</small>' ?></td>
            <td><?= (int)$a['vagas'] > 0 ? vagas_ocupadas_atividade($pdo, (int)$a['id']) . ' / ' . (int)$a['vagas'] : vagas_ocupadas_atividade($pdo, (int)$a['id']) . ' (ilimitadas)' ?></td>
            <td><?= (int)$a['ordem'] ?></td>
            <td><?= $a['ativo'] ? 'Publicada' : 'Oculta' ?></td>
            <td class="actions">
                <a href="atividade_form.php?evento_id=<?= (int)$eventoId ?>&id=<?= (int)$a['id'] ?>">Editar</a>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="acao" value="alternar"><button><?= $a['ativo'] ? 'Ocultar' : 'Publicar' ?></button></form>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="acao" value="excluir"><button class="danger" data-confirm="Excluir esta atividade?">Excluir</button></form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$atividades): ?><tr><td colspan="8">Nenhuma atividade ainda. Clique em “+ Nova atividade”.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <p class="admin-hint"><a href="eventos.php">← Voltar para eventos</a></p>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
