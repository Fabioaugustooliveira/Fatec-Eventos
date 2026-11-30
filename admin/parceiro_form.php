<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireAdmin();
$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$p = ['nome' => '', 'tipo' => 'parceiro', 'descricao' => '', 'logo' => '', 'site' => '', 'ordem' => 0, 'ativo' => 1];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM parceiros WHERE id = ?");
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) die('Registro não encontrado.');
}
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $logo = trim($_POST['logo'] ?? '');
    try {
        $novo = salvar_imagem($_FILES['logo_arquivo'] ?? [], 'parceiro');
        if ($novo !== '') $logo = $novo;
    } catch (RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $site = trim($_POST['site'] ?? '');
    if ($site !== '' && !preg_match('#^https?://#i', $site)) $site = 'https://' . $site;
    $p = [
        'nome' => trim($_POST['nome'] ?? ''),
        'tipo' => ($_POST['tipo'] ?? '') === 'doador' ? 'doador' : 'parceiro',
        'descricao' => trim($_POST['descricao'] ?? ''),
        'logo' => $logo, 'site' => $site,
        'ordem' => (int)($_POST['ordem'] ?? 0),
        'ativo' => isset($_POST['ativo']) ? 1 : 0,
    ];
    if ($erro) {
    } elseif ($p['nome'] === '' || mb_strlen($p['nome']) > 160) {
        $erro = 'Informe o nome.';
    } elseif ($site !== '' && !filter_var($site, FILTER_VALIDATE_URL)) {
        $erro = 'Endereço do site inválido.';
    } else {
        $v = [$p['nome'], $p['tipo'], $p['descricao'], $p['logo'], $p['site'], $p['ordem'], $p['ativo']];
        if ($id) {
            $pdo->prepare("UPDATE parceiros SET nome=?, tipo=?, descricao=?, logo=?, site=?, ordem=?, ativo=? WHERE id=?")->execute([...$v, $id]);
        } else {
            $pdo->prepare("INSERT INTO parceiros (nome, tipo, descricao, logo, site, ordem, ativo) VALUES (?,?,?,?,?,?,?)")->execute($v);
        }
        flash('ok', 'Salvo.');
        redirect('parceiros.php');
    }
}

$pageTitle = $id ? 'Editar parceiro/doador' : 'Novo parceiro/doador';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PARCEIROS E DOADORES</span><h1><?= $id ? 'Editar' : 'Novo cadastro' ?></h1></div><a href="parceiros.php">← Voltar</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <form class="form-card wide" method="post" enctype="multipart/form-data">
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <div class="form-grid">
            <label>Nome *<input name="nome" value="<?= h($p['nome']) ?>" required maxlength="160"></label>
            <label>Tipo
                <select name="tipo">
                    <option value="parceiro" <?= $p['tipo'] === 'parceiro' ? 'selected' : '' ?>>Parceiro</option>
                    <option value="doador" <?= $p['tipo'] === 'doador' ? 'selected' : '' ?>>Doador</option>
                </select>
            </label>
            <label>Logo/foto (enviar arquivo)<input type="file" name="logo_arquivo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
            <label>ou Logo (URL/caminho)<input name="logo" value="<?= h($p['logo']) ?>"></label>
            <label>Site (opcional)<input name="site" value="<?= h($p['site']) ?>" placeholder="https://..."></label>
            <label>Ordem de exibição<input type="number" name="ordem" value="<?= (int)$p['ordem'] ?>"></label>
        </div>
        <?php if (!empty($p['logo'])): ?><p class="admin-hint">Logo atual: <a href="<?= h(img_url($p['logo'])) ?>" target="_blank" rel="noopener"><?= h($p['logo']) ?></a></p><?php endif; ?>
        <label>Descrição / agradecimento<textarea name="descricao" rows="4"><?= h($p['descricao']) ?></textarea></label>
        <label class="check"><input type="checkbox" name="ativo" <?= $p['ativo'] ? 'checked' : '' ?>> Mostrar no site</label>
        <button class="primary-btn" type="submit">Salvar →</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
