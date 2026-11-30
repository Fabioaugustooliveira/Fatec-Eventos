<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inscricoes.php';
requireAdmin();
$pdo = db();

$eventoId = filter_input(INPUT_GET, 'evento_id', FILTER_VALIDATE_INT) ?: (int)($_POST['evento_id'] ?? 0);
$codigoGet = strtoupper(trim($_GET['codigo'] ?? ''));

// QR Code do participante abre /admin/presenca.php?codigo=FT-XXXX: descobre o evento sozinho.
if (!$eventoId && $codigoGet !== '') {
    $q = $pdo->prepare("SELECT evento_id FROM inscricoes WHERE codigo = ?");
    $q->execute([$codigoGet]);
    $eventoId = (int)$q->fetchColumn();
    if (!$eventoId) {
        flash('erro', 'Código de inscrição não encontrado.');
        redirect('presenca.php');
    }
}

// ---------- Tela inicial: escolher o evento ----------
if (!$eventoId) {
    $eventos = $pdo->query("SELECT e.id, e.titulo, e.data_evento, e.hora, e.local, e.ativo,
            (SELECT COUNT(*) FROM inscricoes i WHERE i.evento_id = e.id AND i.status = 'pago') AS pagos,
            (SELECT COUNT(*) FROM inscricoes i WHERE i.evento_id = e.id AND i.status = 'pago' AND i.presente = 1) AS presentes
        FROM eventos e ORDER BY e.data_evento DESC, e.id DESC")->fetchAll();
    $pageTitle = 'Presença';
    require __DIR__ . '/../includes/header.php';
    ?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1>Presença e certificados</h1></div></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <?= flash_show() ?>
    <p class="admin-hint">O certificado só é liberado para quem está com a inscrição <b>paga</b> e a <b>presença confirmada</b>. Escolha o evento para abrir a lista de presença ou fazer o check-in por código.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Evento</th><th>Data</th><th>Inscrições pagas</th><th>Presentes</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($eventos as $e): $pct = $e['pagos'] > 0 ? round($e['presentes'] * 100 / $e['pagos']) : 0; ?>
        <tr>
            <td><strong><?= h($e['titulo']) ?></strong><?= $e['data_evento'] === date('Y-m-d') ? ' <span class="pill">hoje</span>' : '' ?><br><small class="muted"><?= h($e['local']) ?></small></td>
            <td><?= dmy($e['data_evento']) ?> <?= date('H:i', strtotime($e['hora'])) ?></td>
            <td><?= (int)$e['pagos'] ?></td>
            <td><?= (int)$e['presentes'] ?> <small class="muted">(<?= $pct ?>%)</small></td>
            <td class="actions"><a class="pill-link" href="presenca.php?evento_id=<?= (int)$e['id'] ?>">Abrir lista de presença</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$eventos): ?><tr><td colspan="5">Nenhum evento cadastrado.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
<?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// ---------- Evento escolhido ----------
$st = $pdo->prepare("SELECT * FROM eventos WHERE id = ?");
$st->execute([$eventoId]);
$evento = $st->fetch();
if (!$evento) { flash('erro', 'Evento não encontrado.'); redirect('presenca.php'); }
$self = 'presenca.php?evento_id=' . $eventoId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = $_POST['acao'] ?? '';

    // 1) Check-in rápido pelo código da inscrição (digitado, leitor de código ou QR Code)
    if ($acao === 'checkin') {
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $q = $pdo->prepare("SELECT i.id, i.status, i.presente, i.presenca_em, u.nome FROM inscricoes i JOIN usuarios u ON u.id = i.usuario_id WHERE i.codigo = ? AND i.evento_id = ?");
        $q->execute([$codigo, $eventoId]);
        $i = $q->fetch();
        if ($codigo === '' || !$i) {
            flash('erro', 'Código não encontrado neste evento.');
        } elseif ($i['status'] !== 'pago') {
            flash('erro', $i['nome'] . ': inscrição com status "' . (STATUS_INSCRICAO[$i['status']] ?? $i['status']) . '". Confirme o pagamento antes (Inscrições e pagamentos).');
        } elseif ($i['presente']) {
            flash('ok', $i['nome'] . ' já tinha a presença confirmada em ' . dmy($i['presenca_em'], 'd/m/Y H:i') . '.');
        } else {
            marcar_presenca($pdo, (int)$i['id'], true, 'codigo');
            flash('ok', 'Presença de ' . $i['nome'] . ' confirmada.');
        }
        redirect($self . '#checkin');
    }

    // 2) Lista de presença: salva só o que mudou desde que a página foi aberta
    if ($acao === 'lista') {
        $ids = fn($v) => array_values(array_unique(array_filter(array_map('intval', (array)$v))));
        $marcados = $ids($_POST['presentes'] ?? []);
        $originais = $ids(explode(',', (string)($_POST['originais'] ?? '')));
        $novos = array_diff($marcados, $originais);
        $removidos = array_diff($originais, $marcados);
        $valida = $pdo->prepare("SELECT 1 FROM inscricoes WHERE id = ? AND evento_id = ?");
        $add = 0; $rem = 0;
        foreach ($novos as $id) {
            $valida->execute([$id, $eventoId]);
            if ($valida->fetchColumn() && marcar_presenca($pdo, $id, true, 'lista')) $add++;
        }
        foreach ($removidos as $id) {
            $valida->execute([$id, $eventoId]);
            if ($valida->fetchColumn() && marcar_presenca($pdo, $id, false)) $rem++;
        }
        if ($add || $rem) {
            flash('ok', 'Lista salva: ' . $add . ' presença(s) confirmada(s)' . ($rem ? ', ' . $rem . ' removida(s)' : '') . '.');
        } else {
            flash('ok', 'Nenhuma alteração para salvar.');
        }
        redirect($self);
    }
    redirect($self);
}

// Participantes do evento (menos cancelados). Só "pago" pode ser marcado.
$ps = $pdo->prepare("SELECT i.id, i.codigo, i.status, i.presente, i.presenca_em, i.presenca_metodo, u.nome, u.email, u.perfil
                       FROM inscricoes i JOIN usuarios u ON u.id = i.usuario_id
                      WHERE i.evento_id = ? AND i.status <> 'cancelado'
                      ORDER BY u.nome ASC, i.id ASC");
$ps->execute([$eventoId]);
$lista = $ps->fetchAll();

$pagos = 0; $presentes = 0; $naoPagos = 0; $originais = [];
foreach ($lista as $p) {
    if ($p['status'] === 'pago') {
        $pagos++;
        if ($p['presente']) { $presentes++; $originais[] = (int)$p['id']; }
    } else {
        $naoPagos++;
    }
}
$pct = $pagos > 0 ? (int)round($presentes * 100 / $pagos) : 0;

// ---------- Exportar CSV ----------
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="presenca-evento-' . $eventoId . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Nome', 'E-mail', 'Perfil', 'Código', 'Status', 'Presente', 'Confirmada em', 'Forma'], ';');
    $seg = fn($t) => preg_match('/^[=+\-@\t\r]/', (string)$t) ? "'" . $t : $t;
    foreach ($lista as $p) {
        fputcsv($o, [$seg($p['nome']), $seg($p['email']), PERFIS[$p['perfil']] ?? $p['perfil'], $p['codigo'], STATUS_INSCRICAO[$p['status']] ?? $p['status'],
                     $p['presente'] ? 'Sim' : 'Não', $p['presenca_em'] ? dmy($p['presenca_em'], 'd/m/Y H:i') : '', $p['presenca_metodo'] ?? ''], ';');
    }
    exit;
}

// Inscrição apontada pelo QR Code (aviso de conferência)
$conferir = null;
if ($codigoGet !== '') {
    foreach ($lista as $p) if ($p['codigo'] === $codigoGet) { $conferir = $p; break; }
}
$futuro = !evento_ja_aconteceu($evento['data_evento']);

$pageTitle = 'Presença - ' . $evento['titulo'];
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top no-print"><div><span class="eyebrow"><?= dmy($evento['data_evento']) ?> · <?= h($evento['local']) ?></span><h1><?= h($evento['titulo']) ?></h1></div>
        <div class="top-actions">
            <button type="button" class="outline-btn" onclick="window.print()">Imprimir lista</button>
            <a class="outline-btn" href="?evento_id=<?= (int)$eventoId ?>&csv=1">Exportar CSV</a>
            <a href="presenca.php">← Outros eventos</a>
        </div>
    </div>
    <div class="no-print"><?php require __DIR__ . '/../includes/admin_nav.php'; ?></div>
    <?= flash_show() ?>

    <div class="print-only print-title">
        <h1>Lista de presença</h1>
        <p><b><?= h($evento['titulo']) ?></b> · <?= dmy($evento['data_evento']) ?> às <?= date('H:i', strtotime($evento['hora'])) ?> · <?= h($evento['local']) ?></p>
    </div>

    <?php if ($futuro): ?>
        <div class="alert error no-print">Este evento acontece em <?= dmy($evento['data_evento']) ?>. Você já pode abrir a lista, mas só confirme a presença de quem realmente comparecer.</div>
    <?php endif; ?>

    <?php if ($conferir): ?>
        <div class="presenca-conferir no-print">
            <div>
                <span class="eyebrow">CÓDIGO LIDO: <?= h($conferir['codigo']) ?></span>
                <h2><?= h($conferir['nome']) ?></h2>
                <p class="muted"><?= h($conferir['email']) ?> · <span class="badge status-<?= h($conferir['status']) ?>"><?= h(STATUS_INSCRICAO[$conferir['status']] ?? $conferir['status']) ?></span>
                <?= $conferir['presente'] ? ' · <b>presença já confirmada</b>' : '' ?></p>
            </div>
            <?php if ($conferir['status'] === 'pago' && !$conferir['presente']): ?>
            <form method="post">
                <?= csrf_field() ?><input type="hidden" name="acao" value="checkin"><input type="hidden" name="evento_id" value="<?= (int)$eventoId ?>"><input type="hidden" name="codigo" value="<?= h($conferir['codigo']) ?>">
                <button class="primary-btn" type="submit">Confirmar presença →</button>
            </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="fin-summary presenca-stats no-print">
        <div class="fin-card"><span>Inscrições pagas</span><strong><?= $pagos ?></strong><small><?= $naoPagos ? $naoPagos . ' com pagamento pendente (não entram)' : 'todas as inscrições ativas' ?></small></div>
        <div class="fin-card pos"><span>Presentes</span><strong><?= $presentes ?></strong><small>certificado liberado</small></div>
        <div class="fin-card"><span>Faltam confirmar</span><strong><?= $pagos - $presentes ?></strong><small><?= $pct ?>% de presença</small></div>
    </div>
    <div class="fin-bar presenca-bar no-print" aria-hidden="true"><span style="width:<?= $pct ?>%;background:#17a05d"></span></div>

    <form method="post" class="presenca-checkin no-print" id="checkin" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="acao" value="checkin"><input type="hidden" name="evento_id" value="<?= (int)$eventoId ?>">
        <label>Check-in rápido por código da inscrição
            <span class="presenca-checkin-row">
                <input name="codigo" placeholder="FT-XXXXXXXXXX (digite, use leitor de código de barras ou leia o QR do participante)" maxlength="20" <?= $conferir ? '' : 'autofocus' ?>>
                <button class="primary-btn" type="submit">Confirmar presença</button>
            </span>
        </label>
    </form>

    <form method="post" id="form-lista">
        <?= csrf_field() ?><input type="hidden" name="acao" value="lista"><input type="hidden" name="evento_id" value="<?= (int)$eventoId ?>">
        <input type="hidden" name="originais" value="<?= h(implode(',', $originais)) ?>">

        <div class="presenca-tools no-print">
            <input type="search" id="buscaPresenca" placeholder="Buscar por nome, e-mail ou código..." aria-label="Buscar participante">
            <button type="button" class="outline-btn" id="marcarVisiveis">Marcar todos os visíveis</button>
            <button type="button" class="outline-btn" id="limparVisiveis">Desmarcar visíveis</button>
            <button type="submit" class="primary-btn">Salvar lista de presença</button>
        </div>

        <div class="table-wrap">
        <table class="presenca-table">
            <thead><tr><th class="col-check">Presente</th><th>#</th><th>Participante</th><th>Código</th><th class="no-print">Situação</th><th class="only-print col-assina">Assinatura</th></tr></thead>
            <tbody>
            <?php foreach ($lista as $n => $p): $pago = $p['status'] === 'pago'; ?>
            <tr class="presenca-row <?= $p['presente'] ? 'is-presente' : '' ?> <?= $pago ? '' : 'is-bloqueado' ?>" id="i<?= (int)$p['id'] ?>"
                data-busca="<?= h(mb_strtolower($p['nome'] . ' ' . $p['email'] . ' ' . $p['codigo'])) ?>">
                <td class="col-check"><input type="checkbox" name="presentes[]" value="<?= (int)$p['id'] ?>" <?= $p['presente'] ? 'checked' : '' ?> <?= $pago ? '' : 'disabled' ?> aria-label="Presença de <?= h($p['nome']) ?>"></td>
                <td><?= $n + 1 ?></td>
                <td><strong><?= h($p['nome']) ?></strong><br><small class="muted"><?= h($p['email']) ?> · <?= h(PERFIS[$p['perfil']] ?? $p['perfil']) ?></small></td>
                <td><small><?= h($p['codigo']) ?></small></td>
                <td class="no-print">
                    <?php if ($p['presente']): ?>
                        <span class="badge status-pago">Presente</span><br><small class="muted"><?= dmy($p['presenca_em'], 'd/m H:i') ?> · <?= $p['presenca_metodo'] === 'codigo' ? 'check-in' : 'lista' ?></small>
                    <?php elseif ($pago): ?>
                        <span class="badge status-pendente">Falta confirmar</span>
                    <?php else: ?>
                        <span class="badge status-<?= h($p['status']) ?>"><?= h(STATUS_INSCRICAO[$p['status']] ?? $p['status']) ?></span><br><small class="muted">confirme o pagamento primeiro</small>
                    <?php endif; ?>
                </td>
                <td class="only-print col-assina"></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?><tr><td colspan="6">Ninguém se inscreveu neste evento ainda.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
        <div class="form-actions no-print" style="margin-top:18px">
            <button type="submit" class="primary-btn">Salvar lista de presença →</button>
            <a class="outline-btn" href="inscricoes.php?evento_id=<?= (int)$eventoId ?>">Ver inscrições e pagamentos</a>
        </div>
    </form>
</main>
<script>
(function () {
    var busca = document.getElementById('buscaPresenca');
    var linhas = Array.prototype.slice.call(document.querySelectorAll('.presenca-row'));
    function visiveis() { return linhas.filter(function (l) { return l.style.display !== 'none'; }); }
    if (busca) busca.addEventListener('input', function () {
        var t = busca.value.trim().toLowerCase();
        linhas.forEach(function (l) { l.style.display = (!t || l.dataset.busca.indexOf(t) !== -1) ? '' : 'none'; });
    });
    function marcar(v) {
        visiveis().forEach(function (l) {
            var c = l.querySelector('input[type=checkbox]');
            if (c && !c.disabled) c.checked = v;
        });
    }
    var a = document.getElementById('marcarVisiveis'), b = document.getElementById('limparVisiveis');
    if (a) a.addEventListener('click', function () { marcar(true); });
    if (b) b.addEventListener('click', function () { marcar(false); });
    // Aviso se sair da página com alterações não salvas
    var form = document.getElementById('form-lista'), sujo = false;
    if (form) {
        form.addEventListener('change', function (e) { if (e.target.type === 'checkbox') sujo = true; });
        form.addEventListener('submit', function () { sujo = false; });
        window.addEventListener('beforeunload', function (e) { if (sujo) { e.preventDefault(); e.returnValue = ''; } });
    }
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
