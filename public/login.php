<?php
declare(strict_types=1);

function loginStartSession(): void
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

function loginNormalizeNext(string $next): string
{
    $base = loginBasePath();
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

function loginBasePath(): string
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

loginStartSession();
$next = loginNormalizeNext((string)($_GET['next'] ?? ''));
$auth = $_SESSION['cartera_auth'] ?? null;
if (is_array($auth) && !empty($auth['ok'])) {
    header('Location: ' . $next);
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestión Financiera - SKC</title>
  <style>
    :root {
      --bg: #f3f5f8;
      --panel: #ffffff;
      --line: #d9dfe8;
      --ink: #1f2a37;
      --muted: #5f6d7d;
      --brand: #0f4c81;
      --danger: #b42318;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: "Segoe UI", Tahoma, sans-serif;
      background: radial-gradient(900px 450px at 0% 0%, #e6eef9, transparent 60%), var(--bg);
      color: var(--ink);
      display: grid;
      place-items: center;
      padding: 18px;
    }
    .card {
      width: 100%;
      max-width: 420px;
      background: var(--panel);
      border: 1px solid var(--line);
      border-radius: 14px;
      box-shadow: 0 18px 45px rgba(11, 25, 45, 0.12);
      padding: 22px;
    }
    h1 {
      margin: 0 0 6px;
      font-size: 1.35rem;
      font-weight: 800;
    }
    .subtitle {
      margin: 0 0 18px;
      color: var(--muted);
      font-size: 0.95rem;
    }
    label {
      display: block;
      font-size: 0.9rem;
      margin-bottom: 6px;
      font-weight: 600;
    }
    input {
      width: 100%;
      border: 1px solid #c8d1dd;
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 0.95rem;
      margin-bottom: 12px;
      outline: none;
      transition: border-color .15s ease;
    }
    input:focus { border-color: var(--brand); }
    button {
      width: 100%;
      border: 0;
      border-radius: 10px;
      padding: 11px 14px;
      background: var(--brand);
      color: #fff;
      font-weight: 700;
      font-size: 0.95rem;
      cursor: pointer;
    }
    button[disabled] { opacity: 0.7; cursor: wait; }
    .msg {
      display: none;
      margin-top: 12px;
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 0.9rem;
      border: 1px solid #f7c7c3;
      color: var(--danger);
      background: #fff2f0;
    }
    .msg.show { display: block; }
  </style>
</head>
<body>
  <main class="card">
    <h1>Gestión Financiera</h1>
    <p class="subtitle">Ingresa para consultar y analizar la información financiera.</p>

    <form id="loginForm" autocomplete="off">
      <input type="hidden" id="next" value="<?php echo htmlspecialchars($next, ENT_QUOTES, 'UTF-8'); ?>">
      <label for="user">Usuario</label>
      <input id="user" name="user" required>

      <label for="pass">Contraseña</label>
      <input id="pass" name="pass" type="password" required>

      <button id="submitBtn" type="submit">Ingresar</button>
    </form>

    <div id="message" class="msg" role="alert"></div>
  </main>

  <script>
    (function () {
      const form = document.getElementById('loginForm');
      const submitBtn = document.getElementById('submitBtn');
      const message = document.getElementById('message');
      const next = document.getElementById('next').value || '/index.php';

      const showError = (text) => {
        message.textContent = text || 'No se pudo iniciar sesión.';
        message.classList.add('show');
      };

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        message.classList.remove('show');
        submitBtn.disabled = true;

        const user = document.getElementById('user').value.trim();
        const pass = document.getElementById('pass').value;

        try {
          const res = await fetch('auth_login.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: JSON.stringify({ user, pass, next })
          });

          const data = await res.json().catch(() => ({}));
          if (!res.ok || !data.ok) {
            showError(data.message || 'Credenciales inválidas.');
            return;
          }

          window.location.href = data.next || '/index.php';
        } catch (err) {
          showError('Error de conexión. Intenta de nuevo.');
        } finally {
          submitBtn.disabled = false;
        }
      });
    })();
  </script>
</body>
</html>
