<?php
// Recuperação de senha ("Esqueci minha senha") para administradores e usuários.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/funcoes.php';

const RESET_MAX_PEDIDOS_POR_HORA = 3;

/** Procura a conta (administrador ou usuário comum) pelo e-mail. */
function conta_por_email(PDO $pdo, string $email): ?array {
    foreach (['admins', 'usuarios'] as $tabela) {   // nomes fixos, nunca vêm do usuário
        $st = $pdo->prepare("SELECT id, nome, email FROM $tabela WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        $r = $st->fetch();
        if ($r) return ['tabela' => $tabela] + $r;
    }
    return null;
}

/** Endereço base do site (SITE_URL, se configurado). */
function url_site(): string {
    if (SITE_URL !== '') return rtrim(SITE_URL, '/');
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL;
}

/** Quantos pedidos de redefinição este e-mail fez na última hora. */
function pedidos_reset_recentes(PDO $pdo, string $email): int {
    $st = $pdo->prepare("SELECT COUNT(*) FROM recuperacao_senha WHERE email = ? AND criado_em >= ?");
    $st->execute([$email, date('Y-m-d H:i:s', time() - 3600)]);
    return (int)$st->fetchColumn();
}

/** Cria um token de uso único. No banco fica só o hash; o token "de verdade" vai no link. */
function criar_token_reset(PDO $pdo, string $email): string {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO recuperacao_senha (email, token_hash, expira_em, criado_em) VALUES (?,?,?,?)")
        ->execute([$email, hash('sha256', $token),
                   date('Y-m-d H:i:s', time() + RESET_SENHA_MINUTOS * 60), date('Y-m-d H:i:s')]);
    return $token;
}

/** Linha do token se ele existe, não foi usado e não expirou; senão null. */
function token_reset_valido(PDO $pdo, string $token): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $st = $pdo->prepare("SELECT * FROM recuperacao_senha WHERE token_hash = ? AND usado_em IS NULL AND expira_em >= ?");
    $st->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
    return $st->fetch() ?: null;
}

/** Envia um e-mail de texto simples conforme EMAIL_MODO (veja config/config.php). */
function enviar_email(string $para, string $assunto, string $texto): bool {
    if (EMAIL_MODO === 'mail') {
        $cab = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
             . 'From: ' . EMAIL_REMETENTE_NOME . ' <' . EMAIL_REMETENTE . ">\r\n";
        return @mail($para, '=?UTF-8?B?' . base64_encode($assunto) . '?=', $texto, $cab);
    }
    if (EMAIL_MODO === 'arquivo') {
        $pasta = __DIR__ . '/../storage';
        if (!is_dir($pasta)) @mkdir($pasta, 0775, true);
        $linha = '[' . date('Y-m-d H:i:s') . "] Para: $para | Assunto: $assunto\n$texto\n" . str_repeat('-', 60) . "\n";
        return @file_put_contents($pasta . '/emails.log', $linha, FILE_APPEND | LOCK_EX) !== false;
    }
    return true;   // modo 'tela': nada a enviar, o link aparece na página
}
