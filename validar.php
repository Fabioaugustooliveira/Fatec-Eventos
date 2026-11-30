<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funcoes.php';

$codigo = strtoupper(trim($_GET['codigo'] ?? ''));
$c = null;
if ($codigo !== '') {
    $st = db()->prepare("SELECT i.codigo, i.pago_em, i.criado_em, u.nome AS usuario_nome, e.titulo, e.data_evento
                           FROM inscricoes i JOIN usuarios u ON u.id = i.usuario_id JOIN eventos e ON e.id = i.evento_id
                          WHERE i.codigo = ? AND i.status = 'pago' AND i.presente = 1");
    $st->execute([$codigo]);
    $c = $st->fetch();
}

$pageTitle = 'Validar certificado - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <div class="auth-card auth-card-wide">
        <span class="eyebrow">AUTENTICIDADE</span>
        <h1>Validar certificado</h1>
        <p>Digite o código que aparece no rodapé do certificado.</p>
        <form method="get" class="validar-form">
            <input name="codigo" value="<?= h($codigo) ?>" placeholder="FT-XXXXXXXXXX" required>
            <button class="primary-btn" type="submit">Validar</button>
        </form>
        <?php if ($codigo !== ''): ?>
            <?php if ($c): ?>
                <div class="alert success" style="margin-top:20px">
                    <b>Certificado válido.</b><br>
                    <?= h($c['usuario_nome']) ?> participou de <b><?= h($c['titulo']) ?></b> (<?= dmy($c['data_evento']) ?>).<br>
                    Código <?= h($c['codigo']) ?>.
                </div>
            <?php else: ?>
                <div class="alert error" style="margin-top:20px">Nenhum certificado válido encontrado para este código.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
