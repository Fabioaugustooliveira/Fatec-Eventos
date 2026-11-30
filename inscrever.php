<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inscricoes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'erro' => 'Método inválido.'], 405);
csrf_check(true);

$usuario = usuario_atual();
if (!$usuario) json_out(['ok' => false, 'login' => true, 'erro' => 'Faça login para se inscrever.'], 401);

$eventoId = (int)($_POST['evento_id'] ?? 0);
$atividades = $_POST['atividades'] ?? [];
if (!is_array($atividades)) json_out(['ok' => false, 'erro' => 'Dados inválidos.'], 400);

try {
    $insc = criar_inscricao(db(), $usuario, $eventoId, $atividades);
} catch (InscricaoException $e) {
    json_out(['ok' => false, 'erro' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('inscrever.php: ' . $e->getMessage());
    json_out(['ok' => false, 'erro' => 'Não foi possível concluir a inscrição. Tente novamente.'], 500);
}

json_out([
    'ok' => true,
    'inscricao' => [
        'id' => $insc['id'], 'codigo' => $insc['codigo'], 'total' => $insc['total'],
        'status' => $insc['status'], 'evento' => $insc['evento'],
        'pix' => $insc['status'] === 'pendente' ? pix_payload((float)$insc['total'], $insc['codigo']) : '',
    ],
]);
