<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

$eventoId = filter_input(INPUT_GET, 'evento_id', FILTER_VALIDATE_INT) ?: (int)($_POST['evento_id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM eventos WHERE id = ?");
$st->execute([$eventoId]);
$evento = $st->fetch();
if (!$evento) redirect('despesas.php');

$self = 'despesas_evento.php?evento_id=' . $eventoId;
$erro = '';
$editarId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT) ?: 0;

$form = ['id' => 0, 'categoria' => 'aluguel', 'descricao' => '', 'fornecedor' => '', 'quantidade' => 1, 'valor' => '', 'data_despesa' => date('Y-m-d')];

// Carrega uma despesa para editar
if ($editarId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $q = $pdo->prepare("SELECT * FROM despesas WHERE id = ? AND evento_id = ?");
    $q->execute([$editarId, $eventoId]);
    if ($d = $q->fetch()) {
        $form = ['id' => (int)$d['id'], 'categoria' => $d['categoria'], 'descricao' => $d['descricao'], 'fornecedor' => (string)$d['fornecedor'],
                 'quantidade' => (int)$d['quantidade'], 'valor' => centavos_para_campo(cents($d['valor_unitario'])), 'data_despesa' => (string)$d['data_despesa']];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'excluir') {
        $pdo->prepare("DELETE FROM despesas WHERE id = ? AND evento_id = ?")->execute([(int)($_POST['id'] ?? 0), $eventoId]);
        flash('ok', 'Despesa excluída.');
        redirect($self);
    }

    if ($acao === 'salvar') {
        $form = [
            'id' => (int)($_POST['id'] ?? 0),
            'categoria' => $_POST['categoria'] ?? '',
            'descricao' => trim($_POST['descricao'] ?? ''),
            'fornecedor' => trim($_POST['fornecedor'] ?? ''),
            'quantidade' => (int)($_POST['quantidade'] ?? 0),
            'valor' => trim($_POST['valor'] ?? ''),
            'data_despesa' => trim($_POST['data_despesa'] ?? ''),
        ];
        $valorC = valor_para_centavos($form['valor']);
        $dataOk = $form['data_despesa'] === '' || (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['data_despesa']);

        if (!isset(CATEGORIAS_DESPESA[$form['categoria']])) {
            $erro = 'Escolha a categoria da despesa.';
        } elseif ($form['descricao'] === '' || mb_strlen($form['descricao']) > 180) {
            $erro = 'Descreva a despesa (até 180 caracteres). Ex.: aluguel de 100 cadeiras.';
        } elseif (mb_strlen($form['fornecedor']) > 160) {
            $erro = 'O fornecedor pode ter no máximo 160 caracteres.';
        } elseif ($form['quantidade'] < 1 || $form['quantidade'] > 100000) {
            $erro = 'A quantidade precisa ser um número inteiro maior que zero.';
        } elseif ($valorC === null) {
            $erro = 'Valor inválido. Use vírgula nos centavos, por exemplo 1.500,00 ou 45,90.';
        } elseif (!$dataOk) {
            $erro = 'Data inválida.';
        } else {
            $valorDec = number_format($valorC / 100, 2, '.', '');
            $dados = [$form['categoria'], $form['descricao'], $form['fornecedor'] ?: null, $form['quantidade'], $valorDec, $form['data_despesa'] ?: null];
            if ($form['id']) {
                $pdo->prepare("UPDATE despesas SET categoria=?, descricao=?, fornecedor=?, quantidade=?, valor_unitario=?, data_despesa=? WHERE id=? AND evento_id=?")
                    ->execute([...$dados, $form['id'], $eventoId]);
                flash('ok', 'Despesa atualizada.');
            } else {
                $pdo->prepare("INSERT INTO despesas (categoria, descricao, fornecedor, quantidade, valor_unitario, data_despesa, evento_id, criado_em) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([...$dados, $eventoId, date('Y-m-d H:i:s')]);
                flash('ok', 'Despesa lançada.');
            }
            redirect($self);
        }
    }
}

$ds = $pdo->prepare("SELECT * FROM despesas WHERE evento_id = ? ORDER BY data_despesa DESC, id DESC");
$ds->execute([$eventoId]);
$lista = $ds->fetchAll();
$totalC = 0; $porCat = [];
foreach ($lista as $d) {
    $t = (int)$d['quantidade'] * cents($d['valor_unitario']);
    $totalC += $t;
    $porCat[$d['categoria']] = ($porCat[$d['categoria']] ?? 0) + $t;
}
arsort($porCat);

$rc = $pdo->prepare("SELECT COALESCE(SUM(ROUND(total * 100)), 0) FROM inscricoes WHERE evento_id = ? AND status = 'pago'");
$rc->execute([$eventoId]);
$receitaC = (int)$rc->fetchColumn();
$saldoC = $receitaC - $totalC;
$c2m = fn(int $c): string => money($c / 100);

$pageTitle = 'Despesas - ' . $evento['titulo'];
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow"><?= h($evento['titulo']) ?> · <?= dmy($evento['data_evento']) ?></span><h1>Despesas do evento</h1></div><a href="despesas.php">← Voltar ao relatório</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <?= flash_show() ?>

    <div class="fin-summary">
        <div class="fin-card"><span>Despesas lançadas</span><strong><?= $c2m($totalC) ?></strong><small><?= count($lista) ?> lançamento(s)</small></div>
        <div class="fin-card"><span>Receita confirmada</span><strong><?= $c2m($receitaC) ?></strong><small>inscrições pagas</small></div>
        <div class="fin-card <?= $saldoC < 0 ? 'neg' : 'pos' ?>"><span>Saldo</span><strong><?= $saldoC < 0 ? '− ' : '' ?><?= $c2m(abs($saldoC)) ?></strong><small><?= $saldoC < 0 ? 'prejuízo até agora' : 'receita menos despesas' ?></small></div>
    </div>

    <form class="form-card wide despesa-form" method="post" id="form-despesa">
        <h2><?= $form['id'] ? 'Editar despesa' : 'Lançar nova despesa' ?></h2>
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="evento_id" value="<?= (int)$eventoId ?>">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
        <div class="form-grid">
            <label>Categoria *
                <select name="categoria" required>
                    <?php foreach (CATEGORIAS_DESPESA as $k => [$rotulo]): ?><option value="<?= h($k) ?>" <?= $form['categoria'] === $k ? 'selected' : '' ?>><?= h($rotulo) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Descrição *<input name="descricao" value="<?= h($form['descricao']) ?>" required maxlength="180" placeholder="Ex.: Aluguel de 100 cadeiras, coffee break, banner da entrada"></label>
            <label>Fornecedor (opcional)<input name="fornecedor" value="<?= h($form['fornecedor']) ?>" maxlength="160" placeholder="Ex.: Locadora Silva, Gráfica Rápida"></label>
            <label>Data da despesa<input type="date" name="data_despesa" value="<?= h($form['data_despesa']) ?>"></label>
            <label>Quantidade *<input type="number" name="quantidade" min="1" max="100000" step="1" value="<?= (int)$form['quantidade'] ?>" required></label>
            <label>Valor unitário (R$) *<input name="valor" value="<?= h($form['valor']) ?>" required inputmode="decimal" placeholder="Ex.: 3,50"></label>
        </div>
        <p class="admin-hint">O total é calculado sozinho: quantidade × valor unitário. Para um valor fechado (ex.: convidado), deixe a quantidade em 1.</p>
        <div class="form-actions">
            <button class="primary-btn" type="submit"><?= $form['id'] ? 'Salvar alterações →' : 'Lançar despesa →' ?></button>
            <?php if ($form['id']): ?><a class="outline-btn" href="<?= h($self) ?>">Cancelar edição</a><?php endif; ?>
        </div>
    </form>

    <?php if ($lista): ?>
    <ul class="fin-legend fin-legend-row">
        <?php foreach ($porCat as $cat => $v): ?>
            <li><i style="background:<?= h(categoria_despesa($cat)[1]) ?>"></i><span><?= h(categoria_despesa($cat)[0]) ?></span><b><?= $c2m($v) ?></b></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Data</th><th>Categoria</th><th>Descrição</th><th class="num">Qtd</th><th class="num">Unitário</th><th class="num">Total</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $d): $t = (int)$d['quantidade'] * cents($d['valor_unitario']); ?>
        <tr>
            <td><?= $d['data_despesa'] ? dmy($d['data_despesa']) : '—' ?></td>
            <td><span class="cat-badge" style="--c:<?= h(categoria_despesa($d['categoria'])[1]) ?>"><?= h(categoria_despesa($d['categoria'])[0]) ?></span></td>
            <td><strong><?= h($d['descricao']) ?></strong><?= $d['fornecedor'] ? '<br><small class="muted">' . h($d['fornecedor']) . '</small>' : '' ?></td>
            <td class="num"><?= (int)$d['quantidade'] ?></td>
            <td class="num"><?= $c2m(cents($d['valor_unitario'])) ?></td>
            <td class="num"><strong><?= $c2m($t) ?></strong></td>
            <td class="actions">
                <a href="<?= h($self) ?>&editar=<?= (int)$d['id'] ?>#form-despesa">Editar</a>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="evento_id" value="<?= (int)$eventoId ?>"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="danger" data-confirm="Excluir esta despesa?">Excluir</button></form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="7">Nenhuma despesa lançada ainda. Use o formulário acima.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($lista): ?><tfoot><tr><td colspan="5">Total de despesas</td><td class="num"><strong><?= $c2m($totalC) ?></strong></td><td></td></tr></tfoot><?php endif; ?>
    </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
