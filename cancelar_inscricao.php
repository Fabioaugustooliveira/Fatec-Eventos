<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$usuario = requireUsuario();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/minhas_inscricoes.php');
csrf_check();

// Só inscrições ainda não pagas podem ser canceladas pelo próprio usuário.
$st = db()->prepare("UPDATE inscricoes SET status = 'cancelado' WHERE id = ? AND usuario_id = ? AND status IN ('pendente','aguardando')");
$st->execute([(int)($_POST['id'] ?? 0), $usuario['id']]);

flash($st->rowCount() ? 'ok' : 'erro', $st->rowCount() ? 'Inscrição cancelada.' : 'Não foi possível cancelar esta inscrição.');
redirect(BASE_URL . '/minhas_inscricoes.php');
