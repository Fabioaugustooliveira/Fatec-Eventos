<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inscricoes.php';
require_once __DIR__ . '/includes/recuperacao.php';

$usuario = requireUsuario();
$pdo = db();

$st = $pdo->prepare("SELECT i.*, e.titulo AS evento_titulo, e.data_evento, e.hora, e.local, e.imagem
                       FROM inscricoes i JOIN eventos e ON e.id = i.evento_id
                      WHERE i.usuario_id = ? ORDER BY i.criado_em DESC, i.id DESC");
$st->execute([$usuario['id']]);
$inscricoes = $st->fetchAll();
$escolhidas = atividades_das_inscricoes($pdo, array_column($inscricoes, 'id'));
$cutoff = cutoff_reserva();

$pageTitle = 'Minhas inscrições - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <section class="page-hero">
        <span class="eyebrow">ÁREA DO PARTICIPANTE</span>
        <h1>Minhas inscrições</h1>
        <p>Olá, <?= h($usuario['nome']) ?> (<?= h(PERFIS[$usuario['perfil']]) ?>). Acompanhe aqui seus pagamentos e libere seus certificados.</p>
    </section>

    <section class="events-section narrow">
        <?= flash_show() ?>
        <?php if (!$inscricoes): ?>
            <div class="empty-state">Você ainda não se inscreveu em nenhum evento.<br>
                <a class="primary-btn" style="margin-top:16px" href="<?= BASE_URL ?>/eventos.php">Ver eventos →</a></div>
        <?php endif; ?>

        <?php foreach ($inscricoes as $i):
            $expirada = $i['status'] === 'pendente' && $i['criado_em'] < $cutoff;
        ?>
        <article class="insc-card">
            <div class="insc-top">
                <div>
                    <h3><a href="<?= BASE_URL ?>/evento.php?id=<?= (int)$i['evento_id'] ?>"><?= h($i['evento_titulo']) ?></a></h3>
                    <p class="insc-meta">▦ <?= dmy($i['data_evento']) ?> às <?= date('H:i', strtotime($i['hora'])) ?> · ⌖ <?= h($i['local']) ?></p>
                    <p class="insc-meta">Código <b><?= h($i['codigo']) ?></b> · inscrito em <?= dmy($i['criado_em'], 'd/m/Y H:i') ?></p>
                </div>
                <span class="badge status-<?= h($i['status']) ?>"><?= h(STATUS_INSCRICAO[$i['status']] ?? $i['status']) ?></span>
            </div>


            <?php if (!empty($escolhidas[$i['id']])): ?>
            <ul class="insc-itens">
                <?php foreach ($escolhidas[$i['id']] as $at): ?>
                <li><span><?= h($at['titulo']) ?></span><span><?= h(quando_atividade($at)) ?></span></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <?php if ($i['status'] === 'pago' && !$i['presente']): ?>
            <details class="checkin-qr">
                <summary>Mostrar meu QR Code de presença</summary>
                <div class="checkin-qr-body">
                    <div class="js-qr" data-url="<?= h(url_site() . '/admin/presenca.php?codigo=' . $i['codigo']) ?>"></div>
                    <p>Mostre este QR Code (ou o código <b><?= h($i['codigo']) ?></b>) na entrada do evento para a organização confirmar a sua presença.</p>
                </div>
            </details>
            <?php endif; ?>

            <div class="insc-bottom">
                <div class="insc-total">Total <strong><?= (float)$i['total'] > 0 ? money($i['total']) : 'Gratuito' ?></strong></div>
                <div class="insc-actions">
                    <?php if (certificado_liberado($i)): ?>
                        <span class="insc-note">Presença confirmada em <?= dmy($i['presenca_em'], 'd/m/Y H:i') ?>.</span>
                        <a class="primary-btn" href="<?= BASE_URL ?>/certificado.php?c=<?= urlencode($i['codigo']) ?>" target="_blank" rel="noopener">Ver certificado</a>
                    <?php elseif ($i['status'] === 'pago'): ?>
                        <span class="insc-note">Pagamento confirmado. O certificado é liberado depois que sua <b>presença no evento</b> for confirmada pela organização.</span>
                    <?php elseif ($i['status'] === 'pendente'): ?>
                        <button type="button" class="primary-btn js-pagar"
                                data-id="<?= (int)$i['id'] ?>" data-codigo="<?= h($i['codigo']) ?>" data-total="<?= h($i['total']) ?>"
                                data-pix="<?= h(pix_payload((float)$i['total'], $i['codigo'])) ?>">Pagar agora</button>
                        <form method="post" action="<?= BASE_URL ?>/cancelar_inscricao.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <button class="link-danger" data-confirm="Cancelar esta inscrição?">Cancelar</button>
                        </form>
                        <?php if ($expirada): ?><small class="insc-note">A reserva das vagas expirou; elas só serão garantidas se ainda estiverem livres.</small><?php endif; ?>
                    <?php elseif ($i['status'] === 'aguardando'): ?>
                        <span class="insc-note">Aguardando o organizador confirmar o recebimento. Depois disso, o certificado depende da confirmação da sua presença no evento.</span>
                        <form method="post" action="<?= BASE_URL ?>/cancelar_inscricao.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <button class="link-danger" data-confirm="Cancelar esta inscrição?">Cancelar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </section>
</main>
<?php
require __DIR__ . '/includes/modal_pagamento.php';
?>
<script>
// Desenha o QR Code de presença só quando a pessoa abre o bloco
document.querySelectorAll('.checkin-qr').forEach(function (d) {
    d.addEventListener('toggle', function () {
        var alvo = d.querySelector('.js-qr');
        if (!d.open || alvo.dataset.pronto) return;
        alvo.dataset.pronto = '1';
        try { window.FatecQR(alvo, alvo.dataset.url, 190); } catch (e) { alvo.textContent = 'Use o código abaixo.'; }
    });
});
</script>
<?php
require __DIR__ . '/includes/footer.php';
?>
