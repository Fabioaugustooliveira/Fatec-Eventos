<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/funcoes.php';

/** Exige login de administrador. */
function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Usuário comum logado (aluno, professor ou visitante) ou null.
 * Sempre relê do banco para refletir mudanças de perfil feitas pelo administrador.
 */
function usuario_atual(): ?array {
    static $cache = false;
    if ($cache !== false) return $cache;

    $cache = null;
    if (!empty($_SESSION['usuario_id'])) {
        require_once __DIR__ . '/../config/database.php';
        $st = db()->prepare("SELECT id, nome, email, perfil FROM usuarios WHERE id = ?");
        $st->execute([(int)$_SESSION['usuario_id']]);
        $u = $st->fetch();
        if ($u) {
            $cache = $u;
        } else {
            unset($_SESSION['usuario_id']);
        }
    }
    return $cache;
}

/** Exige login de usuário comum; senão manda para o login e volta depois. */
function requireUsuario(): array {
    $u = usuario_atual();
    if ($u) return $u;

    if (!empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/admin/index.php');
        exit;
    }
    header('Location: ' . BASE_URL . '/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    exit;
}

function fazer_login_sessao(string $tipo, array $dados): void {
    session_regenerate_id(true);
    unset($_SESSION['admin_id'], $_SESSION['admin_nome'], $_SESSION['usuario_id']);
    if ($tipo === 'admin') {
        $_SESSION['admin_id'] = $dados['id'];
        $_SESSION['admin_nome'] = $dados['nome'];
    } else {
        $_SESSION['usuario_id'] = $dados['id'];
    }
}
