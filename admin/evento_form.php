<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireAdmin();
$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$evento = ['titulo'=>'','descricao'=>'','data_evento'=>'','hora'=>'','local'=>'','organizador_id'=>'','vagas'=>0,'valor'=>'0,00','inscricoes_ate'=>'','carga_horaria'=>'','imagem'=>'','ativo'=>1];
$erro = '';

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM eventos WHERE id = ?");
    $stmt->execute([$id]);
    $evento = $stmt->fetch();
    if (!$evento) die('Evento não encontrado.');
    $evento['valor'] = number_format((float)$evento['valor'], 2, ',', '');
}

$organizadores = $pdo->query("SELECT id, nome FROM organizadores ORDER BY nome")->fetchAll();
$locais = $pdo->query("SELECT nome FROM locais ORDER BY nome")->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $imagem = trim($_POST['imagem'] ?? '');
    try {
        $novo = salvar_imagem($_FILES['imagem_arquivo'] ?? [], 'evento');
        if ($novo !== '') $imagem = $novo;
    } catch (RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $local = ($_POST['local_sel'] ?? '') === '__outro' ? trim($_POST['local_outro'] ?? '') : trim($_POST['local_sel'] ?? '');
    $valorTxt = trim($_POST['valor'] ?? '0');
    $valorTxt = preg_match('/,/', $valorTxt) ? str_replace(['.', ','], ['', '.'], $valorTxt) : $valorTxt;
    $orgId = (int)($_POST['organizador_id'] ?? 0);
    $dados = [
        'titulo' => trim($_POST['titulo'] ?? ''),
        'descricao' => trim($_POST['descricao'] ?? ''),
        'data_evento' => $_POST['data_evento'] ?? '',
        'hora' => $_POST['hora'] ?? '',
        'local' => $local,
        'organizador_id' => $orgId ?: '',
        'vagas' => max(0, (int)($_POST['vagas'] ?? 0)),
        'valor' => trim($_POST['valor'] ?? '0'),
        'inscricoes_ate' => $_POST['inscricoes_ate'] ?? '',
        'carga_horaria' => max(0, (int)($_POST['carga_horaria'] ?? 0)),
        'imagem' => $imagem,
        'ativo' => isset($_POST['ativo']) ? 1 : 0,
    ];

    if ($erro) {
        // mantém o erro do upload
    } elseif (!$dados['titulo'] || !$dados['descricao'] || !$dados['data_evento'] || !$dados['hora'] || !$dados['local']) {
        $erro = 'Preencha os campos obrigatórios (inclusive o local).';
    } elseif (!is_numeric($valorTxt) || (float)$valorTxt < 0 || (float)$valorTxt > 99999999) {
        $erro = 'Valor inválido. Use 0 para curso gratuito (ex.: 50,00).';
    } elseif ($dados['inscricoes_ate'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dados['inscricoes_ate'])) {
        $erro = 'Data limite das inscrições inválida.';
    } else {
        $v = [$dados['titulo'], $dados['descricao'], $dados['data_evento'], $dados['hora'], $dados['local'],
              $orgId ?: null, $dados['vagas'], number_format((float)$valorTxt, 2, '.', ''), $dados['inscricoes_ate'] ?: null,
              $dados['carga_horaria'], $dados['imagem'], $dados['ativo']];
        if ($id) {
            $pdo->prepare("UPDATE eventos SET titulo=?, descricao=?, data_evento=?, hora=?, local=?, organizador_id=?, vagas=?, valor=?, inscricoes_ate=?, carga_horaria=?, imagem=?, ativo=? WHERE id=?")
                ->execute([...$v, $id]);
            flash('ok', 'Evento salvo.');
            redirect('eventos.php');
        } else {
            $pdo->prepare("INSERT INTO eventos (titulo, descricao, data_evento, hora, local, organizador_id, vagas, valor, inscricoes_ate, carga_horaria, imagem, ativo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute($v);
            flash('ok', 'Evento criado! Agora cadastre as atividades (programação) dele.');
            redirect('atividades.php?evento_id=' . (int)$pdo->lastInsertId());
        }
    }
    $evento = array_merge($evento, $dados);
}

$pageTitle = $id ? 'Editar Evento' : 'Novo Evento';
require __DIR__ . '/../includes/header.php';
?>
<main class="page admin-page">
    <div class="admin-top"><div><span class="eyebrow">PAINEL</span><h1><?= $id ? 'Editar evento' : 'Cadastrar evento' ?></h1></div><a href="eventos.php">← Voltar</a></div>
    <?php require __DIR__ . '/../includes/admin_nav.php'; ?>
    <?php if ($id): ?><p class="admin-hint">Programação deste evento: <a href="atividades.php?evento_id=<?= (int)$id ?>">gerenciar atividades →</a></p><?php endif; ?>
    <form class="form-card wide" method="post" enctype="multipart/form-data">
        <?php if ($erro): ?><div class="alert error"><?= h($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <div class="form-grid">
            <label>Título *<input name="titulo" value="<?= h($evento['titulo']) ?>" required></label>
            <label>Organizador do evento
                <select name="organizador_id">
                    <option value="">— Selecione —</option>
                    <?php foreach ($organizadores as $o): ?><option value="<?= (int)$o['id'] ?>" <?= (int)$evento['organizador_id'] === (int)$o['id'] ? 'selected' : '' ?>><?= h($o['nome']) ?></option><?php endforeach; ?>
                </select>
                <small class="muted"><a href="cadastros.php?tipo=organizadores">Gerenciar organizadores</a></small>
            </label>
            <?php $localAtual = $evento['local']; $emLista = in_array($localAtual, $locais, true); ?>
            <label>Local *
                <select name="local_sel" id="localSel">
                    <option value="">— Selecione —</option>
                    <?php foreach ($locais as $l): ?><option value="<?= h($l) ?>" <?= $localAtual === $l ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?>
                    <option value="__outro" <?= ($localAtual !== '' && !$emLista) ? 'selected' : '' ?>>Outro (digitar)…</option>
                </select>
                <input name="local_outro" id="localOutro" value="<?= $emLista ? '' : h($localAtual) ?>" placeholder="Digite o local" <?= ($localAtual !== '' && !$emLista) ? '' : 'hidden' ?>>
                <small class="muted"><a href="cadastros.php?tipo=locais">Gerenciar locais</a></small>
            </label>
            <label>Data do evento *<input type="date" name="data_evento" value="<?= h($evento['data_evento']) ?>" required></label>
            <label>Horário *<input type="time" name="hora" value="<?= h($evento['hora']) ?>" required></label>
            <label>Valor do curso (R$) — 0 = gratuito<input name="valor" value="<?= h($evento['valor']) ?>" inputmode="decimal" required placeholder="0,00"></label>
            <label>Vagas do curso — 0 = ilimitadas<input type="number" name="vagas" min="0" value="<?= (int)$evento['vagas'] ?>"></label>
            <label>Inscrições abertas até<input type="date" name="inscricoes_ate" value="<?= h($evento['inscricoes_ate']) ?>"></label>
            <label>Carga horária (horas, para o certificado)<input type="number" name="carga_horaria" min="0" value="<?= h($evento['carga_horaria']) ?>"></label>
            <label>Banner/imagem (enviar arquivo)<input type="file" name="imagem_arquivo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
            <label>ou Imagem (URL/caminho)<input name="imagem" value="<?= h($evento['imagem']) ?>" placeholder="assets/img/event-default.svg"></label>
        </div>
        <?php if (!empty($evento['imagem'])): ?><p class="admin-hint">Imagem atual: <a href="<?= h(img_url($evento['imagem'])) ?>" target="_blank" rel="noopener"><?= h($evento['imagem']) ?></a>. Para trocar, envie outro arquivo.</p><?php endif; ?>
        <label>Descrição *<textarea name="descricao" rows="8" required><?= h($evento['descricao']) ?></textarea></label>
        <label class="check"><input type="checkbox" name="ativo" <?= $evento['ativo'] ? 'checked' : '' ?>> Publicar evento no site</label>
        <button class="primary-btn" type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar evento' ?> →</button>
    </form>
</main>
<script>
(function(){var s=document.getElementById('localSel'),o=document.getElementById('localOutro');
function t(){var x=s.value==='__outro';o.hidden=!x;o.required=x;}
s.addEventListener('change',t);t();})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
