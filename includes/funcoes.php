<?php
require_once __DIR__ . '/../config/config.php';

const PERFIS = ['aluno' => 'Aluno', 'professor' => 'Professor', 'visitante' => 'Visitante'];
const STATUS_INSCRICAO = [
    'pendente'  => 'Aguardando pagamento',
    'aguardando'=> 'Pagamento em análise',
    'pago'      => 'Pago',
    'cancelado' => 'Cancelada',
];

// Categorias de despesa de um evento: chave => [rótulo, cor usada nos gráficos]
const CATEGORIAS_DESPESA = [
    'aluguel'     => ['Aluguel (cadeiras, mesas, som)', '#7c4dff'],
    'alimentacao' => ['Alimentação e bebidas',          '#f59e0b'],
    'banners'     => ['Banners e impressos',            '#0ea5e9'],
    'convidado'   => ['Convidado / palestrante',        '#ec4899'],
    'brindes'     => ['Brindes e materiais',            '#14b8a6'],
    'decoracao'   => ['Decoração e estrutura',          '#8b5cf6'],
    'transporte'  => ['Transporte e hospedagem',        '#64748b'],
    'servicos'    => ['Serviços (limpeza, segurança)',  '#22c55e'],
    'outros'      => ['Outros',                         '#a1a1aa'],
];

function categoria_despesa(string $chave): array {
    return CATEGORIAS_DESPESA[$chave] ?? CATEGORIAS_DESPESA['outros'];
}

/** Converte "1.234,56" ou "12.50" em centavos. Retorna null se o texto não for um valor válido. */
function valor_para_centavos(string $s): ?int {
    $s = trim(str_replace(['R$', ' '], '', $s));
    if ($s === '') return null;
    if (strpos($s, ',') !== false) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $s)) return null;
    return (int)round(((float)$s) * 100);
}

/** Centavos -> texto "1234,56" (para preencher campos de formulário). */
function centavos_para_campo(int $c): string {
    return number_format($c / 100, 2, ',', '');
}

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function dmy(?string $data, string $formato = 'd/m/Y'): string {
    return $data ? date($formato, strtotime($data)) : '';
}

function money($v): string {
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function cents($v): int {
    return (int)round(((float)$v) * 100);
}

function mes_abrev(string $data): string {
    $m = ['JAN','FEV','MAR','ABR','MAI','JUN','JUL','AGO','SET','OUT','NOV','DEZ'];
    return $m[(int)date('n', strtotime($data)) - 1];
}

/** Caminho da imagem do evento (aceita URL completa ou caminho relativo ao site). */
function img_url(?string $p): string {
    $p = trim((string)$p);
    if ($p === '') $p = 'assets/img/event-default.svg';
    if (preg_match('#^(https?:)?//#i', $p) || $p[0] === '/') return $p;
    return BASE_URL . '/' . ltrim($p, '/');
}

/** URL pronta para usar dentro de url('...') num atributo style. */
function css_url(?string $p): string {
    $u = preg_replace_callback('/[\s"\'()\\\\]/', fn($m) => rawurlencode($m[0]), img_url($p));
    return h($u);
}

function redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

function json_out(array $dados, int $codigo = 200): void {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(bool $json = false): void {
    $enviado = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        if ($json) json_out(['ok' => false, 'erro' => 'Sessão expirada. Recarregue a página.'], 419);
        http_response_code(419);
        die('Sessão expirada. Volte, recarregue a página e tente novamente.');
    }
}

/** Aceita apenas caminhos internos do site (evita redirecionamento para sites externos). */
function next_seguro(?string $next, string $padrao): string {
    $next = (string)$next;
    if ($next !== '' && strpos($next, BASE_URL . '/') === 0 && strpos($next, '//') === false
        && strpos($next, '\\') === false && !preg_match('/[\r\n]/', $next)) {
        return $next;
    }
    return $padrao;
}

function flash(string $tipo, string $msg): void {
    $_SESSION['flash'] = [$tipo, $msg];
}

function flash_show(): string {
    if (empty($_SESSION['flash'])) return '';
    [$tipo, $msg] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert ' . ($tipo === 'ok' ? 'success' : 'error') . '">' . h($msg) . '</div>';
}
