<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funcoes.php';

$todos = db()->query("SELECT * FROM parceiros WHERE ativo = 1 ORDER BY ordem, nome")->fetchAll();
$grupos = ['parceiro' => ['Nossos parceiros', 'Instituições e empresas que caminham com a Fatec.'],
           'doador'   => ['Doadores', 'Pessoas e organizações que tornam nossos eventos possíveis. Obrigado!']];

$pageTitle = 'Parceiros e doadores - Fatec Ourinhos';
require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <section class="page-hero">
        <span class="eyebrow">QUEM APOIA</span>
        <h1>Parceiros e doadores</h1>
        <p>Agradecemos a todos que apoiam os eventos e as atividades da Fatec Ourinhos.</p>
    </section>

    <section class="events-section">
        <?php if (!$todos): ?><div class="empty-state">Em breve divulgaremos nossos parceiros e doadores.</div><?php endif; ?>
        <?php foreach ($grupos as $tipo => [$titulo, $sub]):
            $itens = array_filter($todos, fn($x) => $x['tipo'] === $tipo);
            if (!$itens) continue; ?>
        <div class="section-heading"><h2><i></i> <?= h($titulo) ?></h2></div>
        <p class="admin-hint"><?= h($sub) ?></p>
        <div class="partner-grid">
            <?php foreach ($itens as $p):
                $tag = $p['site'] ? 'a' : 'div'; ?>
            <<?= $tag ?> class="partner-card" <?= $p['site'] ? 'href="' . h($p['site']) . '" target="_blank" rel="noopener noreferrer"' : '' ?>>
                <div class="partner-logo">
                    <?php if (trim((string)$p['logo']) !== ''): ?><img src="<?= h(img_url($p['logo'])) ?>" alt="Logo de <?= h($p['nome']) ?>" loading="lazy">
                    <?php else: ?><span><?= h(mb_strtoupper(mb_substr($p['nome'], 0, 1))) ?></span><?php endif; ?>
                </div>
                <h3><?= h($p['nome']) ?></h3>
                <?php if (trim((string)$p['descricao']) !== ''): ?><p><?= nl2br(h($p['descricao'])) ?></p><?php endif; ?>
            </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
