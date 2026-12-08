<?php
declare(strict_types=1);

/* Respaldo por si el servidor no tiene la extensión mbstring instalada */
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s, ?string $enc = null): int { return (int)preg_match_all('/./us', $s); }
}

/** Error de validación pensado para mostrarse al usuario (distinto de errores internos/PDO). */
class UserError extends Exception {}

function cfg(string $k) { return $GLOBALS['cfg'][$k] ?? null; }

/** Conexión PDO única (consultas siempre preparadas → sin inyección SQL). */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['cfg'];
        try {
            $pdo = new PDO(
                "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
                $c['db_user'], $c['db_pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '{$c['db_tz']}'",
                ]
            );
        } catch (PDOException $ex) {
            http_response_code(500);
            exit($c['debug'] ? 'Error de BD: ' . e($ex->getMessage()) : 'Servicio no disponible. Revisa la conexión a la base de datos.');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** Escapa texto para HTML (evita XSS). */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function url(string $path = ''): string { return BASE . '/' . ltrim($path, '/'); }

function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}

/* ---------- Mensajes flash ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }

function flashes_html(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $icon = ['success' => 'check-circle-fill', 'danger' => 'exclamation-octagon-fill',
                 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'][$t] ?? 'info-circle-fill';
        $out .= '<div class="alert alert-' . e($t) . ' d-flex align-items-start gap-2 alert-dismissible fade show" role="alert">'
              . '<i class="bi bi-' . $icon . ' mt-1"></i><div>' . e($m) . '</div>'
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }

/** Verifica el token en cualquier POST. Llamar al inicio de cada página con formularios. */
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
            http_response_code(419);
            exit('La sesión del formulario expiró. Regresa, recarga la página e inténtalo de nuevo.');
        }
    }
}

/* ---------- Entrada de datos ---------- */
function post(string $k, string $default = ''): string { return trim((string)($_POST[$k] ?? $default)); }
function get(string $k, string $default = ''): string  { return trim((string)($_GET[$k] ?? $default)); }
function post_int(string $k): int { return (int)($_POST[$k] ?? 0); }

function fecha_mx(?string $f, bool $hora = true): string {
    if (!$f) return '—';
    $t = strtotime($f);
    return date($hora ? 'd/m/Y H:i' : 'd/m/Y', $t);
}

function is_dup(PDOException $ex): bool { return $ex->getCode() === '23000' && str_contains($ex->getMessage(), '1062'); }
