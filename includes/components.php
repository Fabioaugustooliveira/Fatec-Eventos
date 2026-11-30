<?php
/* Componentes visuais reutilizados em várias páginas */

function render_event_card(array $ev, bool $comPeriodo = false): void {
    $imagem = css_url($ev['imagem'] ?? '');
    $nAtiv  = (int)($ev['total_atividades'] ?? 0);
    $fim    = $ev['data_fim'] ?: $ev['data_evento'];
    $encerrado = $fim < date('Y-m-d');
    ?>
    <article class="event-card reveal">
        <div class="event-image" style="background-image: url('<?= $imagem ?>');">
            <div class="date-badge"><strong><?= date('d', strtotime($ev['data_evento'])) ?></strong><span><?= mes_abrev($ev['data_evento']) ?></span></div>
            <?php if ($encerrado): ?><span class="chip chip-dark">Encerrado</span>
            <?php elseif ($nAtiv > 0): ?><span class="chip"><?= $nAtiv ?> <?= $nAtiv === 1 ? 'atividade' : 'atividades' ?></span><?php endif; ?>
        </div>
        <div class="event-body">
            <h3><?= e($ev['titulo']) ?></h3>
            <p>⌖ <?= e($ev['local']) ?></p>
            <p>◷ <?= $comPeriodo ? e(periodo_evento($ev)) : e(hora_hm($ev['hora'])) ?></p>
            <a class="round-arrow" href="<?= BASE_URL ?>/evento.php?id=<?= (int)$ev['id'] ?>" aria-label="Ver <?= e($ev['titulo']) ?>">→</a>
        </div>
    </article>
    <?php
}

/* SQL base dos eventos com a contagem de atividades publicadas */
function sql_eventos_base(): string {
    return "SELECT e.*, (SELECT COUNT(*) FROM atividades a WHERE a.evento_id = e.id AND a.ativo = 1) AS total_atividades FROM eventos e";
}
