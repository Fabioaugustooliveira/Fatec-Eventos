<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$next = $_GET['next'] ?? ($_POST['next'] ?? '');
if (!empty($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/index.php');
if (usuario_atual()) redirect(next_seguro($next, BASE_URL . '/minhas_inscricoes.php'));

$erro = '';
$v = ['nome' => '', 'email' => '', 'telefone' => '', 'perfil' => 'aluno'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v['nome'] = trim($_POST['nome'] ?? '');
    $v['email'] = trim($_POST['email'] ?? '');
    $v['telefone'] = trim($_POST['telefone'] ?? '');
    $v['perfil'] = $_POST['perfil'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $senha2 = $_POST['senha2'] ?? '';

    if ($v['nome'] === '' || mb_strlen($v['nome']) > 120) {
        $erro = 'Informe seu nome completo.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 160) {
        $erro = 'Informe um e-mail válido.';
    } elseif (!isset(PERFIS[$v['perfil']])) {
        $erro = 'Escolha o seu perfil.';
    } elseif (strlen($senha) < 8) {
        $erro = 'A senha precisa ter pelo menos 8 caracteres.';
    } elseif ($senha !== $senha2) {
        $erro = 'As senhas não conferem.';
    } else {
        $pdo = db();
        $st = $pdo->prepare("SELECT 1 FROM usuarios WHERE email = ? UNION SELECT 1 FROM admins WHERE email = ?");
        $st->execute([$v['email'], $v['email']]);
        if ($st->fetchColumn()) {
            $erro = 'Já existe uma conta com este e-mail. Faça login.';
        } else {
            $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil, telefone, criado_em) VALUES (?,?,?,?,?,?)")
                ->execute([$v['nome'], $v['email'], password_hash($senha, PASSWORD_DEFAULT), $v['perfil'],
                           mb_substr($v['telefone'], 0, 30) ?: null, date('Y-m-d H:i:s')]);
            fazer_login_sessao('usuario', ['id' => (int)$pdo->lastInsertId()]);
            redirect(next_seguro($next, BASE_URL . '/minhas_inscricoes.php'));
        }
    }
}
$pageTitle = 'Criar conta - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <form class="auth-card auth-card-wide" method="post">
        <span class="eyebrow">NOVA CONTA</span>
        <h1>Criar conta</h1>
        <p>Cadastre-se para se inscrever nos eventos e emitir seus certificados.</p>
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= h($next) ?>">

        <span class="field-label">Eu sou</span>
        <div class="perfil-choice">
            <?php foreach (PERFIS as $chave => $rotulo): ?>
            <label class="perfil-opt">
                <input type="radio" name="perfil" value="<?= $chave ?>" <?= $v['perfil'] === $chave ? 'checked' : '' ?>>
                <span><?= $rotulo ?></span>
            </label>
            <?php endforeach; ?>
        </div>

        <label>Nome completo<input name="nome" value="<?= h($v['nome']) ?>" required maxlength="120"></label>
        <label>E-mail<input type="email" name="email" value="<?= h($v['email']) ?>" required maxlength="160"></label>
        <label>Telefone (opcional)<input name="telefone" value="<?= h($v['telefone']) ?>" maxlength="30"></label>
        <div class="form-grid">
            <label>Senha (mín. 8 caracteres)<input type="password" name="senha" required minlength="8" autocomplete="new-password"></label>
            <label>Repita a senha<input type="password" name="senha2" required minlength="8" autocomplete="new-password"></label>
        </div>
        <button class="primary-btn" type="submit">Criar conta →</button>
        <p class="auth-alt">Já tem conta? <a href="<?= BASE_URL ?>/login.php<?= $next ? '?next=' . urlencode($next) : '' ?>">Entrar</a></p>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
