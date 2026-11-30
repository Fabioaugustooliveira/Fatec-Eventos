<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funcoes.php';
$pageTitle = 'Eventos - Fatec Ourinhos';
$pdo = db();

$busca = trim($_GET['busca'] ?? '');
if ($busca !== '') {
    $stmt = $pdo->prepare("SELECT e.* FROM eventos e WHERE e.ativo = 1 AND (e.titulo LIKE ? OR e.descricao LIKE ? OR e.local LIKE ?) ORDER BY e.data_evento ASC, e.hora ASC");
    $term = "%$busca%";
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt = $pdo->query("SELECT e.* FROM eventos e WHERE e.ativo = 1 ORDER BY e.data_evento ASC, e.hora ASC");
}
$eventos = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<main class="page">
    <section class="page-hero">
        <span class="eyebrow">AGENDA FATEC</span>
        <h1>Todos os eventos</h1>
        <p>Encontre palestras, workshops, cursos, semanas acadêmicas e outras atividades.</p>
    </section>

    <section class="events-section">
        <?php if ($busca): ?><p class="search-result">Resultados para: <strong><?= h($busca) ?></strong></p><?php endif; ?>
        <div class="event-grid event-grid-large">
            <?php foreach ($eventos as $evento): ?>
            <?php $mostrarData = true; require __DIR__ . '/includes/card_evento.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php if (!$eventos): ?><div class="empty-state">Nenhum evento encontrado.</div><?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
