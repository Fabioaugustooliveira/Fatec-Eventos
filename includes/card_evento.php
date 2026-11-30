<?php
/** Card de evento. Espera $evento e opcional $mostrarData. */
require_once __DIR__ . '/inscricoes.php';
$url = BASE_URL . '/evento.php?id=' . (int)$evento['id'];
$infoCard = info_evento(db(), $evento);
$precoTxt = (float)$evento['valor'] > 0 ? money($evento['valor']) : 'Gratuito';
?>
<article class="event-card">
    <div class="event-image" style="background-image: url('<?= css_url($evento['imagem']) ?>');">
        <div class="date-badge"><strong><?= date('d', strtotime($evento['data_evento'])) ?></strong><span><?= mes_abrev($evento['data_evento']) ?></span></div>
    </div>
    <div class="event-body">
        <h3><?= h($evento['titulo']) ?></h3>
        <p>⌖ <?= h($evento['local']) ?></p>
        <p>◷ <?= !empty($mostrarData) ? dmy($evento['data_evento']) . ' às ' : '' ?><?= date('H:i', strtotime($evento['hora'])) ?></p>
        <p class="card-tags"><span class="tag tag-price"><?= h($precoTxt) ?></span><span class="tag <?= $infoCard['esgotado'] ? 'tag-off' : '' ?>"><?= h(vagas_texto($infoCard)) ?></span></p>
        <span class="round-arrow">→</span>
    </div>
    <a class="card-link" href="<?= $url ?>" aria-label="Abrir evento: <?= h($evento['titulo']) ?>"></a>
</article>
