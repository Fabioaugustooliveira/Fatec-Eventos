<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/recuperacao.php';

if (!empty($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/index.php');
if (usuario_atual()) redirect(BASE_URL . '/minhas_inscricoes.php');

$token = (string)($_GET['t'] ?? ($_POST['t'] ?? ''));
$pdo = db();
$reset = token_reset_valido($pdo, $token);
$erro = '';

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $senha = $_POST['senha'] ?? '';
    $senha2 = $_POST['senha2'] ?? '';
    if (strlen($senha) < 8) {
        $erro = 'A senha precisa ter pelo menos 8 caracteres.';
    } elseif ($senha !== $senha2) {
        $erro = 'As senhas não conferem.';
    } else {
        $conta = conta_por_email($pdo, $reset['email']);
        if (!$conta) {
            $reset = null;   // a conta deixou de existir
        } else {
            $pdo->beginTransaction();
            try {
                // $conta['tabela'] vem de uma lista fixa ('admins' ou 'usuarios')
                $pdo->prepare("UPDATE {$conta['tabela']} SET senha = ? WHERE id = ?")
                    ->execute([password_hash($senha, PASSWORD_DEFAULT), (int)$conta['id']]);
                // Invalida este e qualquer outro link ainda aberto deste e-mail.
                $pdo->prepare("UPDATE recuperacao_senha SET usado_em = ? WHERE email = ? AND usado_em IS NULL")
                    ->execute([date('Y-m-d H:i:s'), $reset['email']]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            flash('ok', 'Senha alterada com sucesso. Entre com a nova senha.');
            redirect(BASE_URL . '/login.php');
        }
    }
}
$pageTitle = 'Nova senha - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <?php if (!$reset): ?>
    <div class="auth-card">
        <span class="eyebrow">LINK INVÁLIDO</span>
        <h1>Link expirado</h1>
        <p>Este link de redefinição não é mais válido (ele expira em <?= (int)RESET_SENHA_MINUTOS ?> minutos e só funciona uma vez). Peça um novo.</p>
        <a class="primary-btn" href="<?= BASE_URL ?>/esqueci_senha.php">Pedir novo link →</a>
    </div>
    <?php else: ?>
    <form class="auth-card" method="post">
        <span class="eyebrow">NOVA SENHA</span>
        <h1>Criar nova senha</h1>
        <p>Escolha uma senha com pelo menos 8 caracteres.</p>
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= h($token) ?>">
        <label>Nova senha<input type="password" name="senha" required minlength="8" autofocus autocomplete="new-password"></label>
        <label>Repita a nova senha<input type="password" name="senha2" required minlength="8" autocomplete="new-password"></label>
        <button class="primary-btn" type="submit">Salvar nova senha →</button>
    </form>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
