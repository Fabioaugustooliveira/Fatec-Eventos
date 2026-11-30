<?php
require_once __DIR__ . '/config/database.php';
$pageTitle = 'Contato - Fatec Ourinhos';
$mensagem = '';
$erro = '';
$assuntoInicial = $_GET['assunto'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $assunto = trim($_POST['assunto'] ?? '');
    $texto = trim($_POST['mensagem'] ?? '');

    if (!$nome || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$assunto || !$texto) {
        $erro = 'Preencha todos os campos corretamente.';
    } else {
        $stmt = db()->prepare("INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $email, $assunto, $texto]);
        $mensagem = 'Mensagem enviada com sucesso!';
        $assuntoInicial = '';
    }
}
require __DIR__ . '/includes/header.php';
?>
<main class="page">
<section class="page-hero">
    <span class="eyebrow">FALE CONOSCO</span>
    <h1>Entre em contato</h1>
    <p>Envie uma dúvida, sugestão ou interesse em algum evento.</p>
</section>

<section class="contact-layout">
    <div class="contact-info">
        <h2>Vamos conversar.</h2>
        <p>Use o formulário ao lado para tirar duvidas,para erros, doações e parcerias.</p>
        <div class="contact-item">⌖ Fatec Eventos Ourinhos</div>
        <div class="contact-item">✉ contato@fateceventosourinhos.edu.br</div>
    </div>
    <form class="form-card" method="post">
        <?php if ($mensagem): ?><div class="alert success"><?= htmlspecialchars($mensagem) ?></div><?php endif; ?>
        <?php if ($erro): ?><div class="alert error"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
        <label>Nome<input name="nome" required></label>
        <label>E-mail<input type="email" name="email" required></label>
        <label>Assunto<input name="assunto" value="<?= htmlspecialchars($assuntoInicial) ?>" required></label>
        <label>Mensagem<textarea name="mensagem" rows="6" required></textarea></label>
        <button class="primary-btn" type="submit">Enviar mensagem →</button>
    </form>
</section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
