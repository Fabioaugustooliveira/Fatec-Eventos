<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inscricoes.php';

$usuario = requireUsuario();
$st = db()->prepare("SELECT i.*, e.titulo AS evento_titulo, e.data_evento, e.carga_horaria
                       FROM inscricoes i JOIN eventos e ON e.id = i.evento_id
                      WHERE i.usuario_id = ? AND i.status <> 'cancelado'
                      ORDER BY (i.status = 'pago') DESC, e.data_evento DESC");
$st->execute([$usuario['id']]);
$lista = $st->fetchAll();

$pageTitle = 'Certificados - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <section class="page-hero">
        <span class="eyebrow">ÁREA DO PARTICIPANTE</span>
        <h1>Meus certificados</h1>
        <p>O certificado é liberado depois que a organização confirmar a sua presença no evento.</p>
    </section>

    <section class="events-section narrow">
        <?php if (!$lista): ?>
            <div class="empty-state">Você ainda não tem inscrições.<br>
                <a class="primary-btn" style="margin-top:16px" href="<?= BASE_URL ?>/eventos.php">Ver eventos →</a></div>
        <?php endif; ?>

        <?php foreach ($lista as $i): $ok = certificado_liberado($i); ?>
        <article class="cert-row <?= $ok ? '' : 'bloqueado' ?>">
            <div class="cert-ico"><?= $ok ? '✓' : '🔒' ?></div>
            <div class="cert-info">
                <h3><?= h($i['evento_titulo']) ?></h3>
                <p><?= dmy($i['data_evento']) ?><?= (int)$i['carga_horaria'] > 0 ? ' · ' . (int)$i['carga_horaria'] . 'h' : '' ?> · código <?= h($i['codigo']) ?></p>
            </div>
            <?php if ($ok): ?>
                <a class="primary-btn" href="<?= BASE_URL ?>/certificado.php?c=<?= urlencode($i['codigo']) ?>" target="_blank" rel="noopener">Abrir certificado</a>
            <?php else: ?>
                <div class="cert-lock">
                    <?php if ($i['status'] === 'pago' && $i['data_evento'] < date('Y-m-d')): ?>
                        <span class="badge status-pendente">Presença não confirmada</span>
                        <small class="insc-note">Esteve no evento? Fale com a organização.</small>
                    <?php elseif ($i['status'] === 'pago'): ?>
                        <span class="badge status-aguardando">Libera após confirmar presença</span>
                    <?php else: ?>
                        <span class="badge status-<?= h($i['status']) ?>"><?= h(STATUS_INSCRICAO[$i['status']]) ?></span>
                        <a class="outline-btn" href="<?= BASE_URL ?>/minhas_inscricoes.php"><?= $i['status'] === 'pendente' ? 'Pagar para liberar' : 'Ver inscrição' ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>

        <p class="cert-validar">Quer conferir a autenticidade de um certificado? <a href="<?= BASE_URL ?>/validar.php">Validar certificado</a></p>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
