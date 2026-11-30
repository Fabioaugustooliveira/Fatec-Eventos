<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$next = $_GET['next'] ?? ($_POST['next'] ?? '');

if (!empty($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/index.php');
if (usuario_atual()) redirect(next_seguro($next, BASE_URL . '/minhas_inscricoes.php'));

$erro = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $pdo = db();

    // 1) Administrador
    $st = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $admin = $st->fetch();
    if ($admin && password_verify($senha, $admin['senha'])) {
        fazer_login_sessao('admin', $admin);
        redirect(BASE_URL . '/admin/index.php');
    }

    // 2) Aluno, professor ou visitante
    $st = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();
    if ($u && password_verify($senha, $u['senha'])) {
        fazer_login_sessao('usuario', $u);
        redirect(next_seguro($next, BASE_URL . '/minhas_inscricoes.php'));
    }
    $erro = 'E-mail ou senha inválidos.';
}
$pageTitle = 'Entrar - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <form class="auth-card" method="post">
        <span class="eyebrow">ÁREA DO PARTICIPANTE</span>
        <h1>Entrar</h1>
        <p>Alunos, professores, visitantes e administração entram por aqui.</p>
        <?= flash_show() ?>
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= h($next) ?>">
        <label>E-mail<input type="email" name="email" value="<?= h($email) ?>" required autofocus></label>
        <label>Senha<input type="password" name="senha" required></label>
        <p class="forgot-link"><a href="<?= BASE_URL ?>/esqueci_senha.php">Esqueci minha senha</a></p>
        <button class="primary-btn" type="submit">Entrar →</button>
        <p class="auth-alt">Ainda não tem conta? <a href="<?= BASE_URL ?>/cadastro.php<?= $next ? '?next=' . urlencode($next) : '' ?>">Criar conta grátis</a></p>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
