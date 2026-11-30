<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!canSeeParticipants()) {
    if (!isLogged()) redirect(BASE_URL . '/login.php?next=' . urlencode(current_url()));
    http_response_code(403);
    $pageTitle = 'Acesso restrito';
    require __DIR__ . '/includes/header.php';
    echo '<main class="page"><div class="empty-state" style="margin:80px auto;max-width:520px">Apenas professores e administradores podem ver a lista de participantes.</div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pdo = db();
$id = filter_input(INPUT_GET, 'atividade', FILTER_VALIDATE_INT);
$st = $pdo->prepare("SELECT a.*, e.titulo AS evento_titulo, e.id AS evento_id FROM atividades a JOIN eventos e ON e.id = a.evento_id WHERE a.id = ?");
$st->execute([$id ?: 0]);
$ativ = $st->fetch();
if (!$ativ) { http_response_code(404); die('Atividade não encontrada.'); }

// O professor vê nome e tipo; contato (e-mail/telefone) só para administradores.
$admin = isAdmin();
$ps = $pdo->prepare("SELECT u.nome, u.email, u.telefone, u.tipo, i.criado_em FROM inscricoes i JOIN usuarios u ON u.id = i.usuario_id WHERE i.atividade_id = ? ORDER BY u.nome");
$ps->execute([$ativ['id']]);
$lista = $ps->fetchAll();

if ($admin && isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="participantes-atividade-' . (int)$ativ['id'] . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Nome', 'E-mail', 'Telefone', 'Tipo', 'Inscrito em'], ';');
    foreach ($lista as $p) {
        $cel = function (string $s): string { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; };
        fputcsv($out, [$cel($p['nome']), $cel($p['email']), $cel((string)$p['telefone']), tipo_label($p['tipo']), date('d/m/Y H:i', strtotime($p['criado_em']))], ';');
    }
    exit;
}

$pageTitle = 'Participantes - ' . $ativ['titulo'];
require __DIR__ . '/includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top">
        <div><span class="eyebrow">PARTICIPANTES</span><h1><?= e($ativ['titulo']) ?></h1>
            <p class="muted"><?= e($ativ['evento_titulo']) ?> · <?= data_br($ativ['data_atividade']) ?> às <?= e(hora_hm($ativ['hora_inicio'])) ?> · <?= count($lista) ?><?= (int)$ativ['vagas'] ? ' de ' . (int)$ativ['vagas'] : '' ?> inscritos</p></div>
        <div class="top-actions">
            <?php if ($admin): ?><a class="outline-btn" href="?atividade=<?= (int)$ativ['id'] ?>&csv=1">Exportar CSV</a><?php endif; ?>
            <a href="<?= BASE_URL ?>/evento.php?id=<?= (int)$ativ['evento_id'] ?>#atividades">← Voltar ao evento</a>
        </div>
    </div>
    <?php if (!$lista): ?>
        <div class="empty-state">Ninguém se inscreveu ainda.</div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Nome</th><th>Tipo</th><?php if ($admin): ?><th>E-mail</th><th>Telefone</th><?php endif; ?><th>Inscrito em</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $n => $p): ?>
            <tr><td><?= $n + 1 ?></td><td><strong><?= e($p['nome']) ?></strong></td><td><?= e(tipo_label($p['tipo'])) ?></td>
                <?php if ($admin): ?><td><?= e($p['email']) ?></td><td><?= e($p['telefone']) ?></td><?php endif; ?>
                <td><?= date('d/m/Y H:i', strtotime($p['criado_em'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
