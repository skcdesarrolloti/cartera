<?php

declare(strict_types=1);

function appendDbCandidate(array &$candidates, array &$seen, array $cfg): void
{
    $key = implode('|', [
        (string)($cfg['host'] ?? ''),
        (string)($cfg['user'] ?? ''),
        (string)($cfg['name'] ?? ''),
        (string)($cfg['port'] ?? ''),
    ]);
    if (isset($seen[$key])) {
        return;
    }
    $seen[$key] = true;
    $candidates[] = $cfg;
}

function loadDbMarkdownConfig(): array
{
    $mdPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'db.md';
    if (!is_file($mdPath)) {
        return [];
    }

    $raw = @file_get_contents($mdPath);
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $cfg = [];
    $lines = preg_split('/\R/', $raw) ?: [];
    foreach ($lines as $line) {
        if (!is_string($line)) {
            continue;
        }
        if (!preg_match('/^\s*([a-zA-Z_]+)\s*=\s*(.*?)\s*$/', $line, $m)) {
            continue;
        }
        $key = strtolower(trim((string)$m[1]));
        $val = trim((string)$m[2]);
        if ($key !== '') {
            $cfg[$key] = $val;
        }
    }

    return $cfg;
}

function persistDbConnectFailureLog(string $lastError, int $attempts, array $candidates): void
{
    try {
        $logsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0775, true);
        }
        $logFile = $logsDir . DIRECTORY_SEPARATOR . 'db_connect.log';
        $uri = (string)($_SERVER['REQUEST_URI'] ?? 'CLI');
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'CLI');
        $ts = date('Y-m-d H:i:s');
        $hostList = [];
        foreach ($candidates as $cfg) {
            $hostList[] = (string)($cfg['host'] ?? '?') . ':' . (string)($cfg['port'] ?? '?');
        }
        $line = sprintf(
            "[%s] attempts=%d ip=%s uri=%s hosts=%s error=%s%s",
            $ts,
            $attempts,
            $ip,
            $uri,
            implode(',', $hostList),
            $lastError,
            PHP_EOL
        );
        @file_put_contents($logFile, $line, FILE_APPEND);
    } catch (Throwable $e) {
        // Sin bloqueo: si el log falla, no interrumpe respuesta.
    }
}

$DEBUG_MODE = (
    (isset($_GET['debug']) && $_GET['debug'] === '1')
    || (isset($_POST['debug']) && $_POST['debug'] === '1')
    || getenv('APP_DEBUG') === '1'
);

if ($DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');

    set_exception_handler(static function (Throwable $e): void {
        http_response_code(500);
        echo '<pre style="background:#111;color:#f8f8f2;padding:12px;border-radius:8px;">';
        echo "EXCEPTION:\n" . $e->getMessage() . "\n\n";
        echo $e->getFile() . ':' . $e->getLine() . "\n\n";
        echo $e->getTraceAsString();
        echo '</pre>';
    });

    register_shutdown_function(static function (): void {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            http_response_code(500);
            echo '<pre style="background:#111;color:#f8f8f2;padding:12px;border-radius:8px;">';
            echo "FATAL ERROR:\n" . ($err['message'] ?? 'N/A') . "\n\n";
            echo ($err['file'] ?? 'N/A') . ':' . ($err['line'] ?? 0);
            echo '</pre>';
        }
    });
}

function carteraExpectJsonResponse(): bool
{
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    if (strpos($accept, 'application/json') !== false) return true;
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return $xhr === 'xmlhttprequest';
}

function carteraCurrentUrl(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    if ($host === '') return $uri;
    return $scheme . '://' . $host . $uri;
}

function carteraBasePath(): string
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script !== '') {
        $norm = str_replace('\\', '/', $script);
        $idx = stripos($norm, '/public/');
        if ($idx !== false) {
            return rtrim(substr($norm, 0, $idx + 7), '/');
        }
        if (substr($norm, -7) === '/public') {
            return rtrim($norm, '/');
        }
        $dir = rtrim((string)dirname($norm), '/');
        if ($dir !== '' && $dir !== '.') return $dir;
    }
    return '';
}

function carteraLoginUrlWithNext(string $nextUrl): string
{
    $base = trim((string)(getenv('CARTERA_LOGIN_URL') ?: ''));
    if ($base === '') {
        $prefix = carteraBasePath();
        $base = ($prefix !== '' ? $prefix : '') . '/login.php';
    }
    $sep = (strpos($base, '?') === false) ? '?' : '&';
    return $base . $sep . 'next=' . rawurlencode($nextUrl);
}

function carteraIsAuthBypass(): bool
{
    if (PHP_SAPI === 'cli') return true;
    $script = strtolower((string)basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    if (in_array($script, ['ping.php', 'login.php', 'auth_login.php', 'logout.php'], true)) return true;
    // APIs de servidor a servidor que validan su propia clave antes de abrir la base de datos
    // (public/api/reportes/index.php). No usan la sesión de usuario.
    if (defined('CARTERA_API_OWN_AUTH') && CARTERA_API_OWN_AUTH === true) return true;
    $flag = strtolower(trim((string)(getenv('CARTERA_AUTH_DISABLED') ?: '0')));
    return in_array($flag, ['1', 'true', 'si', 'yes'], true);
}

function carteraEnsureSharedSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function carteraEnforceAuth(): void
{
    if (carteraIsAuthBypass()) return;
    carteraEnsureSharedSession();

    $auth = $_SESSION['cartera_auth'] ?? null;
    $isOk = is_array($auth) && !empty($auth['ok']);
    if ($isOk) {
        $_SESSION['cartera_auth']['last_seen'] = time();
        return;
    }

    $loginUrl = carteraLoginUrlWithNext(carteraCurrentUrl());

    if (carteraExpectJsonResponse()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'auth_required',
            'message' => 'Debes iniciar sesion para acceder a Cartera.',
            'login_url' => $loginUrl,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    header('Location: ' . $loginUrl);
    exit;
}

carteraEnforceAuth();

$dbCandidates = [];
$dbCandidateSeen = [];
$dbMd = loadDbMarkdownConfig();

$remoteCfg = [
    'host' => getenv('DB_HOST') !== false ? (string)getenv('DB_HOST') : (string)($dbMd['host'] ?? 'localhost'),
    'user' => getenv('DB_USER') !== false ? (string)getenv('DB_USER') : (string)($dbMd['user'] ?? ''),
    'pass' => getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : (string)($dbMd['pass'] ?? ''),
    'name' => getenv('DB_NAME') !== false ? (string)getenv('DB_NAME') : (string)($dbMd['db'] ?? ''),
    'port' => (int)(getenv('DB_PORT') !== false ? getenv('DB_PORT') : (int)($dbMd['port'] ?? 3306)),
];
appendDbCandidate($dbCandidates, $dbCandidateSeen, $remoteCfg);

if ($remoteCfg['host'] === 'localhost' || $remoteCfg['host'] === '127.0.0.1') {
    $remoteAltCfg = $remoteCfg;
    $remoteAltCfg['host'] = $remoteCfg['host'] === 'localhost' ? '127.0.0.1' : 'localhost';
    appendDbCandidate($dbCandidates, $dbCandidateSeen, $remoteAltCfg);
}

$localCfg = [
    'host' => getenv('DB_HOST_LOCAL') !== false ? (string)getenv('DB_HOST_LOCAL') : '127.0.0.1',
    'user' => getenv('DB_USER_LOCAL') !== false ? (string)getenv('DB_USER_LOCAL') : 'root',
    'pass' => getenv('DB_PASS_LOCAL') !== false ? (string)getenv('DB_PASS_LOCAL') : '',
    'name' => getenv('DB_NAME_LOCAL') !== false ? (string)getenv('DB_NAME_LOCAL') : 'cartera_compensacion',
    'port' => (int)(getenv('DB_PORT_LOCAL') !== false ? getenv('DB_PORT_LOCAL') : 3306),
];
appendDbCandidate($dbCandidates, $dbCandidateSeen, $localCfg);

if ($localCfg['host'] === 'localhost' || $localCfg['host'] === '127.0.0.1') {
    $localAltCfg = $localCfg;
    $localAltCfg['host'] = $localCfg['host'] === 'localhost' ? '127.0.0.1' : 'localhost';
    appendDbCandidate($dbCandidates, $dbCandidateSeen, $localAltCfg);
}

$mysqli = null;
$lastConnectError = 'Error de conexion a base de datos.';
$connectAttempts = 0;

mysqli_report(MYSQLI_REPORT_OFF);
for ($round = 1; $round <= 2 && !$mysqli instanceof mysqli; $round++) {
    foreach ($dbCandidates as $cfg) {
        $test = mysqli_init();
        if (!$test instanceof mysqli) {
            continue;
        }

        $connectAttempts++;
        @mysqli_options($test, MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        if (defined('MYSQLI_OPT_READ_TIMEOUT')) {
            @mysqli_options($test, MYSQLI_OPT_READ_TIMEOUT, 15);
        }

        $connected = @$test->real_connect(
            (string)$cfg['host'],
            (string)$cfg['user'],
            (string)$cfg['pass'],
            (string)$cfg['name'],
            (int)$cfg['port']
        );

        if ($connected) {
            $mysqli = $test;
            break 2;
        }

        $lastConnectError = mysqli_connect_error() ?: ($test->connect_error ?: $lastConnectError);
    }

    if (!$mysqli instanceof mysqli) {
        usleep(200000);
    }
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!$mysqli instanceof mysqli) {
    persistDbConnectFailureLog($lastConnectError, $connectAttempts, $dbCandidates);
    error_log('DB connection failed after ' . $connectAttempts . ' attempts: ' . $lastConnectError);
    if ($DEBUG_MODE) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "DB_CONNECT_ERROR\n";
        echo "last_error: " . $lastConnectError . "\n";
        echo "attempts: " . $connectAttempts . "\n";
        echo "candidates:\n";
        foreach ($dbCandidates as $idx => $cfg) {
            $host = (string)($cfg['host'] ?? '?');
            $port = (string)($cfg['port'] ?? '?');
            $user = (string)($cfg['user'] ?? '?');
            $name = (string)($cfg['name'] ?? '?');
            echo '  [' . ($idx + 1) . '] ' . $host . ':' . $port . ' | user=' . $user . ' | db=' . $name . "\n";
        }
        exit;
    }
    if (($_GET['view'] ?? '') === 'markets' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        http_response_code(503);
        header('Cache-Control: no-store');
        header('Retry-After: 10');
        if (($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'document' ||
            str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
            header('Content-Type: text/html; charset=utf-8');
            require __DIR__ . '/mercados_no_disponible.php';
        } else {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success'=>false,'message'=>'Conexión temporalmente no disponible. Intente de nuevo en unos segundos.']);
        }
        exit;
    }
    http_response_code(500);
    exit('Error de conexion a base de datos.');
}

$mysqli->set_charset('utf8mb4');

