<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/inscricoes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'erro' => 'Método inválido.'], 405);
csrf_check(true);

$usuario = usuario_atual();
if (!$usuario) json_out(['ok' => false, 'login' => true, 'erro' => 'Faça login para continuar.'], 401);

try {
    $status = pagar_inscricao(db(), (int)($_POST['inscricao_id'] ?? 0), (int)$usuario['id'], (string)($_POST['metodo'] ?? ''));
} catch (InscricaoException $e) {
    json_out(['ok' => false, 'erro' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('pagar.php: ' . $e->getMessage());
    json_out(['ok' => false, 'erro' => 'Não foi possível registrar o pagamento. Tente novamente.'], 500);
}

json_out(['ok' => true, 'status' => $status]);
