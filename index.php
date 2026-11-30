<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funcoes.php';
$pageTitle = 'Fatec Ourinhos - Eventos';
$pdo = db();

$stmt = $pdo->prepare("SELECT e.* FROM eventos e WHERE e.ativo = 1 AND e.data_evento >= ? ORDER BY e.data_evento ASC, e.hora ASC LIMIT 4");
$stmt->execute([date('Y-m-d')]);
$eventos = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<main>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">EVENTOS</span>
        <h1>Cursos, Palestras e <span>Workshops</span></h1>
        <p>A Fatec Ourinhos promove eventos que conectam estudantes, professores e o mercado.</p>
        <a class="primary-btn" href="<?= BASE_URL ?>/eventos.php">Ver eventos <span>→</span></a>
    </div>
    <div class="hero-visual">
    <img src="<?= BASE_URL ?>/assets/img/faculdade.png" alt="Fatec Ourinhos">
</div>
</section>

<section class="events-section">
    <div class="section-heading">
        <h2><i></i> Próximos eventos</h2>
        <a href="<?= BASE_URL ?>/eventos.php">Ver todos →</a>
    </div>

    <?php if (!$eventos): ?>
        <div class="empty-state">Nenhum evento futuro cadastrado.</div>
    <?php else: ?>
    <div class="event-grid">
        <?php foreach ($eventos as $evento): ?>
            <?php require __DIR__ . '/includes/card_evento.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

<section class="info-band">
    <div><span class="eyebrow">CONECTE-SE</span><h2>Conhecimento, tecnologia e oportunidades.</h2></div>
    <a class="outline-btn" href="<?= BASE_URL ?>/contato.php">Fale conosco</a>
</section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
