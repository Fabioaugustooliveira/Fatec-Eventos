<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inscricoes.php';
$pdo = db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) redirect(BASE_URL . '/eventos.php');

$stmt = $pdo->prepare("SELECT e.*, o.nome AS organizador FROM eventos e LEFT JOIN organizadores o ON o.id = e.organizador_id WHERE e.id = ? AND e.ativo = 1");
$stmt->execute([$id]);
$evento = $stmt->fetch();

if (!$evento) {
    http_response_code(404);
    die('Evento não encontrado.');
}

$eAdmin = !empty($_SESSION['admin_id']);
$usuario = $eAdmin ? null : usuario_atual();
$info = info_evento($pdo, $evento);
$valor = (float)$evento['valor'];
$temImagem = trim((string)$evento['imagem']) !== '';

$atividades = atividades_evento($pdo, $id);

// Inscrição ativa do usuário neste evento
$minha = null;
if ($usuario) {
    $st = $pdo->prepare("SELECT * FROM inscricoes WHERE usuario_id = ? AND evento_id = ? AND status IN ('pendente','aguardando','pago') ORDER BY id DESC LIMIT 1");
    $st->execute([$usuario['id'], $id]);
    $minha = $st->fetch() ?: null;
}
$minhasAtividades = [];
if ($minha) {
    foreach (atividades_das_inscricoes($pdo, [(int)$minha['id']])[(int)$minha['id']] ?? [] as $x) $minhasAtividades[(int)$x['id']] = true;
}
$podeInscrever = !$eAdmin && !$minha && !$info['encerrado'] && !$info['esgotado'];

$pageTitle = $evento['titulo'] . ' - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="page ev-page"
      data-evento="<?= (int)$evento['id'] ?>"
      data-logado="<?= $usuario ? '1' : '0' ?>"
      data-tem-atividades="<?= $atividades ? '1' : '0' ?>"
      data-preco="<?= h(number_format($valor, 2, '.', '')) ?>"
      data-login="<?= h(BASE_URL . '/login.php?next=' . urlencode(BASE_URL . '/evento.php?id=' . (int)$evento['id'])) ?>"
      data-csrf="<?= h(csrf_token()) ?>">
    <div class="ev-wrap">

        <div class="ev-banner <?= $temImagem ? '' : 'sem-imagem' ?>"<?php if ($temImagem): ?> style="background-image: url('<?= css_url($evento['imagem']) ?>');"<?php endif; ?>>
            <?php if (!$temImagem): ?><h2><?= h($evento['titulo']) ?></h2><?php endif; ?>
        </div>

        <section class="ev-card ev-head">
            <div>
                <span class="eyebrow">EVENTO FATEC</span>
                <h1><?= h($evento['titulo']) ?></h1>
                <p class="ev-meta">
                    <span>▦ <?= dmy($evento['data_evento']) ?> · <?= date('H:i', strtotime($evento['hora'])) ?></span>
                    <span>⌖ <?= h($evento['local']) ?></span>
                    <?php if ((int)$evento['carga_horaria'] > 0): ?><span>◷ <?= (int)$evento['carga_horaria'] ?>h de carga horária</span><?php endif; ?>
                    <?php if (!empty($evento['organizador'])): ?><span>♙ Organização: <?= h($evento['organizador']) ?></span><?php endif; ?>
                </p>
            </div>
            <?php if ($info['encerrado']): ?>
                <span class="badge badge-off">Inscrições encerradas</span>
            <?php elseif ($info['esgotado']): ?>
                <span class="badge badge-off">Esgotado</span>
            <?php else: ?>
                <a class="primary-btn" href="#inscricoes">Realizar inscrição</a>
            <?php endif; ?>
        </section>

        <section class="ev-card">
            <h2 class="ev-title">Sobre o evento</h2>
            <div class="description"><?= nl2br(h($evento['descricao'])) ?></div>
        </section>

        <?php if ($atividades): ?>
        <section class="ev-card" id="atividades">
            <h2 class="ev-title">Atividades do curso</h2>
            <p class="admin-hint" style="margin-top:-8px"><?= $podeInscrever ? 'Escolha as atividades que você quer fazer. O valor da inscrição é um só, pelo curso.' : 'Programação do curso, com horário e vagas de cada atividade.' ?></p>
            <div class="act-list prog-list">
                <?php foreach ($atividades as $a):
                    $quando = quando_atividade($a);
                    $localAtiv = trim((string)($a['local'] ?? '')) !== '' ? trim($a['local']) : trim((string)$evento['local']);
                    $inscrito = isset($minhasAtividades[(int)$a['id']]);
                    $bloqueada = $a['esgotada'] && !$inscrito; ?>
                <div class="act-row <?= $bloqueada ? 'indisponivel' : '' ?> <?= $inscrito ? 'selecionada' : '' ?>"
                     data-id="<?= (int)$a['id'] ?>" data-titulo="<?= h($a['titulo']) ?>" data-quando="<?= h($quando) ?>"
                     data-dia="<?= h($a['data_atividade'] ?? '') ?>" data-hora="<?= h($a['hora'] ? substr($a['hora'], 0, 5) : '') ?>">
                    <div class="act-info">
                        <h3><?= h($a['titulo']) ?></h3>
                        <?php if (trim((string)$a['descricao']) !== ''): ?><p class="act-desc"><?= nl2br(h($a['descricao'])) ?></p><?php endif; ?>
                        <?php if ($quando !== '' || $localAtiv !== ''): ?><div class="act-meta">
                            <?php if ($quando !== ''): ?><span class="act-quando">▦ <?= h(str_replace(' às ', ' · ', $quando)) ?></span><?php endif; ?>
                            <?php if ($localAtiv !== ''): ?><span class="act-local">⌖ <?= h($localAtiv) ?></span><?php endif; ?>
                        </div><?php endif; ?>
                    </div>
                    <div class="act-side">
                        <?php if ($a['limite'] <= 0): ?>
                            <span class="act-vagas">Vagas ilimitadas</span>
                        <?php elseif ($a['esgotada']): ?>
                            <span class="act-vagas off">Esgotada · 0 de <?= (int)$a['limite'] ?></span>
                        <?php else: ?>
                            <span class="act-vagas <?= $a['restantes'] <= 5 ? 'low' : '' ?>"><b><?= (int)$a['restantes'] ?></b> <?= $a['restantes'] === 1 ? 'vaga restante' : 'vagas restantes' ?> de <?= (int)$a['limite'] ?></span>
                        <?php endif; ?>
                        <?php if ($inscrito): ?>
                            <span class="badge status-pago">Inscrito ✓</span>
                        <?php elseif ($a['esgotada']): ?>
                            <span class="badge badge-off">Esgotada</span>
                        <?php elseif ($podeInscrever): ?>
                            <button type="button" class="act-toggle" aria-pressed="false">Selecionar</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="ev-card" id="inscricoes">
            <h2 class="ev-title center">Inscrição</h2>
            <?php if ($eAdmin): ?><div class="alert error">Você está no painel de administração. Entre com uma conta de aluno, professor ou visitante para testar a inscrição.</div><?php endif; ?>

            <div class="insc-box">
                <div class="insc-box-info">
                    <h3><?= h($evento['titulo']) ?></h3>
                    <div class="act-price"><?= $valor > 0 ? money($valor) : 'Gratuito' ?></div>
                    <small class="act-note">Inscrições até <?= dmy($info['prazo']) ?></small>
                    <div class="vagas-box <?= $info['esgotado'] ? 'off' : ($info['restantes'] !== null && $info['restantes'] <= 10 ? 'low' : '') ?>">
                        <?php if ($info['limite'] <= 0): ?>
                            <b>Vagas ilimitadas</b>
                        <?php elseif ($info['esgotado']): ?>
                            <b>Esgotado</b> · 0 de <?= (int)$info['limite'] ?> vagas disponíveis
                        <?php else: ?>
                            <b><?= (int)$info['restantes'] ?></b> <?= $info['restantes'] === 1 ? 'vaga restante' : 'vagas restantes' ?> de <?= (int)$info['limite'] ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="act-ctrl">
                    <?php if ($minha): ?>
                        <?php if ($minha['status'] === 'pago'): ?>
                            <span class="badge status-pago">Você já está inscrito ✓</span>
                        <?php else: ?>
                            <span class="badge status-<?= h($minha['status']) ?>"><?= h(STATUS_INSCRICAO[$minha['status']]) ?></span>
                        <?php endif; ?>
                        <a class="outline-btn" href="<?= BASE_URL ?>/minhas_inscricoes.php">Minhas inscrições</a>
                    <?php elseif ($info['encerrado']): ?>
                        <span class="badge badge-off">Inscrições encerradas</span>
                    <?php elseif ($info['esgotado']): ?>
                        <span class="badge badge-off">Esgotado</span>
                    <?php elseif (!$eAdmin): ?>
                        <button type="button" class="primary-btn" id="btnCheckout">Realizar inscrição →</button>
                        <?php if ($atividades): ?><small class="sel-aviso" id="selAviso">Selecione ao menos uma atividade acima.</small><?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <?php if ($podeInscrever && $atividades): ?>
    <div class="checkout-bar" id="checkoutBar" hidden>
        <div><small>Atividades escolhidas</small><strong id="barQtd">0</strong><span id="barTotal"></span></div>
        <button type="button" class="primary-btn" id="btnCheckoutBar">Realizar inscrição →</button>
    </div>
    <?php endif; ?>
</main>
<?php
$modalCheckout = true;
$resumoTitulo = $evento['titulo'];
$resumoValor = $valor;
require __DIR__ . '/includes/modal_pagamento.php';
require __DIR__ . '/includes/footer.php';
?>
