<?php
declare(strict_types=1);
namespace App\Services;

/** Credencial exclusivamente del servidor, fuera del repositorio y de la raíz pública. */
final class BusinessMetricsCredentialStore
{
    private string $file;
    public function __construct(?string $directory = null)
    {
        $project = realpath(dirname(__DIR__, 2));
        $public = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $root = $public && ($project === $public || str_starts_with(str_replace('\\', '/', $project).'/', rtrim(str_replace('\\', '/', $public), '/').'/')) ? $public : $project;
        $directory ??= dirname($root).'/.cartera-private-'.substr(hash('sha256', $project), 0, 12);
        $this->file = $directory.'/business-metrics-token';
    }
    public function token(): ?string
    {
        $env = getenv('CARTERA_BUSINESS_METRICS_TOKEN');
        if (is_string($env) && $env !== '') return self::validate($env);
        if (!is_file($this->file)) return null;
        $token = file_get_contents($this->file);
        if ($token === false) throw new \RuntimeException('No se pudo leer la conexión privada.');
        return self::validate(trim($token));
    }
    public static function validate(string $token): string
    {
        $token = trim($token);
        if (!preg_match('/^[A-Za-z0-9._~\-]{32,512}$/D', $token)) throw new \InvalidArgumentException('Revisa el token de la API.');
        return $token;
    }
    public function save(string $token, string $expected): void
    {
        $token = self::validate($token);
        if (getenv('CARTERA_BUSINESS_METRICS_TOKEN')) throw new \RuntimeException('La conexión está configurada mediante una variable privada del servidor.');
        $dir = dirname($this->file);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) throw new \RuntimeException('No se pudo crear el almacenamiento privado de la conexión.');
        $lock = @fopen($this->file.'.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('No se pudo bloquear la configuración.');
        @chmod($this->file.'.lock', 0600);
        try {
            if (!hash_equals($this->version(), $expected)) throw new \RuntimeException('La conexión cambió en otro equipo. Actualiza antes de guardar.');
            $tmp = tempnam($dir, 'token-');
            if ($tmp === false) throw new \RuntimeException('No se pudo guardar la conexión privada.');
            try {
                @chmod($tmp, 0600);
                if (file_put_contents($tmp, $token, LOCK_EX) === false || !@rename($tmp, $this->file)) throw new \RuntimeException('No se pudo guardar la conexión privada.');
            } finally { if (is_file($tmp)) @unlink($tmp); }
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
    public function version(): string { return hash('sha256', $this->token() ?? ''); }
}
