<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pdo = db();

$eventoId = filter_input(INPUT_GET, 'evento_id', FILTER_VALIDATE_INT);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$st = $pdo->prepare("SELECT * FROM eventos WHERE id = ?");
$st->execute([$eventoId]);
$evento = $st->fetch();
if (!$evento) die('Evento não encontrado.');

$a = ['titulo' => '', 'descricao' => '', 'data_atividade' => $evento['data_evento'], 'hora' => '', 'local' => '', 'vagas' => 0, 'ordem' => 0, 'ativo' => 1];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM atividades WHERE id = ? AND evento_id = ?");
    $st->execute([$id, $eventoId]);
    $a = $st->fetch();
    if (!$a) die('Atividade não encontrada.');
    if (!empty($a['hora'])) $a['hora'] = substr($a['hora'], 0, 5);
}
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = [
        'titulo' => trim($_POST['titulo'] ?? ''),
        'descricao' => trim($_POST['descricao'] ?? ''),
        'data_atividade' => $_POST['data_atividade'] ?? '',
        'hora' => $_POST['hora'] ?? '',
        'local' => trim($_POST['local'] ?? ''),
        'vagas' => max(0, (int)($_POST['vagas'] ?? 0)),
        'ordem' => (int)($_POST['ordem'] ?? 0),
        'ativo' => isset($_POST['ativo']) ? 1 : 0,
    ];
    if ($a['titulo'] === '' || mb_strlen($a['titulo']) > 180) {
        $erro = 'Informe o título da atividade.';
    } elseif ($a['data_atividade'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $a['data_atividade'])) {
        $erro = 'Data inválida.';
    } elseif (mb_strlen($a['local']) > 180) {
        $erro = 'O local pode ter no máximo 180 caracteres.';
    } elseif ($a['hora'] !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $a['hora'])) {
        $erro = 'Horário inválido.';
    } else {
        $campos = [$a['titulo'], $a['descricao'], $a['data_atividade'] ?: null, $a['hora'] ?: null, $a['local'] ?: null, $a['vagas'], $a['ordem'], $a['ativo']];
        if ($id) {
            $pdo->prepare("UPDATE atividades SET titulo=?, descricao=?, data_atividade=?, hora=?, local=?, vagas=?, ordem=?, ativo=? WHERE id=? AND evento_id=?")
                ->execute([...$campos, $id, $eventoId]);
        } else {
            $pdo->prepare("INSERT INTO atividades (titulo, descricao, data_atividade, hora, local, vagas, ordem, ativo, evento_id) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([...$campos, $eventoId]);
        }
        flash('ok', 'Atividade salva.');
        redirect('atividades.php?evento_id=' . $eventoId);
    }
}

$pageTitle = $id ? 'Editar atividade' : 'Nova atividade';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow"><?= h($evento['titulo']) ?></span><h1><?= $id ? 'Editar atividade' : 'Nova atividade' ?></h1></div><a href="atividades.php?evento_id=<?= (int)$eventoId ?>">← Voltar</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <form class="form-card wide" method="post">
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label>Título *<input name="titulo" value="<?= h($a['titulo']) ?>" required maxlength="180" placeholder="Ex.: Minicurso de Python"></label>
        <label>Descrição<textarea name="descricao" rows="4" placeholder="Conteúdo, palestrante, requisitos..."><?= h($a['descricao']) ?></textarea></label>
        <div class="form-grid">
            <label>Data<input type="date" name="data_atividade" value="<?= h($a['data_atividade']) ?>"></label>
            <label>Horário<input type="time" name="hora" value="<?= h($a['hora']) ?>"></label>
            <label>Local da atividade — vazio = local do evento (<?= h($evento['local']) ?>)<input name="local" value="<?= h($a['local']) ?>" maxlength="180" placeholder="Ex.: Laboratório 3, Auditório, Quadra de esportes"></label>
            <label>Vagas da atividade — 0 = ilimitadas<input type="number" name="vagas" min="0" value="<?= (int)$a['vagas'] ?>"></label>
            <label>Ordem de exibição<input type="number" name="ordem" value="<?= (int)$a['ordem'] ?>"></label>
        </div>
        <label class="check"><input type="checkbox" name="ativo" <?= $a['ativo'] ? 'checked' : '' ?>> Publicar atividade no site</label>
        <button class="primary-btn" type="submit">Salvar atividade →</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
