<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recuperacao.php';

if (!empty($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/index.php');
if (usuario_atual()) redirect(BASE_URL . '/minhas_inscricoes.php');

$erro = '';
$enviado = false;
$linkTeste = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) {
        $erro = 'Informe um e-mail válido.';
    } else {
        $pdo = db();
        $conta = conta_por_email($pdo, $email);
        // A resposta é sempre a mesma, exista a conta ou não (não revela quem tem cadastro).
        if ($conta && pedidos_reset_recentes($pdo, $conta['email']) < RESET_MAX_PEDIDOS_POR_HORA) {
            $token = criar_token_reset($pdo, $conta['email']);
            $link = url_site() . '/redefinir_senha.php?t=' . $token;
            $texto = "Olá, {$conta['nome']}!\n\n"
                   . "Recebemos um pedido para redefinir a senha da sua conta no Fatec Eventos Ourinhos.\n"
                   . "Para criar uma nova senha, abra o link abaixo (vale por " . RESET_SENHA_MINUTOS . " minutos e só pode ser usado uma vez):\n\n"
                   . "$link\n\n"
                   . "Se você não pediu isso, ignore este e-mail: sua senha continua a mesma.\n";
            enviar_email($conta['email'], 'Redefinição de senha - Fatec Eventos', $texto);
            if (EMAIL_MODO === 'tela') $linkTeste = $link;
        }
        $enviado = true;
    }
}
$pageTitle = 'Esqueci minha senha - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <form class="auth-card" method="post">
        <span class="eyebrow">RECUPERAR ACESSO</span>
        <h1>Esqueci minha senha</h1>
        <?php if ($enviado): ?>
            <div class="alert success">Se este e-mail estiver cadastrado, enviamos um link para criar uma nova senha. Confira também a caixa de spam. O link vale por <?= (int)RESET_SENHA_MINUTOS ?> minutos.</div>
            <?php if ($linkTeste !== ''): ?>
                <div class="alert error"><b>Modo de teste (EMAIL_MODO = 'tela').</b> Nenhum e-mail foi enviado; use o link abaixo:<br>
                    <a class="reset-link" href="<?= h($linkTeste) ?>"><?= h($linkTeste) ?></a></div>
            <?php endif; ?>
            <p class="auth-alt"><a href="<?= BASE_URL ?>/login.php">← Voltar para o login</a></p>
        <?php else: ?>
            <p>Informe o e-mail da sua conta. Alunos, professores, visitantes e administração usam o mesmo formulário.</p>
            <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
            <?= csrf_field() ?>
            <label>E-mail<input type="email" name="email" value="<?= h($email) ?>" required autofocus maxlength="160" autocomplete="email"></label>
            <button class="primary-btn" type="submit">Enviar link de redefinição →</button>
            <p class="auth-alt"><a href="<?= BASE_URL ?>/login.php">← Voltar para o login</a></p>
        <?php endif; ?>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
