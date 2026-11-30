<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inscricoes.php';

$codigo = trim($_GET['c'] ?? '');
$eAdmin = !empty($_SESSION['admin_id']);
$usuario = $eAdmin ? null : usuario_atual();
if (!$eAdmin && !$usuario) {
    redirect(BASE_URL . '/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
}

$st = db()->prepare("SELECT i.*, u.nome AS usuario_nome, e.titulo AS evento_titulo, e.data_evento, e.local, e.carga_horaria, o.nome AS organizador
                       FROM inscricoes i
                       JOIN usuarios u ON u.id = i.usuario_id
                       JOIN eventos e ON e.id = i.evento_id
                       LEFT JOIN organizadores o ON o.id = e.organizador_id
                      WHERE i.codigo = ?");
$st->execute([$codigo]);
$c = $st->fetch();

// Só o dono (ou o administrador) vê; e somente com pagamento confirmado.
if (!$c || (!$eAdmin && (int)$c['usuario_id'] !== (int)$usuario['id'])) {
    http_response_code(404);
    $pageTitle = 'Certificado';
    require __DIR__ . '/includes/header.php';
    echo '<main class="page"><section class="page-hero"><h1>Certificado não encontrado</h1><p><a href="' . BASE_URL . '/certificados.php">Voltar aos certificados</a></p></section></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
if ($c['status'] !== 'pago') {
    http_response_code(403);
    $pageTitle = 'Certificado bloqueado';
    require __DIR__ . '/includes/header.php';
    echo '<main class="page"><section class="page-hero"><span class="eyebrow">CERTIFICADO BLOQUEADO</span><h1>Pagamento não confirmado</h1><p>O certificado só é emitido depois da confirmação do pagamento da inscrição.</p><p><a class="primary-btn" href="' . BASE_URL . '/minhas_inscricoes.php">Minhas inscrições</a></p></section></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
if (!$eAdmin && !certificado_liberado($c)) {
    http_response_code(403);
    $pageTitle = 'Certificado ainda não liberado';
    require __DIR__ . '/includes/header.php';
    echo '<main class="page"><section class="page-hero"><span class="eyebrow">CERTIFICADO</span><h1>Presença não confirmada</h1><p>Seu pagamento foi confirmado, mas o certificado só é liberado depois que a organização confirmar a sua presença no evento (lista de presença ou check-in no dia).</p><p>Se você esteve no evento e o certificado não aparece, fale com a organização pela página de contato.</p><p><a class="primary-btn" href="' . BASE_URL . '/certificados.php">Meus certificados</a></p></section></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$it = db()->prepare("SELECT a.titulo FROM inscricao_atividades ia JOIN atividades a ON a.id = ia.atividade_id WHERE ia.inscricao_id = ? ORDER BY a.data_atividade, a.hora, a.id");
$it->execute([$c['id']]);
$atividades = array_column($it->fetchAll(), 'titulo');
$meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
$extenso = function (int $ts) use ($meses): string {
    return date('j', $ts) . ' de ' . $meses[(int)date('n', $ts) - 1] . ' de ' . date('Y', $ts);
};
$dataExtenso = $extenso(strtotime($c['data_evento']));
$emissaoExtenso = $extenso(strtotime($c['presenca_em'] ?: ($c['pago_em'] ?: $c['criado_em'])));
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$urlValidar = $proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/validar.php?codigo=' . urlencode($c['codigo']);
$img = BASE_URL . '/assets/img/certificado';
$horas = (int)$c['carga_horaria'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificado - <?= h($c['evento_titulo']) ?></title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Crimson+Text:ital,wght@0,400;0,600;0,700;1,400;1,600;1,700&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { background: #ece8f6; font-family: Inter, Arial, sans-serif; color: #1d1050; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .toolbar { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; padding: 18px; }
        .toolbar a, .toolbar button { background: linear-gradient(100deg,#7335d8,#9670d8); color: #fff; border: 0; border-radius: 30px; padding: 12px 22px; font: 600 14px Inter, Arial, sans-serif; cursor: pointer; text-decoration: none; }
        .toolbar a.sec { background: #fff; color: #7438d9; border: 1px solid #7438d9; }

        /* A folha tem tamanho fixo (A4 paisagem) e é só reduzida na tela, então o layout é igual em qualquer computador */
        .stage { width: calc(297mm * var(--s, 1)); height: calc(210mm * var(--s, 1)); margin: 0 auto 30px; box-shadow: 0 10px 40px #2d175030; overflow: hidden; background: #fff; }
        .sheet { width: 297mm; height: 210mm; position: relative; overflow: hidden; background: #fff; transform: scale(var(--s, 1)); transform-origin: top left; }
        .sheet > * { position: absolute; }
        .fundo { left: 0; top: 0; width: 100%; height: 100%; display: block; }

        .logo { left: 0; right: 0; top: 4.2%; height: 13%; margin: 0 auto; width: auto; }
        .titulo { left: 0; right: 0; top: 14.5%; text-align: center; margin: 0; line-height: 1.15; font-weight: 400; color: #3b1a85; font-family: 'Great Vibes', 'Brush Script MT', 'Segoe Script', cursive; font-size: 34mm; }
        .titulo span, .nome span { display: inline-block; white-space: nowrap; }
        .swoosh { left: 28%; width: 44%; top: 35%; height: 6mm; }
        .lead { left: 0; right: 0; top: 39%; text-align: center; margin: 0; font: italic 400 7.4mm/1.2 'Crimson Text', Georgia, 'Times New Roman', serif; color: #1d1050; }
        .nome { left: 0; right: 0; top: 41.3%; text-align: center; margin: 0; line-height: 1.2; font-weight: 400; color: #1d1050; font-family: 'Great Vibes', 'Brush Script MT', 'Segoe Script', cursive; font-size: 21mm; }
        .orn { left: 8.5%; right: 8.5%; top: 55.2%; display: flex; align-items: center; gap: 3mm; }
        .orn i { flex: 1; height: .45mm; background: linear-gradient(90deg, transparent, #5b21b6 18%, #5b21b6 82%, transparent); display: block; }
        .orn svg { width: 5mm; height: 5mm; flex: none; }
        .texto { left: 9%; right: 9%; top: 59%; text-align: center; margin: 0; font: 400 7.2mm/1.38 'Crimson Text', Georgia, 'Times New Roman', serif; color: #1d1050; }
        .texto b { font-style: italic; font-weight: 700; color: #3b1a85; }
        .atv { left: 12%; right: 12%; top: 70.4%; text-align: center; margin: 0; font: italic 400 4.2mm/1.3 'Crimson Text', Georgia, serif; color: #4b3d8f; }
        .data { left: 7%; right: 7%; top: 73.2%; display: flex; align-items: center; gap: 6mm; font: italic 400 6.6mm/1.2 'Crimson Text', Georgia, serif; color: #1d1050; }
        .data i { flex: 1; height: .4mm; background: linear-gradient(90deg, transparent, #5b21b6); display: block; }
        .data i:last-child { background: linear-gradient(270deg, transparent, #5b21b6); }
        .data span { white-space: nowrap; }
        .assinatura { left: 31.9%; width: 36.5%; top: 77.6%; height: auto; }
        .assinante { left: 0; right: 0; top: 88.4%; text-align: center; margin: 0; font: 700 6.2mm/1.2 'Crimson Text', Georgia, serif; color: #1d1050; }
        .cargo { left: 0; right: 0; top: 92%; text-align: center; margin: 0; font: italic 400 4.6mm/1.2 'Crimson Text', Georgia, serif; color: #1d1050; }
        .validacao { left: 4.8%; top: 89.2%; width: 27%; font: 400 2.5mm/1.4 Inter, Arial, sans-serif; color: #5b4b9a; overflow-wrap: anywhere; }
        .validacao b { color: #3b1a85; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .stage { width: 297mm; height: 210mm; margin: 0; box-shadow: none; }
            .sheet { transform: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" id="btnImprimir">Imprimir / salvar em PDF</button>
        <a class="sec" href="<?= BASE_URL ?>/<?= $eAdmin ? 'admin/inscricoes.php' : 'certificados.php' ?>">Voltar</a>
    </div>

    <div class="stage" id="stage">
        <div class="sheet" id="sheet">
            <img class="fundo" src="<?= $img ?>/fundo.jpg" alt="">
            <img class="logo" src="<?= $img ?>/logo.png" alt="Fatec Eventos Ourinhos">

            <h1 class="titulo"><span id="fitTitulo">Certificado</span></h1>
            <svg class="swoosh" viewBox="0 0 160 10" preserveAspectRatio="none" aria-hidden="true">
                <defs><linearGradient id="gs" x1="0" x2="1"><stop offset="0" stop-color="#3b1a85" stop-opacity="0"/><stop offset=".25" stop-color="#3b1a85"/><stop offset=".8" stop-color="#3b1a85"/><stop offset="1" stop-color="#3b1a85" stop-opacity="0"/></linearGradient></defs>
                <path d="M0,9 C45,0.5 105,-0.5 160,4.5 C110,3 45,3.2 0,9 Z" fill="url(#gs)"/>
            </svg>

            <p class="lead">Certificamos que</p>
            <h2 class="nome"><span id="fitNome"><?= h($c['usuario_nome']) ?></span></h2>
            <div class="orn"><i></i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 0 L14.6 9.4 L24 12 L14.6 14.6 L12 24 L9.4 14.6 L0 12 L9.4 9.4 Z" fill="#5b21b6"/></svg><i style="transform:scaleX(-1)"></i></div>

            <p class="texto">Participou do evento <b><?= h($c['evento_titulo']) ?></b>, realizado em <?= h($dataExtenso) ?>, em <?= h($c['local']) ?><?= $horas > 0 ? ', com carga horária total de <b>' . $horas . ' hora' . ($horas > 1 ? 's' : '') . '</b>' : '' ?>.</p>
            <?php if ($atividades): ?><p class="atv">Atividades: <?= h(implode(' · ', $atividades)) ?></p><?php endif; ?>

            <div class="data"><i></i><span>Ourinhos, <?= h($emissaoExtenso) ?>.</span><i></i></div>

            <img class="assinatura" src="<?= $img ?>/assinatura.png" alt="">
            <p class="assinante"><?= h($c['organizador'] ?: 'Adm. Fatec Eventos') ?></p>
            <p class="cargo">Organização do Evento</p>

            <div class="validacao">Código de validação: <b><?= h($c['codigo']) ?></b><br>Confira em: <?= h($urlValidar) ?></div>
        </div>
    </div>

    <script>
    (function () {
        var sheet = document.getElementById('sheet');
        var root = document.documentElement;

        // Reduz a folha para caber na tela (celular, notebook pequeno...) sem desmontar o layout
        function escala() {
            var disp = window.innerWidth - 24;
            var s = Math.min(1, disp / sheet.offsetWidth);
            root.style.setProperty('--s', s > 0 ? s : 1);
        }

        // Ajusta o tamanho da fonte para o texto caber na largura permitida (nomes longos)
        function ajustar(id, pct, cresce) {
            var el = document.getElementById(id);
            if (!el) return;
            var alvo = sheet.offsetWidth * pct;
            for (var i = 0; i < 3; i++) {
                var atual = parseFloat(getComputedStyle(el.parentNode).fontSize);
                var w = el.offsetWidth;
                if (!w) return;
                if (w > alvo || (cresce && w < alvo * 0.97)) {
                    el.parentNode.style.fontSize = (atual * alvo / w) + 'px';
                }
            }
        }

        function montar() {
            ajustar('fitTitulo', 0.46, true);
            ajustar('fitNome', 0.8, false);
            escala();
        }

        window.addEventListener('resize', escala);
        window.addEventListener('beforeprint', function () { root.style.setProperty('--s', 1); });
        window.addEventListener('afterprint', escala);
        escala();
        if (document.fonts && document.fonts.ready) { document.fonts.ready.then(montar); } else { window.addEventListener('load', montar); }

        document.getElementById('btnImprimir').addEventListener('click', function () {
            var go = function () { montar(); root.style.setProperty('--s', 1); setTimeout(function () { window.print(); }, 100); };
            if (document.fonts && document.fonts.ready) { document.fonts.ready.then(go); } else { go(); }
        });
    })();
    </script>
</body>
</html>
