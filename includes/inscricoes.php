<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/funcoes.php';

class InscricaoException extends RuntimeException {}

function cutoff_reserva(): string {
    return date('Y-m-d H:i:s', time() - RESERVA_MINUTOS * 60);
}

/** Vagas já ocupadas no evento (pagas, em análise ou reservadas recentemente). */
function vagas_ocupadas(PDO $pdo, int $eventoId, int $ignorarInscricao = 0): int {
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM inscricoes
          WHERE evento_id = ? AND id <> ?
            AND (status IN ('pago','aguardando') OR (status = 'pendente' AND criado_em >= ?))"
    );
    $st->execute([$eventoId, $ignorarInscricao, cutoff_reserva()]);
    return (int)$st->fetchColumn();
}

/** Situação de vagas e prazo de um evento. */
function info_evento(PDO $pdo, array $evento): array {
    $limite = (int)$evento['vagas'];
    $ocupadas = vagas_ocupadas($pdo, (int)$evento['id']);
    $restantes = $limite > 0 ? max(0, $limite - $ocupadas) : null;
    $hoje = date('Y-m-d');
    $prazo = !empty($evento['inscricoes_ate']) ? $evento['inscricoes_ate'] : $evento['data_evento'];
    return [
        'limite' => $limite, 'ocupadas' => $ocupadas, 'restantes' => $restantes,
        'esgotado' => $limite > 0 && $restantes <= 0,
        'encerrado' => $evento['data_evento'] < $hoje || $prazo < $hoje,
        'prazo' => $prazo,
    ];
}

/** Rótulo curto de vagas para cards. */
function vagas_texto(array $info): string {
    if ($info['limite'] <= 0) return 'Vagas ilimitadas';
    if ($info['esgotado']) return 'Esgotado';
    return $info['restantes'] . ($info['restantes'] === 1 ? ' vaga restante' : ' vagas restantes');
}

/** Vagas já ocupadas numa atividade (inscrições pagas, em análise ou reservadas recentemente). */
function vagas_ocupadas_atividade(PDO $pdo, int $atividadeId, int $ignorarInscricao = 0): int {
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM inscricao_atividades ia
           JOIN inscricoes i ON i.id = ia.inscricao_id
          WHERE ia.atividade_id = ? AND i.id <> ?
            AND (i.status IN ('pago','aguardando') OR (i.status = 'pendente' AND i.criado_em >= ?))"
    );
    $st->execute([$atividadeId, $ignorarInscricao, cutoff_reserva()]);
    return (int)$st->fetchColumn();
}

/** Atividades publicadas de um evento, com vagas restantes de cada uma. */
function atividades_evento(PDO $pdo, int $eventoId): array {
    $st = $pdo->prepare("SELECT * FROM atividades WHERE evento_id = ? AND ativo = 1 ORDER BY data_atividade ASC, hora ASC, ordem ASC, id ASC");
    $st->execute([$eventoId]);
    $lista = $st->fetchAll();
    foreach ($lista as &$a) {
        $limite = (int)$a['vagas'];
        $a['limite'] = $limite;
        $a['ocupadas'] = vagas_ocupadas_atividade($pdo, (int)$a['id']);
        $a['restantes'] = $limite > 0 ? max(0, $limite - $a['ocupadas']) : null;
        $a['esgotada'] = $limite > 0 && $a['restantes'] <= 0;
    }
    unset($a);
    return $lista;
}

/** Atividades escolhidas em cada inscrição: [inscricao_id => [linhas]]. */
function atividades_das_inscricoes(PDO $pdo, array $ids): array {
    if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT ia.inscricao_id, a.id, a.titulo, a.data_atividade, a.hora
                           FROM inscricao_atividades ia JOIN atividades a ON a.id = ia.atividade_id
                          WHERE ia.inscricao_id IN ($in) ORDER BY a.data_atividade, a.hora, a.id");
    $st->execute(array_values($ids));
    $out = [];
    foreach ($st->fetchAll() as $r) $out[$r['inscricao_id']][] = $r;
    return $out;
}

/** "30/12 às 09:30" a partir de data/hora de uma atividade ('' se não tiver). */
function quando_atividade(array $a): string {
    $p = [];
    if (!empty($a['data_atividade'])) $p[] = dmy($a['data_atividade'], 'd/m');
    if (!empty($a['hora'])) $p[] = date('H:i', strtotime($a['hora']));
    return implode(' às ', $p);
}

function gerar_codigo(PDO $pdo): string {
    do {
        $codigo = 'FT-' . strtoupper(bin2hex(random_bytes(5)));
        $st = $pdo->prepare("SELECT 1 FROM inscricoes WHERE codigo = ?");
        $st->execute([$codigo]);
    } while ($st->fetchColumn());
    return $codigo;
}

/**
 * O certificado só é liberado para inscrição PAGA com PRESENÇA confirmada pela organização.
 * (A inscrição precisa trazer as colunas status e presente.)
 */
function certificado_liberado(array $insc): bool {
    return ($insc['status'] ?? '') === 'pago' && !empty($insc['presente']);
}

/** O evento já começou (a data do evento é hoje ou passou)? */
function evento_ja_aconteceu(string $dataEvento): bool {
    return $dataEvento <= date('Y-m-d');
}

/**
 * Confirma (ou desfaz) a presença de uma inscrição PAGA. $metodo: 'lista' ou 'codigo'.
 * Retorna true se algo mudou; false se já estava assim ou se a inscrição não está paga.
 */
function marcar_presenca(PDO $pdo, int $inscricaoId, bool $presente, string $metodo = 'lista'): bool {
    if ($presente) {
        $st = $pdo->prepare("UPDATE inscricoes SET presente = 1, presenca_em = ?, presenca_metodo = ?
                              WHERE id = ? AND status = 'pago' AND presente = 0");
        $st->execute([date('Y-m-d H:i:s'), $metodo, $inscricaoId]);
    } else {
        $st = $pdo->prepare("UPDATE inscricoes SET presente = 0, presenca_em = NULL, presenca_metodo = NULL
                              WHERE id = ? AND presente = 1");
        $st->execute([$inscricaoId]);
    }
    return $st->rowCount() > 0;
}

/**
 * Cria a inscrição do usuário no curso (evento). O valor é o do curso e o usuário escolhe as atividades.
 * Gratuita (valor 0) já nasce como "pago" (confirmada). Lança InscricaoException em erros de regra.
 */
function criar_inscricao(PDO $pdo, array $usuario, int $eventoId, array $atividadeIds = []): array {
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT * FROM eventos WHERE id = ? AND ativo = 1" . for_update());
        $st->execute([$eventoId]);
        $evento = $st->fetch();
        if (!$evento) throw new InscricaoException('Evento não encontrado.');

        // Reservas antigas e não pagas deste usuário neste evento são liberadas.
        $pdo->prepare("UPDATE inscricoes SET status = 'cancelado' WHERE usuario_id = ? AND evento_id = ? AND status = 'pendente' AND criado_em < ?")
            ->execute([$usuario['id'], $eventoId, cutoff_reserva()]);

        $info = info_evento($pdo, $evento);
        if ($info['encerrado']) throw new InscricaoException('As inscrições deste evento foram encerradas.');
        if ($info['esgotado'])  throw new InscricaoException('As vagas deste evento esgotaram.');

        $dup = $pdo->prepare("SELECT 1 FROM inscricoes WHERE usuario_id = ? AND evento_id = ? AND status IN ('pendente','aguardando','pago') LIMIT 1");
        $dup->execute([$usuario['id'], $eventoId]);
        if ($dup->fetchColumn()) throw new InscricaoException('Você já está inscrito neste evento. Veja em Minhas inscrições.');

        // Atividades escolhidas
        $disp = [];
        foreach (atividades_evento($pdo, $eventoId) as $a) $disp[(int)$a['id']] = $a;
        $ids = array_values(array_unique(array_map('intval', $atividadeIds)));
        if ($disp && !$ids) throw new InscricaoException('Selecione ao menos uma atividade.');
        $escolhidas = [];
        foreach ($ids as $aid) {
            if (!isset($disp[$aid])) throw new InscricaoException('Atividade inválida para este evento.');
            $a = $disp[$aid];
            if ($a['esgotada']) throw new InscricaoException('A atividade "' . $a['titulo'] . '" está esgotada. Escolha outra.');
            $escolhidas[] = $a;
        }
        // Não pode escolher duas atividades no mesmo dia e horário.
        for ($i = 0; $i < count($escolhidas); $i++) {
            for ($j = $i + 1; $j < count($escolhidas); $j++) {
                $x = $escolhidas[$i]; $y = $escolhidas[$j];
                if ($x['data_atividade'] && $x['hora'] && $x['data_atividade'] === $y['data_atividade'] && substr($x['hora'], 0, 5) === substr($y['hora'], 0, 5)) {
                    throw new InscricaoException('"' . $x['titulo'] . '" e "' . $y['titulo'] . '" acontecem no mesmo horário. Escolha só uma delas.');
                }
            }
        }

        $totalCent = cents($evento['valor']);
        $agora = date('Y-m-d H:i:s');
        $gratis = $totalCent === 0;
        $codigo = gerar_codigo($pdo);
        $pdo->prepare("INSERT INTO inscricoes (usuario_id, evento_id, codigo, total, status, metodo, criado_em, pago_em) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$usuario['id'], $eventoId, $codigo, number_format($totalCent / 100, 2, '.', ''),
                       $gratis ? 'pago' : 'pendente', $gratis ? 'gratuito' : null, $agora, $gratis ? $agora : null]);
        $inscId = (int)$pdo->lastInsertId();
        $insAt = $pdo->prepare("INSERT INTO inscricao_atividades (inscricao_id, atividade_id) VALUES (?, ?)");
        foreach ($escolhidas as $a) $insAt->execute([$inscId, (int)$a['id']]);

        $pdo->commit();
        return ['id' => $inscId, 'codigo' => $codigo, 'total' => $totalCent / 100,
                'status' => $gratis ? 'pago' : 'pendente', 'evento' => $evento['titulo']];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Registra o pagamento de uma inscrição do usuário. Retorna o novo status. */
function pagar_inscricao(PDO $pdo, int $inscricaoId, int $usuarioId, string $metodo): string {
    if (!in_array($metodo, ['pix', 'cartao'], true)) throw new InscricaoException('Forma de pagamento inválida.');
    if ($metodo === 'cartao' && PAGAMENTO_MODO !== 'simulado') {
        throw new InscricaoException('Pagamento com cartão indisponível no momento. Use o Pix.');
    }

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT * FROM inscricoes WHERE id = ? AND usuario_id = ?" . for_update());
        $st->execute([$inscricaoId, $usuarioId]);
        $insc = $st->fetch();
        if (!$insc) throw new InscricaoException('Inscrição não encontrada.');
        if ($insc['status'] === 'pago') throw new InscricaoException('Esta inscrição já está paga.');
        if ($insc['status'] === 'cancelado') throw new InscricaoException('Esta inscrição foi cancelada. Faça uma nova inscrição.');
        if ($insc['status'] === 'aguardando') throw new InscricaoException('Seu pagamento já foi informado e está em análise.');

        // Se a reserva venceu, a vaga precisa ainda estar livre.
        if ($insc['criado_em'] < cutoff_reserva()) {
            $ev = $pdo->prepare("SELECT vagas FROM eventos WHERE id = ?");
            $ev->execute([$insc['evento_id']]);
            $limite = (int)$ev->fetchColumn();
            if ($limite > 0 && vagas_ocupadas($pdo, (int)$insc['evento_id'], $inscricaoId) + 1 > $limite) {
                throw new InscricaoException('As vagas esgotaram enquanto o pagamento estava pendente.');
            }
            $at = $pdo->prepare("SELECT a.id, a.vagas, a.titulo FROM inscricao_atividades ia JOIN atividades a ON a.id = ia.atividade_id WHERE ia.inscricao_id = ?");
            $at->execute([$inscricaoId]);
            foreach ($at->fetchAll() as $a) {
                if ((int)$a['vagas'] > 0 && vagas_ocupadas_atividade($pdo, (int)$a['id'], $inscricaoId) + 1 > (int)$a['vagas']) {
                    throw new InscricaoException('As vagas de "' . $a['titulo'] . '" esgotaram enquanto o pagamento estava pendente. Cancele e refaça a inscrição escolhendo outra atividade.');
                }
            }
        }

        $agora = date('Y-m-d H:i:s');
        if (PAGAMENTO_MODO === 'simulado') {
            $pdo->prepare("UPDATE inscricoes SET status='pago', metodo=?, pago_em=? WHERE id=?")
                ->execute([$metodo, $agora, $inscricaoId]);
            $novo = 'pago';
        } else {
            $pdo->prepare("UPDATE inscricoes SET status='aguardando', metodo='pix' WHERE id=?")->execute([$inscricaoId]);
            $novo = 'aguardando';
        }
        $pdo->commit();
        return $novo;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

// ------------------------------------------------------------------
// Pix "copia e cola" (BR Code estático com valor)
// ------------------------------------------------------------------
function pix_tlv(string $id, string $valor): string {
    return $id . str_pad((string)strlen($valor), 2, '0', STR_PAD_LEFT) . $valor;
}

function pix_crc16(string $payload): string {
    $crc = 0xFFFF;
    for ($i = 0, $n = strlen($payload); $i < $n; $i++) {
        $crc ^= ord($payload[$i]) << 8;
        for ($b = 0; $b < 8; $b++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

function pix_sem_acento(string $s): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    return strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', $s));
}

/** Retorna o "copia e cola" do Pix ou '' se a chave não estiver configurada. */
function pix_payload(float $valor, string $codigoInscricao): string {
    if (PIX_CHAVE === '') return '';
    $txid = substr(preg_replace('/[^A-Za-z0-9]/', '', $codigoInscricao), 0, 25) ?: '***';
    $conta = pix_tlv('00', 'br.gov.bcb.pix') . pix_tlv('01', PIX_CHAVE);
    $p  = pix_tlv('00', '01');
    $p .= pix_tlv('26', $conta);
    $p .= pix_tlv('52', '0000');
    $p .= pix_tlv('53', '986');
    $p .= pix_tlv('54', number_format($valor, 2, '.', ''));
    $p .= pix_tlv('58', 'BR');
    $p .= pix_tlv('59', substr(pix_sem_acento(PIX_NOME), 0, 25) ?: 'FATEC');
    $p .= pix_tlv('60', substr(pix_sem_acento(PIX_CIDADE), 0, 15) ?: 'OURINHOS');
    $p .= pix_tlv('62', pix_tlv('05', $txid));
    $p .= '6304';
    return $p . pix_crc16($p);
}
