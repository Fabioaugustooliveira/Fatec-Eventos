<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

// ---------- Filtros ----------
$eventoId = filter_input(INPUT_GET, 'evento_id', FILTER_VALIDATE_INT) ?: 0;
$de  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['de'] ?? '')  ? $_GET['de']  : '';
$ate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['ate'] ?? '') ? $_GET['ate'] : '';

$where = ['1=1'];
$par = [];
if ($eventoId) { $where[] = 'e.id = ?';           $par[] = $eventoId; }
if ($de)       { $where[] = 'e.data_evento >= ?'; $par[] = $de; }
if ($ate)      { $where[] = 'e.data_evento <= ?'; $par[] = $ate; }

// Valores em centavos (inteiros) para não acumular erro de arredondamento.
$st = $pdo->prepare("SELECT e.id, e.titulo, e.data_evento, e.local, e.ativo,
        (SELECT COUNT(*) FROM inscricoes i WHERE i.evento_id = e.id AND i.status = 'pago') AS pagantes,
        (SELECT COALESCE(SUM(ROUND(i.total * 100)), 0) FROM inscricoes i WHERE i.evento_id = e.id AND i.status = 'pago') AS receita_c
    FROM eventos e WHERE " . implode(' AND ', $where) . " ORDER BY e.data_evento DESC, e.id DESC");
$st->execute($par);
$eventos = $st->fetchAll();

// Despesas dos eventos listados, agrupadas por evento
$despesas = [];
if ($eventos) {
    $ids = array_column($eventos, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $ds = $pdo->prepare("SELECT * FROM despesas WHERE evento_id IN ($in) ORDER BY data_despesa, id");
    $ds->execute(array_values($ids));
    foreach ($ds->fetchAll() as $d) $despesas[$d['evento_id']][] = $d;
}

// Totais por evento e geral
$totalReceita = 0; $totalDespesa = 0; $comDespesa = 0;
foreach ($eventos as &$ev) {
    $lista = $despesas[$ev['id']] ?? [];
    $ev['itens'] = $lista;
    $ev['receita_c'] = (int)$ev['receita_c'];
    $ev['despesa_c'] = 0;
    $ev['por_categoria'] = [];
    foreach ($lista as $d) {
        $t = (int)$d['quantidade'] * cents($d['valor_unitario']);
        $ev['despesa_c'] += $t;
        $ev['por_categoria'][$d['categoria']] = ($ev['por_categoria'][$d['categoria']] ?? 0) + $t;
    }
    arsort($ev['por_categoria']);
    $ev['saldo_c'] = $ev['receita_c'] - $ev['despesa_c'];
    $totalReceita += $ev['receita_c'];
    $totalDespesa += $ev['despesa_c'];
    if ($lista) $comDespesa++;
}
unset($ev);
$totalSaldo = $totalReceita - $totalDespesa;
$c2m = fn(int $c): string => money($c / 100);   // centavos -> "R$ 1.234,56"

// ---------- Exportar CSV ----------
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="despesas-por-evento.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Evento', 'Data do evento', 'Categoria', 'Descrição', 'Fornecedor', 'Quantidade', 'Valor unitário', 'Total', 'Data da despesa'], ';');
    $seg = fn($t) => preg_match('/^[=+\-@\t\r]/', (string)$t) ? "'" . $t : $t;   // evita fórmulas no Excel
    foreach ($eventos as $ev) {
        foreach ($ev['itens'] as $d) {
            fputcsv($o, [$seg($ev['titulo']), dmy($ev['data_evento']), categoria_despesa($d['categoria'])[0], $seg($d['descricao']), $seg((string)$d['fornecedor']),
                         (int)$d['quantidade'], number_format((float)$d['valor_unitario'], 2, ',', ''),
                         number_format(((int)$d['quantidade'] * cents($d['valor_unitario'])) / 100, 2, ',', ''), dmy($d['data_despesa'])], ';');
        }
    }
    exit;
}

$todosEventos = $pdo->query("SELECT id, titulo FROM eventos ORDER BY data_evento DESC")->fetchAll();
$qs = fn(array $extra = []) => http_build_query(array_filter(['evento_id' => $eventoId, 'de' => $de, 'ate' => $ate] + $extra));
$pageTitle = 'Despesas por evento';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top no-print"><div><span class="eyebrow">PAINEL</span><h1>Despesas por evento</h1></div>
        <div class="top-actions">
            <button type="button" class="outline-btn" onclick="window.print()">Imprimir relatório</button>
            <a class="outline-btn" href="?<?= h($qs(['csv' => 1])) ?>">Exportar CSV</a>
        </div>
    </div>
    <div class="no-print"><?php require __DIR__ . '/../includes/admin_nav.php'; ?></div>
    <?= flash_show() ?>

    <form method="get" class="filters no-print">
        <select name="evento_id"><option value="">Todos os eventos</option>
            <?php foreach ($todosEventos as $e): ?><option value="<?= (int)$e['id'] ?>" <?= $eventoId === (int)$e['id'] ? 'selected' : '' ?>><?= h($e['titulo']) ?></option><?php endforeach; ?>
        </select>
        <label class="filter-date">De<input type="date" name="de" value="<?= h($de) ?>"></label>
        <label class="filter-date">Até<input type="date" name="ate" value="<?= h($ate) ?>"></label>
        <button class="outline-btn">Filtrar</button>
        <?php if ($eventoId || $de || $ate): ?><a class="filter-clear" href="despesas.php">Limpar</a><?php endif; ?>
    </form>

    <div class="fin-summary">
        <div class="fin-card"><span>Total de despesas</span><strong><?= $c2m($totalDespesa) ?></strong><small><?= $comDespesa ?> de <?= count($eventos) ?> evento(s) com despesas lançadas</small></div>
        <div class="fin-card"><span>Receita confirmada</span><strong><?= $c2m($totalReceita) ?></strong><small>inscrições pagas</small></div>
        <div class="fin-card <?= $totalSaldo < 0 ? 'neg' : 'pos' ?>"><span>Saldo</span><strong><?= $totalSaldo < 0 ? '− ' : '' ?><?= $c2m(abs($totalSaldo)) ?></strong><small><?= $totalSaldo < 0 ? 'prejuízo no período' : 'receita menos despesas' ?></small></div>
    </div>

    <?php if (!$eventos): ?>
        <div class="empty-state">Nenhum evento encontrado para este filtro.</div>
    <?php endif; ?>

    <?php foreach ($eventos as $ev):
        $totC = max(1, $ev['despesa_c']);
        $porPart = $ev['pagantes'] > 0 ? (int)round($ev['despesa_c'] / $ev['pagantes']) : null;
    ?>
    <section class="fin-event">
        <header class="fin-event-head">
            <div>
                <h2><?= h($ev['titulo']) ?><?= $ev['ativo'] ? '' : ' <span class="pill">oculto</span>' ?></h2>
                <p class="muted"><?= dmy($ev['data_evento']) ?> · <?= h($ev['local']) ?> · <?= (int)$ev['pagantes'] ?> inscrição(ões) paga(s)</p>
            </div>
            <div class="fin-event-actions no-print">
                <a class="primary-btn small" href="despesas_evento.php?evento_id=<?= (int)$ev['id'] ?>"><?= $ev['itens'] ? 'Editar despesas' : '+ Lançar despesas' ?></a>
            </div>
        </header>

        <div class="fin-metrics">
            <div><span>Receita</span><strong><?= $c2m($ev['receita_c']) ?></strong></div>
            <div><span>Despesas</span><strong><?= $c2m($ev['despesa_c']) ?></strong></div>
            <div class="<?= $ev['saldo_c'] < 0 ? 'neg' : 'pos' ?>"><span>Saldo</span><strong><?= $ev['saldo_c'] < 0 ? '− ' : '' ?><?= $c2m(abs($ev['saldo_c'])) ?></strong></div>
            <div><span>Custo por participante</span><strong><?= $porPart === null ? '—' : $c2m($porPart) ?></strong></div>
        </div>

        <?php if ($ev['itens']): ?>
            <div class="fin-bar" role="img" aria-label="Distribuição das despesas por categoria">
                <?php foreach ($ev['por_categoria'] as $cat => $v): ?>
                    <span style="width:<?= number_format($v * 100 / $totC, 2, '.', '') ?>%;background:<?= h(categoria_despesa($cat)[1]) ?>" title="<?= h(categoria_despesa($cat)[0]) ?>: <?= h($c2m($v)) ?>"></span>
                <?php endforeach; ?>
            </div>
            <ul class="fin-legend">
                <?php foreach ($ev['por_categoria'] as $cat => $v): ?>
                    <li><i style="background:<?= h(categoria_despesa($cat)[1]) ?>"></i><span><?= h(categoria_despesa($cat)[0]) ?></span><b><?= $c2m($v) ?></b><em><?= number_format($v * 100 / $totC, 0) ?>%</em></li>
                <?php endforeach; ?>
            </ul>

            <details class="fin-details" open>
                <summary>Ver os <?= count($ev['itens']) ?> lançamento(s)</summary>
                <div class="table-wrap"><table>
                    <thead><tr><th>Data</th><th>Categoria</th><th>Descrição</th><th>Fornecedor</th><th class="num">Qtd</th><th class="num">Unitário</th><th class="num">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($ev['itens'] as $d): $t = (int)$d['quantidade'] * cents($d['valor_unitario']); ?>
                        <tr>
                            <td><?= $d['data_despesa'] ? dmy($d['data_despesa']) : '—' ?></td>
                            <td><span class="cat-badge" style="--c:<?= h(categoria_despesa($d['categoria'])[1]) ?>"><?= h(categoria_despesa($d['categoria'])[0]) ?></span></td>
                            <td><strong><?= h($d['descricao']) ?></strong></td>
                            <td><?= h($d['fornecedor'] ?: '—') ?></td>
                            <td class="num"><?= (int)$d['quantidade'] ?></td>
                            <td class="num"><?= $c2m(cents($d['valor_unitario'])) ?></td>
                            <td class="num"><strong><?= $c2m($t) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><td colspan="6">Total de despesas do evento</td><td class="num"><strong><?= $c2m($ev['despesa_c']) ?></strong></td></tr></tfoot>
                </table></div>
            </details>
        <?php else: ?>
            <p class="fin-empty">Nenhuma despesa lançada para este evento ainda.</p>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
