<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

// Uma única tela serve para os dois cadastros simples (nome apenas).
$tipos = [
    'locais' => ['tabela' => 'locais', 'titulo' => 'Locais', 'singular' => 'local', 'dica' => 'Ex.: Quadra de esportes, Biblioteca, Sala 1, Auditório. Aparecem na lista de local ao cadastrar um evento.', 'coluna_evento' => 'local'],
    'organizadores' => ['tabela' => 'organizadores', 'titulo' => 'Organizadores', 'singular' => 'organizador', 'dica' => 'Quem organiza os eventos (aparece na página do evento e no certificado).', 'coluna_evento' => 'organizador_id'],
];
$tipo = $_GET['tipo'] ?? 'locais';
if (!isset($tipos[$tipo])) $tipo = 'locais';
$t = $tipos[$tipo];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acao = $_POST['acao'] ?? '';
    $nome = trim($_POST['nome'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($acao === 'novo' && $nome !== '') {
            $pdo->prepare("INSERT INTO {$t['tabela']} (nome) VALUES (?)")->execute([mb_substr($nome, 0, 160)]);
            flash('ok', ucfirst($t['singular']) . ' cadastrado.');
        } elseif ($acao === 'renomear' && $nome !== '' && $id) {
            $pdo->prepare("UPDATE {$t['tabela']} SET nome = ? WHERE id = ?")->execute([mb_substr($nome, 0, 160), $id]);
            flash('ok', 'Nome atualizado. Eventos que já usavam o nome antigo mantêm o texto anterior.');
        } elseif ($acao === 'excluir' && $id) {
            $pdo->prepare("DELETE FROM {$t['tabela']} WHERE id = ?")->execute([$id]);
            flash('ok', ucfirst($t['singular']) . ' excluído da lista. Eventos já cadastrados não são afetados.');
        }
    } catch (PDOException $e) {
        flash('erro', 'Já existe um cadastro com esse nome.');
    }
    redirect('cadastros.php?tipo=' . $tipo);
}

$lista = $pdo->query("SELECT * FROM {$t['tabela']} ORDER BY nome")->fetchAll();
$pageTitle = $t['titulo'];
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">CADASTROS</span><h1><?= h($t['titulo']) ?></h1></div></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <p class="admin-hint"><?= h($t['dica']) ?></p>
    <?= flash_show() ?>

    <form method="post" class="filters">
        <?= csrf_field() ?><input type="hidden" name="acao" value="novo">
        <input name="nome" placeholder="Novo <?= h($t['singular']) ?>" required maxlength="160" style="max-width:340px;margin:0">
        <button class="primary-btn" type="submit">+ Adicionar</button>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Nome</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $l): ?>
        <tr>
            <td>
                <form method="post" class="filters" style="margin:0">
                    <?= csrf_field() ?><input type="hidden" name="acao" value="renomear"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                    <input name="nome" value="<?= h($l['nome']) ?>" required maxlength="160" style="margin:0;max-width:340px">
                    <button class="outline-btn" type="submit">Salvar</button>
                </form>
            </td>
            <td class="actions">
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="danger" data-confirm="Excluir da lista?">Excluir</button></form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="2">Nada cadastrado ainda.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
