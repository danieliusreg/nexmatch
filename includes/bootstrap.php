<?php
declare(strict_types=1);

$GLOBALS['cfg'] = require __DIR__ . '/../config.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['cfg'];
        $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Nepavyko prisijungti prie duomenų bazės. Patikrinkite, ar XAMPP MySQL veikia ir ar importuota DB "nexmatch" (config.php).');
        }
    }
    return $pdo;
}

/** HTML escape */
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Neteisinga forma (CSRF). Grįžkite atgal ir bandykite dar kartą.');
    }
}

/* ---------- Autentifikacija ir vaidmenys ---------- */
const VAIDMENYS = [
    'zaidejas'          => 'Žaidėjas',
    'organizatorius'    => 'Turnyro organizatorius',
    'administratorius'  => 'Administratorius',
];

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare(
                'SELECT vartotojo_ID, vardas, pavarde, el_pastas, tipas, aktyvus
                 FROM Vartotojai WHERE vartotojo_ID = ?'
            );
            $st->execute([$_SESSION['uid']]);
            $row = $st->fetch();
            
            if ($row && (int)$row['aktyvus'] === 1) {
                $user = $row;
            } else {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login.php');
    }
    return $u;
}

/** Leidžia tik nurodytus vaidmenis (rolėmis grįstas priėjimas). */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['tipas'], $roles, true)) {
        http_response_code(403);
        exit('Neturite teisės matyti šio puslapio.');
    }
    return $u;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function render_flash(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        $out .= '<div class="alert ' . h($type) . '">' . h($msg) . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}
