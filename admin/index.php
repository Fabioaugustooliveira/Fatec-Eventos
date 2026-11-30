<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();
$eventos = (int)$pdo->query("SELECT COUNT(*) FROM eventos")->fetchColumn();
$mensagens = (int)$pdo->query("SELECT COUNT(*) FROM mensagens WHERE lida = 0")->fetchColumn();
$st = $pdo->prepare("SELECT COUNT(*) FROM eventos WHERE ativo = 1 AND data_evento >= ?");
$st->execute([date('Y-m-d')]);
$proximos = (int)$st->fetchColumn();
$pagas = (int)$pdo->query("SELECT COUNT(*) FROM inscricoes WHERE status = 'pago'")->fetchColumn();
$analise = (int)$pdo->query("SELECT COUNT(*) FROM inscricoes WHERE status = 'aguardando'")->fetchColumn();
$receita = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM inscricoes WHERE status = 'pago'")->fetchColumn();
$usuarios = (int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$despesaC = (int)$pdo->query("SELECT COALESCE(SUM(ROUND(quantidade * valor_unitario * 100)), 0) FROM despesas")->fetchColumn();
$presentes = (int)$pdo->query("SELECT COUNT(*) FROM inscricoes WHERE status = 'pago' AND presente = 1")->fetchColumn();
$semPresenca = $pagas - $presentes;
$pageTitle = 'Painel Administrativo';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">ADMINISTRAÇÃO</span><h1>Olá, <?= h($_SESSION['admin_nome']) ?>.</h1></div></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>

    <?php if (PAGAMENTO_MODO === 'simulado'): ?>
        <div class="alert error"><b>Pagamento em modo de demonstração.</b> Todo pagamento é aprovado automaticamente. Antes de publicar o site, troque <code>PAGAMENTO_MODO</code> para <code>'manual'</code> em <code>config/config.php</code> e informe sua <code>PIX_CHAVE</code>.</div>
    <?php endif; ?>

    <?php if (EMAIL_MODO === 'tela'): ?>
        <div class="alert error"><b>"Esqueci minha senha" em modo de teste.</b> O link de redefinição aparece na tela em vez de ser enviado por e-mail. Antes de publicar o site, troque <code>EMAIL_MODO</code> para <code>'mail'</code> em <code>config/config.php</code>.</div>
    <?php endif; ?>

    <div class="stats stats-4">
        <div><span>Eventos cadastrados</span><strong><?= $eventos ?></strong></div>
        <div><span>Próximos eventos</span><strong><?= $proximos ?></strong></div>
        <div><span>Inscrições pagas</span><strong><?= $pagas ?></strong></div>
        <div><span>Receita confirmada</span><strong><?= money($receita) ?></strong></div>
        <div><span>Pagamentos para confirmar</span><strong><?= $analise ?></strong></div>
        <div><span>Usuários cadastrados</span><strong><?= $usuarios ?></strong></div>
        <div><span>Mensagens não lidas</span><strong><?= $mensagens ?></strong></div>
        <div><span>Despesas lançadas</span><strong class="stat-money"><?= money($despesaC / 100) ?></strong></div>
        <div><span>Presenças confirmadas</span><strong><?= $presentes ?></strong></div>
        <div><span>Pagos sem presença</span><strong><?= $semPresenca ?></strong></div>
    </div>
    <div class="admin-actions">
        <a class="primary-btn" href="eventos.php">Gerenciar eventos →</a>
        <a class="outline-btn" href="inscricoes.php<?= $analise ? '?status=aguardando' : '' ?>">Inscrições e pagamentos</a>
        <a class="outline-btn" href="presenca.php">Lista de presença</a>
        <a class="outline-btn" href="despesas.php">Despesas por evento</a>
        <a class="outline-btn" href="mensagens.php">Ver mensagens</a>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
