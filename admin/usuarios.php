<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $perfil = $_POST['perfil'] ?? '';
    if (isset(PERFIS[$perfil])) {
        $pdo->prepare("UPDATE usuarios SET perfil = ? WHERE id = ?")->execute([$perfil, (int)($_POST['id'] ?? 0)]);
        flash('ok', 'Perfil atualizado.');
    }
    redirect('usuarios.php');
}

$lista = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM inscricoes i WHERE i.usuario_id = u.id AND i.status = 'pago') AS pagas
                        FROM usuarios u ORDER BY u.criado_em DESC")->fetchAll();
$pageTitle = 'Usuários';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1>Usuários</h1></div></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <?= flash_show() ?>
    <p class="admin-hint">O perfil é escolhido pelo próprio usuário no cadastro. Se uma atividade for exclusiva (ex.: só alunos), confira e ajuste o perfil aqui quando necessário.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Cadastro</th><th>Inscrições pagas</th><th>Perfil</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $u): ?>
        <tr>
            <td><strong><?= h($u['nome']) ?></strong></td>
            <td><?= h($u['email']) ?></td>
            <td><?= h($u['telefone']) ?></td>
            <td><?= dmy($u['criado_em']) ?></td>
            <td><?= (int)$u['pagas'] ?></td>
            <td>
                <form method="post" class="inline-form perfil-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <select name="perfil" onchange="this.form.submit()">
                        <?php foreach (PERFIS as $k => $r): ?><option value="<?= $k ?>" <?= $u['perfil'] === $k ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
                    </select>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="6">Nenhum usuário cadastrado ainda.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
