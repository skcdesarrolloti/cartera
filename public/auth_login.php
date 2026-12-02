<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function authRespond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function authIsDebug(): bool
{
    $flag = strtolower(trim((string)(getenv('CARTERA_AUTH_DEBUG') ?: getenv('APP_DEBUG') ?: '0')));
    return in_array($flag, ['1', 'true', 'yes', 'si'], true);
}

function authReadInput(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) return $decoded;
    }
    return $_POST;
}

function authStartSession(): void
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

function authBasePath(): string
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

function authNormalizeNext(string $next): string
{
    $base = authBasePath();
    $next = trim($next);
    if ($next === '') return $base . '/index.php';
    if ($next[0] === '/') return $next;

    if (preg_match('#^https?://#i', $next) === 1) {
        $host = strtolower((string)(parse_url($next, PHP_URL_HOST) ?? ''));
        $currentHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host !== '' && $currentHost !== '' && $host === $currentHost) {
            $path = (string)(parse_url($next, PHP_URL_PATH) ?? ($base . '/index.php'));
            $query = (string)(parse_url($next, PHP_URL_QUERY) ?? '');
            return $query !== '' ? ($path . '?' . $query) : $path;
        }
        return $base . '/index.php';
    }

    return '/' . ltrim($next, '/');
}

function authRouteUrl(string $base): string
{
    $base = trim($base);
    if ($base === '') return '';
    $sep = (strpos($base, '?') === false) ? '?' : '&';
    return $base . $sep . 'route=funcionarios/others-apps/login';
}

function authBuildApiUrls(): array
{
    $urls = [];

    $endpoint = trim((string)(getenv('REPORTES_GERENCIALES_LOGIN_ENDPOINT') ?: ''));
    if ($endpoint !== '') {
        $urls[] = $endpoint;
    }

    $base = trim((string)(getenv('REPORTES_GERENCIALES_API_URL') ?: ''));
    if ($base !== '') {
        $urls[] = authRouteUrl($base);
    }

    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== '') {
        $urls[] = authRouteUrl('https://' . $host . '/reportesgerenciales/index.php');
        $urls[] = authRouteUrl('https://' . $host . '/reportesgerenciales-backend/index.php');
        $urls[] = authRouteUrl('https://' . $host . '/reportes-gerenciales-backend/index.php');
    }

    $urls[] = authRouteUrl('http://127.0.0.1/reportesgerenciales/index.php');
    $urls[] = authRouteUrl('http://127.0.0.1/reportesgerenciales-backend/index.php');
    $urls[] = authRouteUrl('http://127.0.0.1/reportes-gerenciales-backend/index.php');
    $urls[] = authRouteUrl('http://localhost/reportesgerenciales/index.php');
    $urls[] = authRouteUrl('http://localhost/reportesgerenciales-backend/index.php');
    $urls[] = authRouteUrl('http://localhost/reportes-gerenciales-backend/index.php');

    $urls[] = authRouteUrl('https://sucasainmobiliaria.com.co/reportesgerenciales/index.php');
    $urls[] = authRouteUrl('https://sucasainmobiliaria.com.co/reportesgerenciales-backend/index.php');
    $urls[] = authRouteUrl('https://sucasainmobiliaria.com.co/reportes-gerenciales-backend/index.php');

    $seen = [];
    $final = [];
    foreach ($urls as $u) {
        $u = trim((string)$u);
        if ($u === '') continue;
        if (isset($seen[$u])) continue;
        $seen[$u] = true;
        $final[] = $u;
    }

    return $final;
}

function authDecodeJsonLenient(string $raw): ?array
{
    $text = trim($raw);
    if ($text === '') return null;

    if (strncmp($text, "\xEF\xBB\xBF", 3) === 0) {
        $text = substr($text, 3);
    }

    $decoded = json_decode($text, true);
    if (is_array($decoded)) return $decoded;

    $first = strpos($text, '{');
    $last = strrpos($text, '}');
    if ($first === false || $last === false || $last <= $first) return null;

    $candidate = substr($text, $first, ($last - $first + 1));
    $decoded = json_decode($candidate, true);
    return is_array($decoded) ? $decoded : null;
}

function authCallOneEndpoint(string $url, string $payload, array $headers): array
{
    $insecure = strtolower(trim((string)(getenv('REPORTES_GERENCIALES_INSECURE_SSL') ?: '0')));
    $allowInsecure = in_array($insecure, ['1', 'true', 'yes', 'si'], true);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'SKC-Cartera-Auth/1.0',
        ]);

        if ($allowInsecure) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        }

        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw)) {
            return [
                'status' => 502,
                'data' => null,
                'raw' => '',
                'url' => $url,
                'error' => $error !== '' ? $error : 'Connection failed',
            ];
        }

        return [
            'status' => ($status > 0 ? $status : 500),
            'data' => authDecodeJsonLenient($raw),
            'raw' => $raw,
            'url' => $url,
            'error' => '',
        ];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers) . "\r\n",
            'content' => $payload,
            'timeout' => 20,
            'ignore_errors' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', (string)$http_response_header[0], $m) === 1) {
        $status = (int)$m[1];
    }

    if (!is_string($raw)) {
        return [
            'status' => 502,
            'data' => null,
            'raw' => '',
            'url' => $url,
            'error' => 'Connection failed',
        ];
    }

    return [
        'status' => ($status > 0 ? $status : 500),
        'data' => authDecodeJsonLenient($raw),
        'raw' => $raw,
        'url' => $url,
        'error' => '',
    ];
}

function authCallReportesEndpoint(string $user, string $pass): array
{
    $payload = http_build_query([
        'user' => $user,
        'pass' => $pass,
        'app' => 'cartera',
    ], '', '&', PHP_QUERY_RFC3986);

    $headers = [
        'Content-Type: application/x-www-form-urlencoded',
        'Accept: application/json',
    ];

    $sharedKey = trim((string)(getenv('REPORTES_GERENCIALES_SHARED_KEY') ?: ''));
    if ($sharedKey !== '') {
        $headers[] = 'X-Others-Apps-Key: ' . $sharedKey;
    }

    $attempts = [];
    foreach (authBuildApiUrls() as $url) {
        $res = authCallOneEndpoint($url, $payload, $headers);

        $snippet = trim((string)($res['raw'] ?? ''));
        if (strlen($snippet) > 220) {
            $snippet = substr($snippet, 0, 220);
        }

        $attempts[] = [
            'url' => (string)($res['url'] ?? $url),
            'status' => (int)($res['status'] ?? 0),
            'ok_json' => is_array($res['data'] ?? null),
            'error' => (string)($res['error'] ?? ''),
            'snippet' => $snippet,
        ];

        $data = $res['data'] ?? null;
        if (!is_array($data)) {
            continue;
        }

        if (array_key_exists('ok', $data) && !array_key_exists('success', $data)) {
            $data['success'] = (bool)$data['ok'];
        }

        return [
            'status' => (int)($res['status'] ?? 500),
            'data' => $data,
            'attempts' => $attempts,
        ];
    }

    return [
        'status' => 502,
        'data' => [
            'success' => false,
            'message' => 'Respuesta invalida del servicio de autenticacion.',
        ],
        'attempts' => $attempts,
    ];
}

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    authRespond(['ok' => false, 'message' => 'Metodo no permitido.'], 405);
}

$input = authReadInput();
$user = trim((string)($input['user'] ?? ''));
$pass = (string)($input['pass'] ?? '');
$next = authNormalizeNext((string)($input['next'] ?? ''));

if ($user === '' || $pass === '') {
    authRespond(['ok' => false, 'message' => 'Usuario y contrasena son obligatorios.'], 400);
}

$upstream = authCallReportesEndpoint($user, $pass);
$status = (int)($upstream['status'] ?? 500);
$data = is_array($upstream['data'] ?? null) ? $upstream['data'] : [];

if (empty($data['success'])) {
    $message = trim((string)($data['message'] ?? 'Credenciales invalidas.'));
    if ($message === '') $message = 'Credenciales invalidas.';
    $attempts = is_array($upstream['attempts'] ?? null) ? $upstream['attempts'] : [];
    if ($message === 'Respuesta invalida del servicio de autenticacion.' && count($attempts) > 0) {
        $first = $attempts[0];
        $url = trim((string)($first['url'] ?? ''));
        $st = (int)($first['status'] ?? 0);
        if ($url !== '') {
            $message .= ' Endpoint probado: ' . $url . ($st > 0 ? (' (HTTP ' . $st . ')') : '');
        }
    }

    $payload = [
        'ok' => false,
        'message' => $message,
    ];

    if (authIsDebug()) {
        $payload['debug'] = [
            'attempts' => $upstream['attempts'] ?? [],
        ];
    }

    authRespond($payload, ($status >= 400 && $status <= 599) ? $status : 401);
}

$auth = is_array($data['auth'] ?? null) ? $data['auth'] : [];
if (empty($auth)) {
    $payload = [
        'ok' => false,
        'message' => 'El servicio de autenticacion no devolvio datos del funcionario.',
    ];

    if (authIsDebug()) {
        $payload['debug'] = [
            'attempts' => $upstream['attempts'] ?? [],
        ];
    }

    authRespond($payload, 502);
}

authStartSession();
session_regenerate_id(true);
$now = time();

$_SESSION['cartera_auth'] = [
    'ok' => true,
    'funcionario_row_id' => (int)($auth['funcionario_row_id'] ?? 0),
    'id_empleado' => trim((string)($auth['id_empleado'] ?? '')),
    'nombre' => trim((string)($auth['nombre'] ?? '')),
    'cargo' => trim((string)($auth['cargo'] ?? '')),
    'user' => trim((string)($auth['user'] ?? $user)),
    'login_at' => $now,
    'last_seen' => $now,
    'provider' => 'reportes-gerenciales-backend',
];

authRespond([
    'ok' => true,
    'next' => $next,
    'auth' => $_SESSION['cartera_auth'],
]);
