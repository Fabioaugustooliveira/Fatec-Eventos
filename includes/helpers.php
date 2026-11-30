<?php
require_once __DIR__ . '/../config/config.php';

/* ---------- Saída segura ---------- */
function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/* URL de imagem: aceita http(s), caminho absoluto ou relativo a BASE_URL */
function img_url(?string $path): string {
    $path = trim((string)$path);
    if ($path === '') $path = 'assets/img/event-default.svg';
    if (preg_match('#^(https?:)?//#i', $path) || $path[0] === '/') return $path;
    return BASE_URL . '/' . ltrim($path, '/');
}

/* Valor seguro para usar dentro de url('...') em CSS inline */
function css_url(?string $path): string {
    return e(strtr(img_url($path), ["'" => '%27', '"' => '%22', '(' => '%28', ')' => '%29', '\\' => '%5C', "\n" => '', "\r" => '']));
}

/* ---------- Datas ---------- */
function mes_abrev(string $data): string {
    $m = ['JAN','FEV','MAR','ABR','MAI','JUN','JUL','AGO','SET','OUT','NOV','DEZ'];
    return $m[(int)date('n', strtotime($data)) - 1];
}
function dia_semana(string $data): string {
    $d = ['domingo','segunda-feira','terça-feira','quarta-feira','quinta-feira','sexta-feira','sábado'];
    return $d[(int)date('w', strtotime($data))];
}
function data_br(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function hora_hm(?string $t): string { return $t ? date('H:i', strtotime($t)) : ''; }

function periodo_evento(array $ev): string {
    $ini = data_br($ev['data_evento']);
    if (!empty($ev['data_fim']) && $ev['data_fim'] !== $ev['data_evento']) {
        return $ini . ' a ' . data_br($ev['data_fim']);
    }
    return $ini;
}

/* ---------- Navegação ---------- */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/* Só aceita destinos internos (evita open redirect) */
function safe_next(?string $next, string $default = ''): string {
    $next = (string)$next;
    if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\')
        || preg_match('/[\x00-\x1F]/', $next)) {
        return $default;
    }
    if (!str_starts_with($next, BASE_URL . '/')) return $default;
    return $next;
}

function current_url(): string {
    return $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/index.php');
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_ok(): bool {
    $t = $_POST['csrf'] ?? '';
    return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t);
}

/* ---------- Mensagens rápidas (popup) ---------- */
function flash(string $tipo, string $msg): void {
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $msg];
}
function flash_pull(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Tipos de usuário e de atividade ---------- */
function tipos_usuario(): array {
    return ['aluno' => 'Aluno', 'professor' => 'Professor', 'visitante' => 'Visitante'];
}
function tipo_label(string $t): string { return tipos_usuario()[$t] ?? ucfirst($t); }

function tipos_atividade(): array {
    return ['Palestra', 'Oficina', 'Minicurso', 'Workshop', 'Mesa-redonda', 'Apresentação', 'Visita técnica', 'Outro'];
}

/* ---------- Vagas ---------- */
/* null = ilimitado */
function vagas_restantes(array $a): ?int {
    $v = (int)$a['vagas'];
    return $v > 0 ? max(0, $v - (int)$a['inscritos']) : null;
}
function vagas_texto(array $a): string {
    $r = vagas_restantes($a);
    if ($r === null) return 'Vagas ilimitadas';
    if ($r === 0) return 'Esgotado';
    if ($r === 1) return 'Última vaga!';
    return $r . ' vagas disponíveis';
}

/* A atividade já terminou? */
function atividade_encerrada(array $a): bool {
    $fim = $a['hora_fim'] ?: $a['hora_inicio'];
    return strtotime($a['data_atividade'] . ' ' . $fim) < time();
}
