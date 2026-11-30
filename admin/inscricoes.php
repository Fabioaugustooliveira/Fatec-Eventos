<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inscricoes.php';
requireAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'confirmar') {
        $pdo->prepare("UPDATE inscricoes SET status='pago', pago_em=?, metodo=COALESCE(metodo, 'manual') WHERE id=? AND status <> 'pago'")
            ->execute([date('Y-m-d H:i:s'), $id]);
        flash('ok', 'Pagamento confirmado. O certificado será liberado quando a presença do participante for confirmada (Painel > Presença).');
    } elseif ($acao === 'cancelar') {
        $pdo->prepare("UPDATE inscricoes SET status='cancelado' WHERE id=?")->execute([$id]);
        flash('ok', 'Inscrição cancelada.');
    }
    redirect('inscricoes.php' . (!empty($_POST['volta']) ? '?' . ltrim((string)$_POST['volta'], '?') : ''));
}

$eventoId = filter_input(INPUT_GET, 'evento_id', FILTER_VALIDATE_INT) ?: 0;
$status = $_GET['status'] ?? '';
if (!isset(STATUS_INSCRICAO[$status])) $status = '';

$where = ['1=1'];
$par = [];
if ($eventoId) { $where[] = 'i.evento_id = ?'; $par[] = $eventoId; }
if ($status)   { $where[] = 'i.status = ?';    $par[] = $status; }

$st = $pdo->prepare("SELECT i.*, u.nome AS usuario_nome, u.email AS usuario_email, u.perfil, e.titulo AS evento_titulo
                       FROM inscricoes i JOIN usuarios u ON u.id = i.usuario_id JOIN eventos e ON e.id = i.evento_id
                      WHERE " . implode(' AND ', $where) . " ORDER BY i.criado_em DESC, i.id DESC");
$st->execute($par);
$lista = $st->fetchAll();

$escolhidas = atividades_das_inscricoes($pdo, array_column($lista, 'id'));

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inscricoes.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Código', 'Evento', 'Nome', 'E-mail', 'Perfil', 'Atividades', 'Total', 'Status', 'Método', 'Inscrito em', 'Pago em', 'Presença'], ';');
    foreach ($lista as $i) {
        // evita injeção de fórmulas ao abrir no Excel
        $seg = fn($t) => preg_match('/^[=+\-@]/', (string)$t) ? "'" . $t : $t;
        fputcsv($o, [$i['codigo'], $seg($i['evento_titulo']), $seg($i['usuario_nome']), $i['usuario_email'], $i['perfil'], $seg(implode(' | ', array_map(fn($x) => $x['titulo'], $escolhidas[$i['id']] ?? []))),
                     number_format((float)$i['total'], 2, ',', ''), STATUS_INSCRICAO[$i['status']], $i['metodo'], $i['criado_em'], $i['pago_em'], $i['presente'] ? 'Presente' : 'Não confirmada'], ';');
    }
    exit;
}

$eventos = $pdo->query("SELECT id, titulo FROM eventos ORDER BY data_evento DESC")->fetchAll();
$volta = http_build_query(array_filter(['evento_id' => $eventoId, 'status' => $status]));
$pageTitle = 'Inscrições e pagamentos';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1>Inscrições e pagamentos</h1></div>
        <a class="outline-btn" href="?<?= h(http_build_query(array_filter(['evento_id' => $eventoId, 'status' => $status, 'csv' => 1]))) ?>">Exportar CSV</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <?= flash_show() ?>

    <form method="get" class="filters">
        <select name="evento_id"><option value="">Todos os eventos</option>
            <?php foreach ($eventos as $e): ?><option value="<?= (int)$e['id'] ?>" <?= $eventoId === (int)$e['id'] ? 'selected' : '' ?>><?= h($e['titulo']) ?></option><?php endforeach; ?>
        </select>
        <select name="status"><option value="">Todos os status</option>
            <?php foreach (STATUS_INSCRICAO as $k => $r): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= h($r) ?></option><?php endforeach; ?>
        </select>
        <button class="outline-btn">Filtrar</button>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Participante</th><th>Evento</th><th>Total</th><th>Status</th><th>Datas</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $i): ?>
        <tr>
            <td><strong><?= h($i['usuario_nome']) ?></strong><br><small class="muted"><?= h($i['usuario_email']) ?> · <?= h(PERFIS[$i['perfil']] ?? $i['perfil']) ?></small></td>
            <td><strong><?= h($i['evento_titulo']) ?></strong><?php if (!empty($escolhidas[$i['id']])): ?><br><small class="muted"><?= h(implode(' · ', array_map(fn($x) => $x['titulo'] . (quando_atividade($x) ? ' (' . quando_atividade($x) . ')' : ''), $escolhidas[$i['id']]))) ?></small><?php endif; ?></td>
            <td><?= (float)$i['total'] > 0 ? money($i['total']) : 'Gratuito' ?><?= $i['metodo'] ? '<br><small class="muted">' . h($i['metodo']) . '</small>' : '' ?></td>
            <td><span class="badge status-<?= h($i['status']) ?>"><?= h(STATUS_INSCRICAO[$i['status']]) ?></span><?php if ($i['status'] === 'pago'): ?><br><span class="badge <?= $i['presente'] ? 'status-pago' : 'status-pendente' ?>" style="margin-top:6px"><?= $i['presente'] ? 'Presente' : 'Presença pendente' ?></span><?php endif; ?></td>
            <td><small>Inscrito: <?= dmy($i['criado_em'], 'd/m/Y H:i') ?><?= $i['pago_em'] ? '<br>Pago: ' . dmy($i['pago_em'], 'd/m/Y H:i') : '' ?><br><?= h($i['codigo']) ?></small></td>
            <td class="actions">
                <?php if ($i['status'] !== 'pago'): ?>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="acao" value="confirmar"><input type="hidden" name="volta" value="<?= h($volta) ?>"><button data-confirm="Confirmar o recebimento deste pagamento?">Confirmar pagamento</button></form>
                <?php else: ?>
                <a href="<?= BASE_URL ?>/admin/presenca.php?evento_id=<?= (int)$i['evento_id'] ?>#i<?= (int)$i['id'] ?>">Presença</a>
                <?php if ($i['presente']): ?><a href="<?= BASE_URL ?>/certificado.php?c=<?= urlencode($i['codigo']) ?>" target="_blank" rel="noopener">Certificado</a><?php endif; ?>
                <?php endif; ?>
                <?php if ($i['status'] !== 'cancelado'): ?>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="volta" value="<?= h($volta) ?>"><button class="danger" data-confirm="Cancelar esta inscrição?">Cancelar</button></form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="6">Nenhuma inscrição encontrada.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
